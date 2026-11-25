<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Supply;
use App\Models\SupplyTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupplyController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $lowOnly = $request->boolean('low_stock');
        $showArchived = $request->boolean('archived');

        $supplies = Supply::query()
            ->where('is_archived', $showArchived)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->whereLike('name', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('category', "%{$search}%", caseSensitive: false);
                });
            })
            ->when($lowOnly, function ($query) {
                $query->whereColumn('current_balance', '<=', 'reorder_threshold');
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('supplies.index', compact('supplies', 'search', 'lowOnly', 'showArchived'));
    }

    public function show(Supply $supply): View
    {
        $transactions = $supply->transactions()->with('recorder')->paginate(15);

        return view('supplies.show', compact('supply', 'transactions'));
    }

    public function transactions(Request $request): View
    {
        $type = (string) $request->query('type', '');
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');

        $transactions = SupplyTransaction::query()
            ->with(['supply', 'recorder'])
            ->when(array_key_exists($type, SupplyTransaction::TYPES), fn ($q) => $q->where('transaction_type', $type))
            ->when($from !== '', fn ($q) => $q->whereDate('transaction_date', '>=', $from))
            ->when($to !== '', fn ($q) => $q->whereDate('transaction_date', '<=', $to))
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $totalIn = SupplyTransaction::query()
            ->where('transaction_type', SupplyTransaction::TYPE_IN)
            ->when($from !== '', fn ($q) => $q->whereDate('transaction_date', '>=', $from))
            ->when($to !== '', fn ($q) => $q->whereDate('transaction_date', '<=', $to))
            ->sum('quantity');

        $totalOut = SupplyTransaction::query()
            ->where('transaction_type', SupplyTransaction::TYPE_OUT)
            ->when($from !== '', fn ($q) => $q->whereDate('transaction_date', '>=', $from))
            ->when($to !== '', fn ($q) => $q->whereDate('transaction_date', '<=', $to))
            ->sum('quantity');

        return view('supplies.transactions', compact('transactions', 'type', 'from', 'to', 'totalIn', 'totalOut'));
    }

    public function create(): View
    {
        return view('supplies.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:40'],
            'current_balance' => ['required', 'integer', 'min:0'],
            'reorder_threshold' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $supply = DB::transaction(function () use ($request, $validated) {
            $supply = Supply::create($validated);

            if ($supply->current_balance > 0) {
                SupplyTransaction::create([
                    'supply_id' => $supply->id,
                    'transaction_type' => SupplyTransaction::TYPE_IN,
                    'quantity' => $supply->current_balance,
                    'transaction_date' => now(),
                    'reference_or_remarks' => 'Initial opening balance',
                    'recorded_by' => $request->user()->id,
                ]);
            }

            ActivityLog::record(
                'supply.created',
                "Created supply '{$supply->name}' (initial balance: {$supply->current_balance} {$supply->unit}).",
                $request->user()->id,
                Supply::class,
                $supply->id
            );

            return $supply;
        });

        return redirect()
            ->route('supplies.show', $supply)
            ->with('status', "Supply '{$supply->name}' has been added.");
    }

    public function edit(Supply $supply): View
    {
        return view('supplies.edit', compact('supply'));
    }

    public function update(Request $request, Supply $supply): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:40'],
            'reorder_threshold' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $supply->update($validated);

        ActivityLog::record(
            'supply.updated',
            "Updated supply '{$supply->name}'.",
            $request->user()->id,
            Supply::class,
            $supply->id
        );

        return redirect()
            ->route('supplies.index')
            ->with('status', "Supply '{$supply->name}' has been updated.");
    }

    public function recordTransaction(Request $request, Supply $supply): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_type' => ['required', Rule::in(array_keys(SupplyTransaction::TYPES))],
            'quantity' => ['required', 'integer', 'min:1'],
            'transaction_date' => ['required', 'date'],
            'reference_or_remarks' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $supply, $validated) {
            $locked = Supply::whereKey($supply->id)->lockForUpdate()->firstOrFail();

            if ($validated['transaction_type'] === SupplyTransaction::TYPE_OUT && $validated['quantity'] > $locked->current_balance) {
                throw ValidationException::withMessages([
                    'quantity' => "Cannot stock out {$validated['quantity']} {$locked->unit}; only {$locked->current_balance} {$locked->unit} available.",
                ]);
            }

            $newBalance = $validated['transaction_type'] === SupplyTransaction::TYPE_IN
                ? $locked->current_balance + $validated['quantity']
                : $locked->current_balance - $validated['quantity'];

            $locked->update(['current_balance' => $newBalance]);

            $tx = SupplyTransaction::create([
                'supply_id' => $locked->id,
                'transaction_type' => $validated['transaction_type'],
                'quantity' => $validated['quantity'],
                'transaction_date' => $validated['transaction_date'],
                'reference_or_remarks' => $validated['reference_or_remarks'] ?? null,
                'recorded_by' => $request->user()->id,
            ]);

            ActivityLog::record(
                'supply.transaction',
                "Recorded {$validated['transaction_type']} of {$validated['quantity']} {$locked->unit} for '{$locked->name}' (new balance: {$newBalance}).",
                $request->user()->id,
                SupplyTransaction::class,
                $tx->id
            );
        });

        return redirect()
            ->route('supplies.show', $supply)
            ->with('status', 'Supply transaction recorded.');
    }

    public function toggleArchive(Request $request, Supply $supply): RedirectResponse
    {
        $supply->update(['is_archived' => ! $supply->is_archived]);
        $verb = $supply->is_archived ? 'archived' : 'restored';

        ActivityLog::record(
            "supply.{$verb}",
            ucfirst($verb)." supply '{$supply->name}'.",
            $request->user()->id,
            Supply::class,
            $supply->id
        );

        return redirect()
            ->route('supplies.index')
            ->with('status', "Supply '{$supply->name}' has been {$verb}.");
    }
}
