<?php

namespace App\Http\Controllers;

use App\Models\LpjItem;
use App\Models\LpjReceipt;
use App\Models\LpjReport;
use App\Models\Proposal;
use App\Models\ProposalHistory;
use App\Models\User;
use App\Services\FileCompressionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LpjController extends Controller
{
    private function ensureDisbursed(Proposal $proposal): void
    {
        abort_unless($proposal->isDisbursed(), 403, 'LPJ hanya tersedia setelah dana dicairkan.');
    }

    private function canEdit(Proposal $proposal, LpjReport $lpj): bool
    {
        return Auth::id() === $proposal->user_id && $lpj->isEditableByApplicant();
    }

    private function canReview(LpjReport $lpj): bool
    {
        $user = Auth::user();
        return ($user->isChecker() || $user->isKu()) && $lpj->status === 'SUBMITTED';
    }

    private function getKuAccounts()
    {
        return User::where('role_code', 'KU')
            ->whereNotNull('fixed_disbursement_account')
            ->where('fixed_disbursement_account', '!=', '')
            ->get(['id', 'name', 'fixed_disbursement_account']);
    }

    public function show(Proposal $proposal)
    {
        $this->ensureDisbursed($proposal);

        $lpj = LpjReport::initializeFromProposal($proposal);
        $lpj->load(['items.receipt.items', 'receipts.items', 'reviewer', 'reimburser']);
        $proposal->load('user');

        return view('lpj.show', [
            'proposal'   => $proposal,
            'lpj'        => $lpj,
            'canEdit'    => $this->canEdit($proposal, $lpj),
            'canReview'  => $this->canReview($lpj),
            'kuAccounts' => $this->getKuAccounts(),
        ]);
    }

    public function save(Request $request, Proposal $proposal)
    {
        $this->ensureDisbursed($proposal);
        $lpj = LpjReport::initializeFromProposal($proposal);
        abort_unless($this->canEdit($proposal, $lpj), 403, 'LPJ tidak dapat diubah pada status saat ini.');

        $action = $request->input('action', 'draft');

        $validated = $request->validate([
            'summary_note'                  => ['nullable', 'string', 'max:1000'],
            'return_transfer_proof'         => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'merged_receipt_file'           => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'items'                         => ['nullable', 'array'],
            'items.*.actual_qty'            => ['required', 'numeric', 'min:0'],
            'items.*.actual_unit_price'     => ['required', 'numeric', 'min:0'],
            'items.*.merge_receipt'         => ['nullable', 'boolean'],
            'items.*.merge_target'          => ['nullable', 'string', 'max:50'],
            'items.*.receipt_file'          => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'items.*.note'                  => ['nullable', 'string', 'max:255'],
            'new_items'                     => ['nullable', 'array'],
            'new_items.*.name'              => ['required', 'string', 'max:150'],
            'new_items.*.spec'              => ['nullable', 'string', 'max:150'],
            'new_items.*.unit'              => ['nullable', 'string', 'max:50'],
            'new_items.*.actual_qty'        => ['required', 'numeric', 'min:0.01'],
            'new_items.*.actual_unit_price' => ['required', 'numeric', 'min:0'],
            'new_items.*.merge_receipt'     => ['nullable', 'boolean'],
            'new_items.*.merge_target'      => ['nullable', 'string', 'max:50'],
            'new_items.*.receipt_file'      => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'new_items.*.note'              => ['nullable', 'string', 'max:255'],
            'delete_item_ids'               => ['nullable', 'array'],
            'delete_item_ids.*'             => ['integer'],
        ], [
            '*.mimes' => 'File lampiran harus berformat JPG, PNG, WEBP, atau PDF.',
            '*.max'   => 'Ukuran maksimal setiap file adalah 5 MB.',
        ]);

        $returnProofPath = $lpj->return_transfer_proof_path;
        if ($request->hasFile('return_transfer_proof')) {
            if ($returnProofPath) {
                Storage::disk('public')->delete($returnProofPath);
            }
            $returnProofPath = FileCompressionService::compressAndStore(
                $request->file('return_transfer_proof'),
                "lpj-returns/{$proposal->id}"
            );
        }

        DB::transaction(function () use ($request, $proposal, $lpj, $validated, $returnProofPath) {
            if (!empty($validated['delete_item_ids'])) {
                $lpj->items()
                    ->where('is_additional', true)
                    ->whereIn('id', $validated['delete_item_ids'])
                    ->delete();
            }

            $existingSharedReceipt = $lpj->receipts()
                ->withCount('items')
                ->get()
                ->first(fn ($r) => $r->items_count > 1);

            $uploadedMergedReceipt = null;
            if ($request->hasFile('merged_receipt_file')) {
                $file = $request->file('merged_receipt_file');
                $path = FileCompressionService::compressAndStore($file, "lpj-receipts/{$proposal->id}");

                $uploadedMergedReceipt = $lpj->receipts()->create([
                    'title'         => 'Nota Gabungan',
                    'file_path'     => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'receipt_date'  => now()->toDateString(),
                ]);
            }

            $existingItemsMap = $lpj->items()->with('receipt.items')->get()->keyBy('id');

            foreach (($validated['items'] ?? []) as $itemId => $row) {
                /** @var LpjItem|null $item */
                $item = $existingItemsMap->get((int) $itemId);
                if (!$item) {
                    continue;
                }

                $isMerged = !empty($row['merge_receipt']);
                $receiptId = $item->lpj_receipt_id;

                if (!$isMerged) {
                    if ($item->receipt && $item->receipt->items->count() > 1) {
                        $receiptId = null;
                    }

                    if ($request->hasFile("items.{$itemId}.receipt_file")) {
                        $file = $request->file("items.{$itemId}.receipt_file");
                        $path = FileCompressionService::compressAndStore($file, "lpj-receipts/{$proposal->id}");

                        $newRc = $lpj->receipts()->create([
                            'title'         => 'Nota - ' . $item->name,
                            'file_path'     => $path,
                            'original_name' => $file->getClientOriginalName(),
                            'receipt_date'  => now()->toDateString(),
                        ]);
                        $receiptId = $newRc->id;
                    }
                }

                $item->update([
                    'actual_qty'        => $row['actual_qty'],
                    'actual_unit_price' => $row['actual_unit_price'],
                    'lpj_receipt_id'    => $receiptId,
                    'note'              => trim((string) ($row['note'] ?? '')) ?: null,
                ]);
            }

            $createdNewItems = [];
            foreach (($validated['new_items'] ?? []) as $idx => $row) {
                $isMerged = !empty($row['merge_receipt']);
                $receiptId = null;

                if (!$isMerged && $request->hasFile("new_items.{$idx}.receipt_file")) {
                    $file = $request->file("new_items.{$idx}.receipt_file");
                    $path = FileCompressionService::compressAndStore($file, "lpj-receipts/{$proposal->id}");

                    $newRc = $lpj->receipts()->create([
                        'title'         => 'Nota - ' . trim($row['name']),
                        'file_path'     => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'receipt_date'  => now()->toDateString(),
                    ]);
                    $receiptId = $newRc->id;
                }

                $createdNewItems[$idx] = $lpj->items()->create([
                    'name'               => trim($row['name']),
                    'spec'               => trim((string) ($row['spec'] ?? '')) ?: null,
                    'unit'               => trim((string) ($row['unit'] ?? '')) ?: 'pcs',
                    'planned_qty'        => 0,
                    'planned_unit_price' => 0,
                    'actual_qty'         => $row['actual_qty'],
                    'actual_unit_price'  => $row['actual_unit_price'],
                    'lpj_receipt_id'     => $receiptId,
                    'is_additional'      => true,
                    'note'               => trim((string) ($row['note'] ?? '')) ?: null,
                ]);
            }

            $freshItemsMap = $lpj->items()->get()->keyBy('id');

            foreach (($validated['items'] ?? []) as $itemId => $row) {
                if (empty($row['merge_receipt'])) {
                    continue;
                }

                $item = $freshItemsMap->get((int) $itemId);
                if (!$item) {
                    continue;
                }

                $target = (string) ($row['merge_target'] ?? 'merged_box');
                $resolvedReceiptId = str_starts_with($target, 'item_')
                    ? $freshItemsMap->get((int) substr($target, 5))?->lpj_receipt_id
                    : ($uploadedMergedReceipt?->id ?? $existingSharedReceipt?->id);

                $item->update(['lpj_receipt_id' => $resolvedReceiptId]);
            }

            foreach (($validated['new_items'] ?? []) as $idx => $row) {
                if (empty($row['merge_receipt']) || !isset($createdNewItems[$idx])) {
                    continue;
                }

                $target = (string) ($row['merge_target'] ?? 'merged_box');
                $resolvedReceiptId = str_starts_with($target, 'item_')
                    ? $freshItemsMap->get((int) substr($target, 5))?->lpj_receipt_id
                    : ($uploadedMergedReceipt?->id ?? $existingSharedReceipt?->id);

                $createdNewItems[$idx]->update(['lpj_receipt_id' => $resolvedReceiptId]);
            }

            if ($uploadedMergedReceipt) {
                $count = $lpj->items()->where('lpj_receipt_id', $uploadedMergedReceipt->id)->count();
                if ($count > 0) {
                    $uploadedMergedReceipt->update(['title' => "Nota Gabungan ({$count} item)"]);
                }
            }

            $lpj->receipts()->doesntHave('items')->get()->each(function (LpjReceipt $orphan) {
                Storage::disk('public')->delete($orphan->file_path);
                $orphan->delete();
            });

            $totalActual = $lpj->items()->get()->sum(
                fn (LpjItem $i) => (float) $i->actual_qty * (float) $i->actual_unit_price
            );
            $remaining = (float) $lpj->disbursed_amount - $totalActual;

            $reimbursementStatus = $remaining < 0
                ? ($lpj->reimbursement_status === 'PAID' ? 'PAID' : 'PENDING')
                : 'NONE';

            $lpj->update([
                'total_actual'               => $totalActual,
                'remaining_amount'           => $remaining,
                'return_transfer_proof_path' => $returnProofPath,
                'reimbursement_status'       => $reimbursementStatus,
                'summary_note'               => trim((string) ($validated['summary_note'] ?? '')) ?: null,
            ]);
        });

        $lpj->refresh()->load('items');

        if ($action === 'submit') {
            foreach ($lpj->items as $item) {
                if (empty($item->lpj_receipt_id) && empty($item->note)) {
                    return back()->with('error', "Item '{$item->name}' belum memiliki lampiran nota dan keterangannya masih kosong.");
                }
            }

            if ((float) $lpj->remaining_amount > 0 && empty($lpj->return_transfer_proof_path)) {
                return back()->with('error', 'Terdapat sisa dana sebesar Rp ' . number_format($lpj->remaining_amount, 0, ',', '.') . '. Harap transfer ke rekening KU dan unggah Bukti Transfer Pengembalian Sisa Dana.');
            }

            $lpj->update([
                'status'               => 'SUBMITTED',
                'submitted_at'         => now(),
                'reimbursement_status' => (float) $lpj->remaining_amount < 0 ? 'PENDING' : 'NONE',
            ]);

            $msg = (float) $lpj->remaining_amount < 0
                ? 'LPJ berhasil dikirim dengan catatan Dana Talangan Rp ' . number_format($lpj->talanganAmount(), 0, ',', '.') . '. Setelah disahkan, KU akan memproses transfer penggantian ke rekening pengaju.'
                : 'LPJ berhasil dikirim untuk diperiksa oleh Checker / Keuangan.';

            return back()->with('success', $msg);
        }

        return back()->with('success', 'Draf LPJ berhasil disimpan.');
    }

    public function review(Request $request, Proposal $proposal)
    {
        $this->ensureDisbursed($proposal);
        $lpj = LpjReport::initializeFromProposal($proposal);
        abort_unless($this->canReview($lpj), 403, 'Anda tidak berwenang memverifikasi LPJ ini.');

        $validated = $request->validate([
            'decision'      => ['required', 'in:approve,revision'],
            'reviewer_note' => ['nullable', 'string', 'max:1000', 'required_if:decision,revision'],
        ], [
            'reviewer_note.required_if' => 'Catatan revisi wajib diisi jika meminta revisi LPJ.',
        ]);

        if ($validated['decision'] === 'approve') {
            $hasTalangan = (float) $lpj->remaining_amount < 0;

            $lpj->update([
                'status'               => 'APPROVED',
                'reviewed_by'          => Auth::id(),
                'reviewed_at'          => now(),
                'reviewer_note'        => trim((string) ($validated['reviewer_note'] ?? '')) ?: null,
                'reimbursement_status' => $hasTalangan
                    ? ($lpj->reimbursement_status === 'PAID' ? 'PAID' : 'PENDING')
                    : 'NONE',
            ]);

            $msg = $hasTalangan
                ? 'LPJ disahkan. Status otomatis diteruskan ke Keuangan (KU) untuk transfer dana talangan sebesar Rp ' . number_format($lpj->talanganAmount(), 0, ',', '.') . ' ke rekening pengaju.'
                : 'LPJ telah disahkan. Pertanggungjawaban dana selesai.';

            return back()->with('success', $msg);
        }

        $lpj->update([
            'status'        => 'REVISION',
            'reviewed_by'   => Auth::id(),
            'reviewed_at'   => now(),
            'reviewer_note' => trim($validated['reviewer_note']),
        ]);

        return back()->with('success', 'LPJ dikembalikan ke pengaju untuk direvisi.');
    }

    public function reimburse(Request $request, Proposal $proposal)
    {
        $this->ensureDisbursed($proposal);
        $lpj = LpjReport::initializeFromProposal($proposal);

        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isKu(), 403, 'Hanya Keuangan (KU) yang dapat memproses transfer dana talangan.');
        abort_unless($lpj->status === 'APPROVED' && $lpj->hasPendingReimbursement(), 403, 'LPJ ini tidak sedang menunggu transfer dana talangan.');

        $validated = $request->validate([
            'reimbursement_note'  => ['required', 'string', 'max:500'],
            'reimbursement_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'reimbursement_note.required'  => 'Nomor referensi / catatan transfer talangan wajib diisi.',
            'reimbursement_proof.required' => 'Bukti transfer penggantian dana talangan wajib diunggah.',
        ]);

        $path = FileCompressionService::compressAndStore(
            $request->file('reimbursement_proof'),
            "lpj-reimbursements/{$proposal->id}"
        );

        DB::transaction(function () use ($proposal, $lpj, $validated, $path, $user) {
            $lpj->update([
                'reimbursement_status'     => 'PAID',
                'reimbursement_proof_path' => $path,
                'reimbursement_note'       => trim($validated['reimbursement_note']),
                'reimbursed_by'            => $user->id,
                'reimbursed_at'            => now(),
            ]);

            ProposalHistory::create([
                'proposal_id' => $proposal->id,
                'actor_id'    => $user->id,
                'actor_label' => $user->name,
                'action'      => 'Dana Talangan LPJ Ditransfer',
                'note'        => 'Transfer kekurangan Rp ' . number_format($lpj->talanganAmount(), 0, ',', '.') . " ke {$proposal->disbursement_account}. Ref: {$validated['reimbursement_note']}",
            ]);
        });

        return back()->with('success', 'Transfer penggantian dana talangan berhasil dicatat. LPJ kini selesai sepenuhnya.');
    }

    public function print(Proposal $proposal)
    {
        $this->ensureDisbursed($proposal);

        $lpj = LpjReport::initializeFromProposal($proposal);
        $lpj->load(['items.receipt', 'receipts', 'reviewer', 'reimburser']);
        $proposal->load('user');

        return view('lpj.print', [
            'proposal' => $proposal,
            'lpj'      => $lpj,
        ]);
    }
}