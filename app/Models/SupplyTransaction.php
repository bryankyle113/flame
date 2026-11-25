<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplyTransaction extends Model
{
    public const TYPE_IN = 'stock_in';
    public const TYPE_OUT = 'stock_out';

    public const TYPES = [
        self::TYPE_IN => 'Stock In',
        self::TYPE_OUT => 'Stock Out',
    ];

    protected $fillable = [
        'supply_id',
        'transaction_type',
        'quantity',
        'transaction_date',
        'reference_or_remarks',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'transaction_date' => 'datetime',
        ];
    }

    public function supply(): BelongsTo
    {
        return $this->belongsTo(Supply::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
