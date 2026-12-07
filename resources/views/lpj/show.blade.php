<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LPJ {{ $proposal->code }} — SIPDANA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen antialiased">

    @php
        $sharedReceipt = $lpj->receipts->first(fn ($r) => $r->items->count() > 1);
    @endphp

    {{-- Topbar --}}
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('proposals.show', $proposal) }}"
                   class="w-9 h-9 rounded-lg border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-slate-600 transition">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-900 text-sm">LPJ Penggunaan Dana</span>
                        <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 font-mono text-[11px]">{{ $proposal->code }}</span>
                    </div>
                    <p class="text-[11px] text-slate-500 truncate max-w-md">{{ $proposal->title }}</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('lpj.print', $proposal) }}" target="_blank"
                   class="px-3.5 py-2 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition">
                    <i class="fa-solid fa-print mr-1"></i> Cetak / PDF
                </a>
                <a href="{{ route('proposals.show', $proposal) }}"
                   class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition">
                    Detail Pengajuan
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-5">

        {{-- Notifikasi --}}
        @if(session('success'))
            <div class="px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center justify-between">
                <span><i class="fa-solid fa-circle-check mr-1.5"></i>{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-base leading-none">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center justify-between">
                <span><i class="fa-solid fa-circle-exclamation mr-1.5"></i>{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-base leading-none">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                <div class="font-bold">Periksa kembali input Anda:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Catatan Revisi --}}
        @if($lpj->status === 'REVISION' && $lpj->reviewer_note)
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs space-y-1">
                <div class="font-bold"><i class="fa-solid fa-rotate-left mr-1"></i> Catatan Revisi LPJ ({{ $lpj->reviewer?->name ?? 'Pemeriksa' }}):</div>
                <p>{{ $lpj->reviewer_note }}</p>
            </div>
        @endif

        {{-- Ringkasan Anggaran vs Realisasi --}}
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <p class="text-[11px] font-semibold text-slate-400 uppercase">Status LPJ</p>
                <p class="text-sm font-bold mt-1.5
                    {{ $lpj->status === 'APPROVED' ? 'text-emerald-700' : ($lpj->status === 'REVISION' ? 'text-rose-600' : ($lpj->status === 'SUBMITTED' ? 'text-amber-600' : 'text-slate-800')) }}">
                    {{ match($lpj->status) {
                        'APPROVED'  => 'Disahkan',
                        'SUBMITTED' => 'Menunggu Verifikasi',
                        'REVISION'  => 'Perlu Revisi',
                        default     => 'Draf Pengaju',
                    } }}
                </p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <p class="text-[11px] font-semibold text-slate-400 uppercase">Dana Dicairkan</p>
                <p class="text-lg font-bold text-slate-800 mt-1" id="summaryDisbursed" data-value="{{ (float) $lpj->disbursed_amount }}">
                    Rp {{ number_format($lpj->disbursed_amount, 0, ',', '.') }}
                </p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <p class="text-[11px] font-semibold text-slate-400 uppercase">Total Pengeluaran Riil</p>
                <p class="text-lg font-bold text-teal-700 mt-1" id="summaryActual">
                    Rp {{ number_format($lpj->total_actual, 0, ',', '.') }}
                </p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <p class="text-[11px] font-semibold text-slate-400 uppercase" id="summaryRemainingLabel">
                    {{ (float) $lpj->remaining_amount < 0 ? 'Selisih Lebih (Talangan)' : 'Sisa Dana' }}
                </p>
                <p class="text-lg font-bold mt-1 {{ (float) $lpj->remaining_amount > 0 ? 'text-amber-600' : ((float) $lpj->remaining_amount < 0 ? 'text-rose-600' : 'text-emerald-700') }}" id="summaryRemaining">
                    Rp {{ number_format(abs((float) $lpj->remaining_amount), 0, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Form Utama Realisasi & Lampiran Nota Per Item --}}
        <form action="{{ route('lpj.save', $proposal) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Rincian Realisasi Pengeluaran &amp; Lampiran Nota</h2>
                        <p class="text-[11px] text-slate-500">
                            Lampirkan foto/PDF nota di setiap item. Jika beberapa item berada dalam 1 struk yang sama, centang <strong>Gabungkan nota</strong> untuk mematikan lampiran per-item.
                        </p>
                    </div>
                    @if($canEdit)
                        <button type="button" onclick="addAdditionalItemRow()"
                                class="px-3.5 py-2 rounded-lg border border-teal-300 bg-teal-50 hover:bg-teal-100 text-teal-800 text-xs font-semibold transition shrink-0">
                            + Tambah Item Tambahan
                        </button>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                                <th class="px-4 py-3">Uraian Item</th>
                                <th class="px-3 py-3 text-right">Anggaran Awal</th>
                                <th class="px-3 py-3 w-20">Qty Riil</th>
                                <th class="px-3 py-3 w-32">Harga Riil</th>
                                <th class="px-3 py-3 text-right">Subtotal Riil</th>
                                <th class="px-3 py-3 w-64">Lampiran Nota (Foto / PDF)</th>
                                <th class="px-3 py-3 w-40">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody id="lpjItemsBody" class="divide-y divide-slate-100">
                            @foreach($lpj->items as $item)
                                @php
                                    $isMergedRow = $item->receipt && $item->receipt->items->count() > 1;
                                @endphp
                                <tr class="lpj-item-row hover:bg-slate-50/60 align-top" data-row-id="{{ $item->id }}">
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-800">
                                            {{ $item->name }}
                                            @if($item->is_additional)
                                                <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 text-[10px]">Tambahan</span>
                                            @endif
                                        </div>
                                        @if($item->spec)
                                            <div class="text-[11px] text-slate-400">{{ $item->spec }}</div>
                                        @endif
                                        @if($canEdit && $item->is_additional)
                                            <label class="inline-flex items-center gap-1 mt-1 text-[10px] text-rose-600 cursor-pointer">
                                                <input type="checkbox" name="delete_item_ids[]" value="{{ $item->id }}"> Hapus item ini
                                            </label>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap text-slate-500">
                                        @if($item->is_additional)
                                            <span class="italic text-[11px]">-</span>
                                        @else
                                            <div>{{ rtrim(rtrim(number_format($item->planned_qty, 2, '.', ''), '0'), '.') }} {{ $item->unit }} &times; {{ number_format($item->planned_unit_price, 0, ',', '.') }}</div>
                                            <div class="font-semibold text-slate-700">Rp {{ number_format($item->plannedTotal(), 0, ',', '.') }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3">
                                        @if($canEdit)
                                            <input type="number" step="0.01" min="0"
                                                   name="items[{{ $item->id }}][actual_qty]"
                                                   value="{{ rtrim(rtrim(number_format($item->actual_qty, 2, '.', ''), '0'), '.') }}"
                                                   oninput="recalculateLpjTotals()"
                                                   class="item-qty w-full px-2 py-1.5 rounded-lg border border-slate-300 text-right focus:outline-none focus:border-teal-600">
                                        @else
                                            <span>{{ rtrim(rtrim(number_format($item->actual_qty, 2, '.', ''), '0'), '.') }} {{ $item->unit }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3">
                                        @if($canEdit)
                                            <input type="number" step="1" min="0"
                                                   name="items[{{ $item->id }}][actual_unit_price]"
                                                   value="{{ (int) $item->actual_unit_price }}"
                                                   oninput="recalculateLpjTotals()"
                                                   class="item-price w-full px-2 py-1.5 rounded-lg border border-slate-300 text-right focus:outline-none focus:border-teal-600">
                                        @else
                                            <span>Rp {{ number_format($item->actual_unit_price, 0, ',', '.') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-right font-bold text-slate-800 whitespace-nowrap item-subtotal">
                                        Rp {{ number_format($item->actualTotal(), 0, ',', '.') }}
                                    </td>
                                    <td class="px-3 py-3 space-y-2">
                                        @if($canEdit)
                                            {{-- Input Lampiran Per-Item --}}
                                            <div class="individual-upload-wrap {{ $isMergedRow ? 'opacity-40 pointer-events-none' : '' }}">
                                                @if($item->receipt && !$isMergedRow)
                                                    <div class="mb-1 flex items-center justify-between text-[11px]">
                                                        <a href="{{ asset('storage/' . $item->receipt->file_path) }}" target="_blank"
                                                           class="text-teal-700 font-semibold hover:underline truncate">
                                                            <i class="fa-solid fa-paperclip mr-1"></i>Lihat nota tersimpan
                                                        </a>
                                                    </div>
                                                @endif
                                                <input type="file"
                                                       name="items[{{ $item->id }}][receipt_file]"
                                                       accept=".jpg,.jpeg,.png,.webp,.pdf"
                                                       @disabled($isMergedRow)
                                                       class="individual-file-input block w-full text-[11px] text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-[11px] file:font-semibold file:bg-slate-800 file:text-white hover:file:bg-slate-700 disabled:cursor-not-allowed">
                                            </div>

                                            {{-- Checklist Gabungkan Nota --}}
                                            <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-teal-700 cursor-pointer select-none">
                                                <input type="checkbox"
                                                       name="items[{{ $item->id }}][merge_receipt]"
                                                       value="1"
                                                       @checked($isMergedRow)
                                                       onchange="handleMergeToggle(this)"
                                                       class="merge-checkbox rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                                                <span>Gabungkan nota</span>
                                            </label>

                                            {{-- Pilihan Target Penggabungan (Muncul saat diceklis) --}}
                                            <div class="merge-target-wrap {{ $isMergedRow ? '' : 'hidden' }} space-y-1">
                                                <div class="text-[10px] text-amber-700 font-medium">
                                                    <i class="fa-solid fa-link mr-0.5"></i> Lampiran dimatikan — difoto jadi 1:
                                                </div>
                                                <select name="items[{{ $item->id }}][merge_target]"
                                                        onchange="refreshMergedBoxVisibility()"
                                                        class="merge-target-select w-full px-2 py-1 rounded border border-amber-300 bg-amber-50/70 text-[11px] text-slate-800 focus:outline-none">
                                                    <option value="merged_box">1 Nota Gabungan (upload di bawah)</option>
                                                    @foreach($lpj->items as $other)
                                                        @if($other->id !== $item->id)
                                                            <option value="item_{{ $other->id }}">Ikut nota item: {{ $other->name }}</option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </div>
                                        @else
                                            @if($item->receipt)
                                                <a href="{{ asset('storage/' . $item->receipt->file_path) }}" target="_blank"
                                                   class="inline-flex items-center gap-1 text-teal-700 font-semibold hover:underline">
                                                    <i class="fa-solid fa-paperclip"></i>
                                                    <span>{{ $item->receipt->title }}</span>
                                                </a>
                                            @else
                                                <span class="text-slate-400 italic">Tanpa nota</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-3 py-3">
                                        @if($canEdit)
                                            <input type="text"
                                                   name="items[{{ $item->id }}][note]"
                                                   value="{{ $item->note }}"
                                                   placeholder="Wajib jika tanpa nota"
                                                   class="w-full px-2 py-1.5 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-teal-600">
                                        @else
                                            <span class="text-slate-600">{{ $item->note ?: '-' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Box Upload 1 Nota Gabungan (Muncul otomatis jika ada item yang mencentang "Gabungkan nota") --}}
            @if($canEdit)
                <div id="mergedReceiptUploadBox" class="{{ $sharedReceipt ? '' : 'hidden' }} bg-teal-50/70 rounded-xl border-2 border-teal-200 p-5 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="text-xs font-bold text-teal-900">
                            <i class="fa-solid fa-images mr-1"></i> Lampiran Nota Gabungan (<span id="mergedItemsCounter">{{ $sharedReceipt ? $sharedReceipt->items->count() : 0 }}</span> Item Digabungkan)
                        </div>
                        <span class="px-2 py-0.5 rounded bg-teal-600 text-white text-[10px] font-semibold">1 Foto / PDF untuk Semua Item Terpilih</span>
                    </div>
                    <p class="text-[11px] text-teal-800">
                        Unggah 1 foto atau file PDF struk yang memuat seluruh item yang Anda centang <strong>Gabungkan nota</strong> di atas.
                    </p>
                    @if($sharedReceipt)
                        <div class="text-xs">
                            <a href="{{ asset('storage/' . $sharedReceipt->file_path) }}" target="_blank"
                               class="inline-flex items-center gap-1 font-semibold text-teal-800 hover:underline">
                                <i class="fa-solid fa-file-circle-check"></i> Lihat Nota Gabungan Tersimpan ({{ $sharedReceipt->original_name ?? $sharedReceipt->title }})
                            </a>
                        </div>
                    @endif
                    <input type="file" name="merged_receipt_file" accept=".jpg,.jpeg,.png,.webp,.pdf"
                           class="block w-full text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-700 file:text-white hover:file:bg-teal-800">
                </div>
            @endif

            {{-- Sisa Dana, Talangan & Catatan Pelaksanaan --}}
            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                <h2 class="text-sm font-bold text-slate-800">Sisa Dana, Talangan &amp; Catatan Pertanggungjawaban</h2>

                {{-- A. Jika Ada Sisa Dana -> Tampilkan Rekening KU dari Admin --}}
                <div id="returnProofSection" class="{{ (float) $lpj->remaining_amount > 0 ? '' : 'hidden' }} p-4 rounded-xl bg-amber-50 border border-amber-200 space-y-3">
                    <div class="text-xs font-bold text-amber-900">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i> Terdapat Sisa Dana yang Harus Ditransfer ke Rekening Keuangan (KU)
                    </div>

                    <div class="p-3 rounded-lg bg-white border border-amber-200 text-xs space-y-1">
                        <div class="text-[11px] font-semibold text-slate-500 uppercase">Rekening Tujuan Pengembalian (Keuangan / KU):</div>
                        @if($kuAccounts->isNotEmpty())
                            @foreach($kuAccounts as $kuAcc)
                                <div class="font-bold text-slate-900">
                                    <i class="fa-solid fa-building-columns text-teal-700 mr-1"></i>
                                    {{ $kuAcc->fixed_disbursement_account }}
                                    <span class="text-[11px] font-normal text-slate-500">({{ $kuAcc->name }})</span>
                                </div>
                            @endforeach
                        @else
                            <div class="text-rose-600 font-medium">
                                Nomor rekening KU belum diatur oleh Admin di menu Kelola Akun. Silakan konfirmasi ke bagian Keuangan (KU).
                            </div>
                        @endif
                    </div>

                    <p class="text-[11px] text-amber-800">
                        Transfer sisa dana sebesar <strong id="returnNominalText">Rp {{ number_format(max(0, (float) $lpj->remaining_amount), 0, ',', '.') }}</strong> ke rekening KU di atas, lalu unggah bukti transfernya di bawah ini.
                    </p>

                    @if($lpj->return_transfer_proof_path)
                        <div class="text-xs">
                            <a href="{{ asset('storage/' . $lpj->return_transfer_proof_path) }}" target="_blank"
                               class="inline-flex items-center gap-1 font-semibold text-teal-700 hover:underline">
                                <i class="fa-solid fa-file-circle-check"></i> Lihat Bukti Transfer Sisa Dana Tersimpan
                            </a>
                        </div>
                    @endif
                    @if($canEdit)
                        <input type="file" name="return_transfer_proof" accept=".jpg,.jpeg,.png,.webp,.pdf"
                               class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-600 file:text-white hover:file:bg-amber-700">
                    @endif
                </div>

                {{-- B. Jika Ada Dana Talangan -> Info Otomatis Masuk LPJ & Tujuan Rekening Pengaju --}}
                <div id="talanganInfoSection" class="{{ (float) $lpj->remaining_amount < 0 ? '' : 'hidden' }} p-4 rounded-xl bg-rose-50 border border-rose-200 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-rose-900">
                            <i class="fa-solid fa-hand-holding-dollar mr-1"></i> Tercatat Dana Talangan (Pengeluaran Melebihi Dana Cair)
                        </span>
                        @if($lpj->isReimbursementPaid())
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold">
                                Sudah Ditransfer KU
                            </span>
                        @elseif($lpj->status === 'APPROVED')
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-500 text-white text-[10px] font-bold">
                                Menunggu Transfer KU
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-700 text-white text-[10px] font-bold">
                                Otomatis Diajukan ke KU via LPJ
                            </span>
                        @endif
                    </div>

                    <p class="text-[11px] text-rose-800">
                        Selisih kekurangan dana sebesar <strong id="talanganNominalText">Rp {{ number_format($lpj->talanganAmount(), 0, ',', '.') }}</strong> otomatis masuk ke antrean Keuangan (KU) setelah LPJ disahkan dan akan ditransfer ke rekening pengaju yang terdaftar di awal:
                    </p>

                    <div class="p-3 rounded-lg bg-white border border-rose-200 text-xs">
                        <span class="text-[11px] text-slate-500 block">Rekening Pengaju (Dari Pengajuan Awal):</span>
                        <span class="font-bold text-slate-900">{{ $proposal->disbursement_account ?: 'Belum tercantum' }}</span>
                    </div>

                    @if($lpj->isReimbursementPaid())
                        <div class="pt-1 text-xs text-emerald-800 space-y-1">
                            <div>
                                <i class="fa-solid fa-circle-check mr-1"></i>
                                <strong>Sudah diganti oleh {{ $lpj->reimburser?->name ?? 'KU' }}</strong>
                                pada {{ $lpj->reimbursed_at?->format('d/m/Y H:i') }}
                                @if($lpj->reimbursement_note) ({{ $lpj->reimbursement_note }}) @endif
                            </div>
                            @if($lpj->reimbursement_proof_path)
                                <a href="{{ asset('storage/' . $lpj->reimbursement_proof_path) }}" target="_blank"
                                   class="inline-flex items-center gap-1 font-semibold text-teal-700 hover:underline">
                                    <i class="fa-solid fa-file-invoice"></i> Lihat Bukti Transfer Penggantian Talangan (KU)
                                </a>
                            @endif
                        </div>
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Ringkasan Pelaksanaan / Penggunaan Dana (Opsional)</label>
                    @if($canEdit)
                        <textarea name="summary_note" rows="2" placeholder="Misal: Seluruh kegiatan berjalan lancar..."
                                  class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-teal-600">{{ old('summary_note', $lpj->summary_note) }}</textarea>
                    @else
                        <p class="text-xs text-slate-600 bg-slate-50 p-3 rounded-lg border border-slate-200">{{ $lpj->summary_note ?: 'Tidak ada catatan tambahan.' }}</p>
                    @endif
                </div>

                @if($canEdit)
                    <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="submit" name="action" value="draft"
                                class="px-4 py-2 rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition">
                            Simpan Draf
                        </button>
                        <button type="submit" name="action" value="submit"
                                onclick="return confirm('Kirim LPJ sekarang?')"
                                class="px-5 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition">
                            Kirim LPJ untuk Verifikasi
                        </button>
                    </div>
                @endif
            </div>
        </form>

        {{-- Panel Verifikasi LPJ (Checker / KU) --}}
        @if($canReview)
            <div class="bg-white rounded-xl border-2 border-teal-200 p-5 space-y-3">
                <h3 class="text-sm font-bold text-slate-900">Verifikasi LPJ (Checker / Keuangan)</h3>
                <p class="text-xs text-slate-500">Periksa kesesuaian angka realisasi dengan bukti nota serta bukti transfer sisa dana (jika ada).</p>
                <form action="{{ route('lpj.review', $proposal) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Pemeriksa (Wajib jika meminta revisi)</label>
                        <textarea name="reviewer_note" rows="2" placeholder="Tulis catatan verifikasi atau bagian nota yang perlu diperbaiki..."
                                  class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-teal-600"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <button type="submit" name="decision" value="revision"
                                class="px-4 py-2 rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition">
                            Minta Revisi LPJ
                        </button>
                        <button type="submit" name="decision" value="approve"
                                onclick="return confirm('Sahkan LPJ ini?')"
                                class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">
                            Sahkan LPJ
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Panel Transfer Dana Talangan Khusus KU (Muncul otomatis jika LPJ disahkan dan ada talangan) --}}
        @if(auth()->user()->isKu() && $lpj->status === 'APPROVED' && $lpj->hasPendingReimbursement())
            <div class="bg-white rounded-xl border-2 border-amber-400 p-5 space-y-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">
                            <i class="fa-solid fa-money-bill-transfer text-amber-600 mr-1.5"></i> Pelunasan Dana Talangan LPJ (Khusus Keuangan / KU)
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">LPJ ini memiliki selisih pengeluaran lebih yang harus diganti ke rekening pengaju.</p>
                    </div>
                    <span class="px-3 py-1 rounded-lg bg-amber-100 text-amber-900 font-bold text-xs">
                        Nominal Transfer: Rp {{ number_format($lpj->talanganAmount(), 0, ',', '.') }}
                    </span>
                </div>

                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs space-y-1">
                    <div class="text-[11px] font-semibold text-amber-800 uppercase">Transfer ke Rekening Pengaju (Dari Pengajuan Awal):</div>
                    <div class="text-sm font-bold text-slate-900">{{ $proposal->disbursement_account }}</div>
                    <div class="text-[11px] text-slate-600">Atas nama / Unit: <strong>{{ $proposal->user?->name }}</strong></div>
                </div>

                <form action="{{ route('lpj.reimburse', $proposal) }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nomor Referensi / Catatan Transfer KU <span class="text-rose-600">*</span></label>
                        <input type="text" name="reimbursement_note" required placeholder="Misal: Transfer BSI Ref #882910 penggantian talangan LPJ"
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:border-teal-600">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Upload Bukti Transfer ke Pengaju (JPG/PNG/PDF) <span class="text-rose-600">*</span></label>
                        <input type="file" name="reimbursement_proof" required accept=".jpg,.jpeg,.png,.webp,.pdf"
                               class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-600 file:text-white hover:file:bg-amber-700">
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit"
                                onclick="return confirm('Konfirmasi bahwa dana talangan sebesar Rp {{ number_format($lpj->talanganAmount(), 0, ',', '.') }} sudah ditransfer ke {{ addslashes($proposal->disbursement_account) }}?')"
                                class="px-5 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold transition">
                            Konfirmasi Transfer Talangan Selesai
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </main>

    <script>
        const existingItemOptionsHtml = `
            <option value="merged_box">1 Nota Gabungan (upload di bawah)</option>
            @foreach($lpj->items as $other)
                <option value="item_{{ $other->id }}">Ikut nota item: {{ addslashes($other->name) }}</option>
            @endforeach
        `;

        let newRowCounter = 0;

        function handleMergeToggle(checkbox) {
            const row = checkbox.closest('.lpj-item-row');
            const uploadWrap = row.querySelector('.individual-upload-wrap');
            const fileInput = row.querySelector('.individual-file-input');
            const targetWrap = row.querySelector('.merge-target-wrap');

            if (checkbox.checked) {
                if (fileInput) {
                    fileInput.value = '';
                    fileInput.disabled = true;
                }
                if (uploadWrap) uploadWrap.classList.add('opacity-40', 'pointer-events-none');
                if (targetWrap) targetWrap.classList.remove('hidden');
            } else {
                if (fileInput) fileInput.disabled = false;
                if (uploadWrap) uploadWrap.classList.remove('opacity-40', 'pointer-events-none');
                if (targetWrap) targetWrap.classList.add('hidden');
            }

            refreshMergedBoxVisibility();
        }

        function refreshMergedBoxVisibility() {
            const box = document.getElementById('mergedReceiptUploadBox');
            const counterEl = document.getElementById('mergedItemsCounter');
            if (!box) return;

            let mergedBoxCount = 0;
            document.querySelectorAll('.lpj-item-row').forEach(row => {
                const cb = row.querySelector('.merge-checkbox');
                const sel = row.querySelector('.merge-target-select');
                if (cb && cb.checked && (!sel || sel.value === 'merged_box')) {
                    mergedBoxCount++;
                }
            });

            if (counterEl) counterEl.textContent = mergedBoxCount;
            box.classList.toggle('hidden', mergedBoxCount === 0);
        }

        function addAdditionalItemRow() {
            const tbody = document.getElementById('lpjItemsBody');
            const idx = newRowCounter++;
            const tr = document.createElement('tr');
            tr.className = 'lpj-item-row bg-amber-50/30 align-top';
            tr.innerHTML = `
                <td class="px-4 py-3 space-y-1">
                    <input type="text" name="new_items[${idx}][name]" required placeholder="Nama item tambahan..."
                           class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-teal-600">
                    <div class="flex gap-1.5">
                        <input type="text" name="new_items[${idx}][spec]" placeholder="Spesifikasi"
                               class="w-2/3 px-2 py-1 rounded border border-slate-300 text-[11px]">
                        <input type="text" name="new_items[${idx}][unit]" value="pcs" placeholder="Satuan"
                               class="w-1/3 px-2 py-1 rounded border border-slate-300 text-[11px]">
                    </div>
                    <button type="button" onclick="this.closest('tr').remove(); recalculateLpjTotals(); refreshMergedBoxVisibility();"
                            class="text-[10px] text-rose-600 hover:underline">Batal tambah</button>
                </td>
                <td class="px-3 py-3 text-right text-slate-400 italic text-[11px]">Tambahan</td>
                <td class="px-3 py-3">
                    <input type="number" step="0.01" min="0.01" name="new_items[${idx}][actual_qty]" value="1" required
                           oninput="recalculateLpjTotals()"
                           class="item-qty w-full px-2 py-1.5 rounded-lg border border-slate-300 text-right text-xs">
                </td>
                <td class="px-3 py-3">
                    <input type="number" step="1" min="0" name="new_items[${idx}][actual_unit_price]" value="0" required
                           oninput="recalculateLpjTotals()"
                           class="item-price w-full px-2 py-1.5 rounded-lg border border-slate-300 text-right text-xs">
                </td>
                <td class="px-3 py-3 text-right font-bold text-slate-800 whitespace-nowrap item-subtotal">Rp 0</td>
                <td class="px-3 py-3 space-y-2">
                    <div class="individual-upload-wrap">
                        <input type="file" name="new_items[${idx}][receipt_file]" accept=".jpg,.jpeg,.png,.webp,.pdf"
                               class="individual-file-input block w-full text-[11px] text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-[11px] file:font-semibold file:bg-slate-800 file:text-white hover:file:bg-slate-700 disabled:cursor-not-allowed">
                    </div>
                    <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-teal-700 cursor-pointer select-none">
                        <input type="checkbox" name="new_items[${idx}][merge_receipt]" value="1"
                               onchange="handleMergeToggle(this)"
                               class="merge-checkbox rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                        <span>Gabungkan nota</span>
                    </label>
                    <div class="merge-target-wrap hidden space-y-1">
                        <div class="text-[10px] text-amber-700 font-medium">
                            <i class="fa-solid fa-link mr-0.5"></i> Lampiran dimatikan — difoto jadi 1:
                        </div>
                        <select name="new_items[${idx}][merge_target]" onchange="refreshMergedBoxVisibility()"
                                class="merge-target-select w-full px-2 py-1 rounded border border-amber-300 bg-amber-50/70 text-[11px] text-slate-800">
                            ${existingItemOptionsHtml}
                        </select>
                    </div>
                </td>
                <td class="px-3 py-3">
                    <input type="text" name="new_items[${idx}][note]" placeholder="Wajib jika tanpa nota"
                           class="w-full px-2 py-1.5 rounded-lg border border-slate-300 text-xs">
                </td>
            `;
            tbody.appendChild(tr);
            recalculateLpjTotals();
        }

        function formatRupiah(num) {
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        }

        function recalculateLpjTotals() {
            let totalActual = 0;
            document.querySelectorAll('.lpj-item-row').forEach(row => {
                const qty = parseFloat(row.querySelector('.item-qty')?.value || 0);
                const price = parseFloat(row.querySelector('.item-price')?.value || 0);
                const sub = qty * price;
                totalActual += sub;

                const subCell = row.querySelector('.item-subtotal');
                if (subCell) subCell.textContent = formatRupiah(sub);
            });

            const disbursed = parseFloat(document.getElementById('summaryDisbursed')?.dataset.value || 0);
            const remaining = disbursed - totalActual;

            document.getElementById('summaryActual').textContent = formatRupiah(totalActual);

            const remLabel = document.getElementById('summaryRemainingLabel');
            const remVal = document.getElementById('summaryRemaining');
            remLabel.textContent = remaining < 0 ? 'Selisih Lebih (Talangan)' : 'Sisa Dana';
            remVal.textContent = formatRupiah(Math.abs(remaining));

            const proofBox = document.getElementById('returnProofSection');
            if (proofBox) {
                proofBox.classList.toggle('hidden', remaining <= 0);
                const retText = document.getElementById('returnNominalText');
                if (retText && remaining > 0) retText.textContent = formatRupiah(remaining);
            }

            const talanganBox = document.getElementById('talanganInfoSection');
            if (talanganBox) {
                talanganBox.classList.toggle('hidden', remaining >= 0);
                const talText = document.getElementById('talanganNominalText');
                if (talText && remaining < 0) talText.textContent = formatRupiah(Math.abs(remaining));
            }
        }

        document.addEventListener('DOMContentLoaded', refreshMergedBoxVisibility);
    </script>
</body>
</html>