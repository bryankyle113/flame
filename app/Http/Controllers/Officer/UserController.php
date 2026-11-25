<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Personnel;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $users = User::query()
            ->with(['role', 'personnel'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->whereLike('username', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('email', "%{$search}%", caseSensitive: false)
                        ->orWhereHas('personnel', function ($p) use ($search) {
                            $p->whereLike('full_name', "%{$search}%", caseSensitive: false);
                        });
                });
            })
            ->when(in_array($status, [User::STATUS_ACTIVE, User::STATUS_INACTIVE], true), function ($query) use ($status) {
                $query->where('account_status', $status);
            })
            ->orderBy('username')
            ->paginate(15)
            ->withQueryString();

        return view('officer.users.index', compact('users', 'search', 'status'));
    }

    public function create(): View
    {
        $roles = Role::orderBy('label')->get();
        $personnelList = Personnel::where('is_active', true)
            ->whereDoesntHave('user')
            ->orderBy('full_name')
            ->get();

        return view('officer.users.create', compact('roles', 'personnelList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:80', 'alpha_dash', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'personnel_id' => ['nullable', 'integer', Rule::exists('personnel', 'id'), Rule::unique('users', 'personnel_id')],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'role_id' => $validated['role_id'],
            'personnel_id' => $validated['personnel_id'] ?? null,
            'password' => Hash::make($validated['password']),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        ActivityLog::record(
            'user.created',
            "Created user account '{$user->username}'.",
            $request->user()->id,
            User::class,
            $user->id
        );

        return redirect()
            ->route('officer.users.index')
            ->with('status', "User '{$user->username}' has been created.");
    }

    public function edit(User $user): View
    {
        $roles = Role::orderBy('label')->get();
        $personnelList = Personnel::where('is_active', true)
            ->where(function ($query) use ($user) {
                $query->whereDoesntHave('user')
                    ->orWhere('id', $user->personnel_id);
            })
            ->orderBy('full_name')
            ->get();

        return view('officer.users.edit', compact('user', 'roles', 'personnelList'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:80', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'personnel_id' => ['nullable', 'integer', Rule::exists('personnel', 'id'), Rule::unique('users', 'personnel_id')->ignore($user->id)],
            'account_status' => ['required', Rule::in([User::STATUS_ACTIVE, User::STATUS_INACTIVE])],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if ($user->id === $request->user()->id && $validated['account_status'] !== User::STATUS_ACTIVE) {
            return back()->withErrors(['account_status' => 'You cannot deactivate your own currently signed-in account.']);
        }

        $data = [
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'role_id' => $validated['role_id'],
            'personnel_id' => $validated['personnel_id'] ?? null,
            'account_status' => $validated['account_status'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        ActivityLog::record(
            'user.updated',
            "Updated user account '{$user->username}' (status: {$user->account_status}).",
            $request->user()->id,
            User::class,
            $user->id
        );

        return redirect()
            ->route('officer.users.index')
            ->with('status', "User '{$user->username}' has been updated.");
    }
}
