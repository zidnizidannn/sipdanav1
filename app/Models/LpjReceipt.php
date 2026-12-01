<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LpjReceipt extends Model
{
    protected $fillable = [
        'lpj_report_id',
        'title',
        'file_path',
        'original_name',
        'receipt_date',
    ];

    protected function casts(): array
    {
        return [
            'receipt_date' => 'date',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(LpjReport::class, 'lpj_report_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LpjItem::class, 'lpj_receipt_id');
    }

    public function isPdf(): bool
    {
        return str_ends_with(strtolower($this->file_path), '.pdf');
    }
}