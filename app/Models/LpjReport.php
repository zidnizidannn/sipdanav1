<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class LpjReport extends Model
{
    protected $fillable = [
        'proposal_id',
        'status',
        'disbursed_amount',
        'total_actual',
        'remaining_amount',
        'return_transfer_proof_path',
        'reimbursement_status',
        'reimbursement_proof_path',
        'reimbursement_note',
        'reimbursed_by',
        'reimbursed_at',
        'summary_note',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'reviewer_note',
    ];

    protected function casts(): array
    {
        return [
            'disbursed_amount' => 'decimal:2',
            'total_actual'     => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'submitted_at'     => 'datetime',
            'reviewed_at'      => 'datetime',
            'reimbursed_at'    => 'datetime',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(LpjItem::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(LpjReceipt::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isEditableByApplicant(): bool
    {
        return in_array($this->status, ['DRAFT', 'REVISION'], true);
    }

    /**
     * Otomatis membuat draf LPJ dari item pengajuan awal jika belum ada.
     */
    public static function initializeFromProposal(Proposal $proposal): self
    {
        return DB::transaction(function () use ($proposal) {
            $proposal->loadMissing('items');

            $disbursedAmount = $proposal->items->sum(
                fn ($item) => (float) $item->qty * (float) $item->unit_price
            );

            $report = self::firstOrCreate(
                ['proposal_id' => $proposal->id],
                [
                    'status'           => 'DRAFT',
                    'disbursed_amount' => $disbursedAmount,
                    'total_actual'     => $disbursedAmount,
                    'remaining_amount' => 0,
                ]
            );

            if ($report->items()->count() === 0 && $proposal->items->isNotEmpty()) {
                foreach ($proposal->items as $item) {
                    $report->items()->create([
                        'proposal_item_id'   => $item->id,
                        'name'               => $item->name,
                        'spec'               => $item->spec,
                        'unit'               => $item->unit ?: 'pcs',
                        'planned_qty'        => $item->qty,
                        'planned_unit_price' => $item->unit_price,
                        'actual_qty'         => $item->qty,
                        'actual_unit_price'  => $item->unit_price,
                        'is_additional'      => false,
                    ]);
                }
            }

            return $report;
        });
    }

    public function reimburser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reimbursed_by');
    }

    public function hasTalangan(): bool
    {
        return (float) $this->remaining_amount < 0;
    }

    public function talanganAmount(): float
    {
        return max(0, -(float) $this->remaining_amount);
    }

    public function hasPendingReimbursement(): bool
    {
        return $this->hasTalangan() && $this->reimbursement_status === 'PENDING';
    }

    public function isReimbursementPaid(): bool
    {
        return $this->hasTalangan() && $this->reimbursement_status === 'PAID';
    }
}