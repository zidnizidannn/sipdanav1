<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LpjItem extends Model
{
    protected $fillable = [
        'lpj_report_id',
        'proposal_item_id',
        'lpj_receipt_id',
        'name',
        'spec',
        'unit',
        'planned_qty',
        'planned_unit_price',
        'actual_qty',
        'actual_unit_price',
        'is_additional',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'planned_qty'        => 'decimal:2',
            'planned_unit_price' => 'decimal:2',
            'actual_qty'         => 'decimal:2',
            'actual_unit_price'  => 'decimal:2',
            'is_additional'      => 'boolean',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(LpjReport::class, 'lpj_report_id');
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(LpjReceipt::class, 'lpj_receipt_id');
    }

    public function plannedTotal(): float
    {
        return (float) $this->planned_qty * (float) $this->planned_unit_price;
    }

    public function actualTotal(): float
    {
        return (float) $this->actual_qty * (float) $this->actual_unit_price;
    }
}