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
                            Klik <strong>Lampirkan Nota</strong> untuk memilih dari dokumen atau memotret langsung dengan kamera. Centang <strong>Gabungkan nota</strong> jika beberapa item ada dalam 1 struk.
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
                                            {{-- Input Lampiran Per-Item (Dokumen / Kamera) --}}
                                            <div class="individual-upload-wrap {{ $isMergedRow ? 'opacity-40 pointer-events-none' : '' }} space-y-1.5">
                                                @if($item->receipt && !$isMergedRow)
                                                    <div class="flex items-center justify-between text-[11px]">
                                                        <button type="button"
                                                                onclick="openFilePreviewModal('{{ asset('storage/' . $item->receipt->file_path) }}', 'Nota - {{ addslashes($item->name) }}')"
                                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-teal-700 font-semibold hover:bg-teal-100 transition">
                                                            <i class="fa-solid fa-eye"></i>
                                                            <span>Lihat nota tersimpan</span>
                                                        </button>
                                                    </div>
                                                @endif

                                                <div class="attachment-picker relative" data-default-label="Lampirkan Nota">
                                                    <input type="file"
                                                           name="items[{{ $item->id }}][receipt_file]"
                                                           accept="image/*,.jpg,.jpeg,.png,.webp,.pdf"
                                                           @disabled($isMergedRow)
                                                           class="individual-file-input real-file-input sr-only">

                                                    <button type="button"
                                                            onclick="toggleAttachMenu(this)"
                                                            class="attach-trigger-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold transition shadow-2xs">
                                                        <i class="fa-solid fa-paperclip text-teal-600"></i>
                                                        <span class="attach-btn-label">Lampirkan Nota</span>
                                                        <i class="fa-solid fa-chevron-down text-[9px] text-slate-400 ml-0.5"></i>
                                                    </button>

                                                    <div class="attach-menu hidden fixed w-48 rounded-xl bg-white border border-slate-200 shadow-xl py-1.5 z-50">
                                                        <button type="button"
                                                                onclick="triggerDocumentPicker(this)"
                                                                class="w-full px-3.5 py-2 text-left text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2.5 transition">
                                                            <i class="fa-solid fa-folder-open text-amber-500 w-4 text-center"></i>
                                                            <span>Pilih dari Dokumen</span>
                                                        </button>
                                                        <button type="button"
                                                                onclick="triggerCameraPicker(this)"
                                                                class="w-full px-3.5 py-2 text-left text-xs text-slate-700 hover:bg-teal-50 hover:text-teal-800 flex items-center gap-2.5 transition">
                                                            <i class="fa-solid fa-camera text-teal-600 w-4 text-center"></i>
                                                            <span>Ambil Foto (Kamera)</span>
                                                        </button>
                                                    </div>

                                                    <div class="attach-status hidden mt-1.5 flex items-center justify-between gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-800 font-medium">
                                                        <span class="inline-flex items-center gap-1 min-w-0">
                                                            <i class="fa-solid fa-check-circle text-emerald-600 shrink-0"></i>
                                                            <span class="attach-file-info truncate"></span>
                                                        </span>
                                                        <button type="button" onclick="previewPickedAttachment(this)" title="Lihat hasil foto/dokumen"
                                                                class="px-1.5 py-0.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-semibold transition">
                                                            <i class="fa-solid fa-eye mr-0.5"></i>Lihat
                                                        </button>
                                                        <button type="button" onclick="clearAttachment(this)" title="Hapus lampiran"
                                                                class="text-slate-400 hover:text-rose-600 shrink-0 px-1">
                                                            <i class="fa-solid fa-xmark"></i>
                                                        </button>
                                                    </div>
                                                </div>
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
                                                <button type="button"
                                                        onclick="openFilePreviewModal('{{ asset('storage/' . $item->receipt->file_path) }}', '{{ addslashes($item->receipt->title) }}')"
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-teal-50 border border-teal-200 text-teal-700 font-semibold hover:bg-teal-100 transition text-left">
                                                    <i class="fa-solid fa-eye"></i>
                                                    <span>{{ $item->receipt->title }}</span>
                                                </button>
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
                        Lampirkan 1 foto (bisa langsung dari kamera) atau file PDF struk yang memuat seluruh item yang Anda centang <strong>Gabungkan nota</strong> di atas.
                    </p>
                    @if($sharedReceipt)
                        <div class="text-xs">
                            <button type="button"
                                    onclick="openFilePreviewModal('{{ asset('storage/' . $sharedReceipt->file_path) }}', '{{ addslashes($sharedReceipt->original_name ?? $sharedReceipt->title) }}')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white border border-teal-300 font-semibold text-teal-800 hover:bg-teal-50 transition">
                                <i class="fa-solid fa-eye"></i> Lihat Nota Gabungan Tersimpan ({{ $sharedReceipt->original_name ?? $sharedReceipt->title }})
                            </button>
                        </div>
                    @endif

                    <div class="attachment-picker relative inline-block" data-default-label="Lampirkan Nota Gabungan">
                        <input type="file"
                               name="merged_receipt_file"
                               accept="image/*,.jpg,.jpeg,.png,.webp,.pdf"
                               class="real-file-input sr-only">

                        <button type="button"
                                onclick="toggleAttachMenu(this)"
                                class="attach-trigger-btn inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition">
                            <i class="fa-solid fa-paperclip"></i>
                            <span class="attach-btn-label">Lampirkan Nota Gabungan</span>
                            <i class="fa-solid fa-chevron-down text-[10px] opacity-80 ml-0.5"></i>
                        </button>

                        <div class="attach-menu hidden fixed w-48 rounded-xl bg-white border border-slate-200 shadow-xl py-1.5 z-50">
                            <button type="button"
                                    onclick="triggerDocumentPicker(this)"
                                    class="w-full px-3.5 py-2 text-left text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2.5 transition">
                                <i class="fa-solid fa-folder-open text-amber-500 w-4 text-center"></i>
                                <span>Pilih dari Dokumen</span>
                            </button>
                            <button type="button"
                                    onclick="triggerCameraPicker(this)"
                                    class="w-full px-3.5 py-2 text-left text-xs text-slate-700 hover:bg-teal-50 hover:text-teal-800 flex items-center gap-2.5 transition">
                                <i class="fa-solid fa-camera text-teal-600 w-4 text-center"></i>
                                <span>Ambil Foto (Kamera)</span>
                            </button>
                        </div>

                        <div class="attach-status hidden mt-2 inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-white border border-teal-300 text-xs text-teal-900 font-medium">
                            <i class="fa-solid fa-check-circle text-emerald-600"></i>
                            <span class="attach-file-info truncate max-w-[260px]"></span>
                            <button type="button" onclick="previewPickedAttachment(this)" title="Lihat hasil foto/dokumen"
                                    class="px-1.5 py-0.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-semibold transition">
                                <i class="fa-solid fa-eye mr-0.5"></i>Lihat
                            </button>
                            <button type="button" onclick="clearAttachment(this)" title="Hapus lampiran"
                                    class="text-slate-400 hover:text-rose-600 ml-1">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>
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
                        Transfer sisa dana sebesar <strong id="returnNominalText">Rp {{ number_format(max(0, (float) $lpj->remaining_amount), 0, ',', '.') }}</strong> ke rekening KU di atas, lalu lampirkan bukti transfernya di bawah ini.
                    </p>

                    @if($lpj->return_transfer_proof_path)
                        <div class="text-xs">
                            <button type="button"
                                    onclick="openFilePreviewModal('{{ asset('storage/' . $lpj->return_transfer_proof_path) }}', 'Bukti Transfer Sisa Dana')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white border border-amber-300 font-semibold text-teal-700 hover:bg-amber-100/50 transition">
                                <i class="fa-solid fa-eye"></i> Lihat Bukti Transfer Sisa Dana Tersimpan
                            </button>
                        </div>
                    @endif
                    
                    @if($canEdit)
                        <div class="attachment-picker relative inline-block" data-default-label="Lampirkan Bukti Transfer">
                            <input type="file"
                                   name="return_transfer_proof"
                                   accept="image/*,.jpg,.jpeg,.png,.webp,.pdf"
                                   class="real-file-input sr-only">

                            <button type="button"
                                    onclick="toggleAttachMenu(this)"
                                    class="attach-trigger-btn inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition">
                                <i class="fa-solid fa-paperclip"></i>
                                <span class="attach-btn-label">Lampirkan Bukti Transfer</span>
                                <i class="fa-solid fa-chevron-down text-[10px] opacity-80 ml-0.5"></i>
                            </button>

                            <div class="attach-menu hidden fixed w-48 rounded-xl bg-white border border-slate-200 shadow-xl py-1.5 z-50">
                                <button type="button"
                                        onclick="triggerDocumentPicker(this)"
                                        class="w-full px-3.5 py-2 text-left text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2.5 transition">
                                    <i class="fa-solid fa-folder-open text-amber-500 w-4 text-center"></i>
                                    <span>Pilih dari Dokumen</span>
                                </button>
                                <button type="button"
                                        onclick="triggerCameraPicker(this)"
                                        class="w-full px-3.5 py-2 text-left text-xs text-slate-700 hover:bg-teal-50 hover:text-teal-800 flex items-center gap-2.5 transition">
                                    <i class="fa-solid fa-camera text-teal-600 w-4 text-center"></i>
                                    <span>Ambil Foto (Kamera)</span>
                                </button>
                            </div>

                            <div class="attach-status hidden mt-2 inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-white border border-amber-300 text-xs text-amber-900 font-medium">
                                <i class="fa-solid fa-check-circle text-emerald-600"></i>
                                <span class="attach-file-info truncate max-w-[260px]"></span>
                                <button type="button" onclick="previewPickedAttachment(this)" title="Lihat hasil foto/dokumen"
                                        class="px-1.5 py-0.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-semibold transition">
                                    <i class="fa-solid fa-eye mr-0.5"></i>Lihat
                                </button>
                                <button type="button" onclick="clearAttachment(this)" title="Hapus lampiran"
                                        class="text-slate-400 hover:text-rose-600 ml-1">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                        </div>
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
                                <button type="button"
                                        onclick="openFilePreviewModal('{{ asset('storage/' . $lpj->reimbursement_proof_path) }}', 'Bukti Transfer Penggantian Talangan (KU)')"
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white border border-emerald-300 font-semibold text-teal-700 hover:bg-emerald-50 transition">
                                    <i class="fa-solid fa-eye"></i> Lihat Bukti Transfer Penggantian Talangan (KU)
                                </button>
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
                        <label class="block font-semibold text-slate-700 mb-1">Lampirkan Bukti Transfer ke Pengaju (Foto / PDF) <span class="text-rose-600">*</span></label>
                        <div class="attachment-picker relative inline-block" data-default-label="Lampirkan Bukti Transfer">
                            <input type="file"
                                   name="reimbursement_proof"
                                   required
                                   accept="image/*,.jpg,.jpeg,.png,.webp,.pdf"
                                   class="real-file-input sr-only">

                            <button type="button"
                                    onclick="toggleAttachMenu(this)"
                                    class="attach-trigger-btn inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition">
                                <i class="fa-solid fa-paperclip"></i>
                                <span class="attach-btn-label">Lampirkan Bukti Transfer</span>
                                <i class="fa-solid fa-chevron-down text-[10px] opacity-80 ml-0.5"></i>
                            </button>

                            <div class="attach-menu hidden fixed w-48 rounded-xl bg-white border border-slate-200 shadow-xl py-1.5 z-50">
                                <button type="button"
                                        onclick="triggerDocumentPicker(this)"
                                        class="w-full px-3.5 py-2 text-left text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2.5 transition">
                                    <i class="fa-solid fa-folder-open text-amber-500 w-4 text-center"></i>
                                    <span>Pilih dari Dokumen</span>
                                </button>
                                <button type="button"
                                        onclick="triggerCameraPicker(this)"
                                        class="w-full px-3.5 py-2 text-left text-xs text-slate-700 hover:bg-teal-50 hover:text-teal-800 flex items-center gap-2.5 transition">
                                    <i class="fa-solid fa-camera text-teal-600 w-4 text-center"></i>
                                    <span>Ambil Foto (Kamera)</span>
                                </button>
                            </div>

                            <div class="attach-status hidden mt-2 inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 font-medium">
                                <i class="fa-solid fa-check-circle text-emerald-600"></i>
                                <span class="attach-file-info truncate max-w-[260px]"></span>
                                <button type="button" onclick="previewPickedAttachment(this)" title="Lihat hasil foto/dokumen"
                                        class="px-1.5 py-0.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-semibold transition">
                                    <i class="fa-solid fa-eye mr-0.5"></i>Lihat
                                </button>
                                <button type="button" onclick="clearAttachment(this)" title="Hapus lampiran"
                                        class="text-slate-400 hover:text-rose-600 ml-1">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                        </div>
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

    {{-- Modal Kamera Langsung --}}
    <div id="receiptCameraModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/80 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 w-full max-w-lg overflow-hidden shadow-2xl">
            <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-2 text-xs font-bold">
                    <i class="fa-solid fa-camera text-teal-400"></i>
                    <span>Ambil Foto Nota / Bukti</span>
                </div>
                <button type="button" onclick="closeReceiptCamera()" class="text-slate-300 hover:text-white text-sm px-2">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-4 space-y-3">
                <div class="relative bg-black rounded-xl overflow-hidden aspect-[4/3] flex items-center justify-center">
                    <video id="receiptCameraVideo" autoplay playsinline muted class="w-full h-full object-cover"></video>
                    <div id="receiptCameraError" class="hidden p-4 text-center text-xs text-rose-200 leading-relaxed">
                        Kamera live tidak dapat diakses di browser ini.<br>Silakan gunakan tombol <b>Kamera HP</b> di bawah.
                    </div>
                </div>

                <canvas id="receiptCameraCanvas" class="hidden"></canvas>
                <input type="file" id="nativeCameraFallbackInput" accept="image/*" capture="environment" class="hidden">

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="switchReceiptCamera()"
                                class="px-3 py-2 rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition">
                            <i class="fa-solid fa-camera-rotate mr-1"></i> Putar Kamera
                        </button>
                        <button type="button" onclick="document.getElementById('nativeCameraFallbackInput').click()"
                                class="px-3 py-2 rounded-lg border border-teal-300 bg-teal-50 hover:bg-teal-100 text-teal-800 text-xs font-semibold transition">
                            <i class="fa-solid fa-mobile-screen mr-1"></i> Kamera HP
                        </button>
                    </div>

                    <button type="button" id="btnCaptureReceipt" onclick="captureReceiptPhoto()"
                            class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold transition disabled:opacity-40 disabled:cursor-not-allowed">
                        <i class="fa-solid fa-circle-dot mr-1"></i> Jepret &amp; Lampirkan
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Preview Lampiran (Gambar & PDF) --}}
    <div id="filePreviewModal" onclick="if (event.target === this) closeFilePreviewModal()"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/80 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 w-full max-w-3xl overflow-hidden shadow-2xl flex flex-col max-h-[90vh]">
            <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2 text-xs font-bold min-w-0">
                    <i class="fa-solid fa-file-image text-teal-400 shrink-0"></i>
                    <span id="previewModalTitle" class="truncate">Preview Lampiran</span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a id="previewModalExternalLink" href="#" target="_blank"
                    class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white text-[11px] font-semibold transition">
                        <i class="fa-solid fa-up-right-from-square mr-1"></i> Tab Baru
                    </a>
                    <button type="button" onclick="closeFilePreviewModal()" class="text-slate-300 hover:text-white text-sm px-2">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <div class="p-4 bg-slate-100 flex-1 overflow-auto flex items-center justify-center min-h-[300px]">
                <img id="previewModalImage" src="" alt="Preview Nota"
                    class="hidden max-h-[75vh] w-auto rounded-lg shadow border border-slate-200 object-contain bg-white">
                <iframe id="previewModalPdf" src="about:blank"
                        class="hidden w-full h-[75vh] rounded-lg border border-slate-200 bg-white"></iframe>
            </div>
        </div>
    </div>

    <script>
        const existingItemOptionsHtml = `
            <option value="merged_box">1 Nota Gabungan (upload di bawah)</option>
            @foreach($lpj->items as $other)
                <option value="item_{{ $other->id }}">Ikut nota item: {{ addslashes($other->name) }}</option>
            @endforeach
        `;

        let newRowCounter = 0;
        let activeAttachmentPicker = null;
        let activeCameraStream = null;
        let currentFacingMode = 'environment';

        function openFilePreviewModal(url, title = 'Preview Lampiran', mimeType = '') {
            if (!url) return;

            const modal = document.getElementById('filePreviewModal');
            const titleEl = document.getElementById('previewModalTitle');
            const extLink = document.getElementById('previewModalExternalLink');
            const imgEl = document.getElementById('previewModalImage');
            const pdfEl = document.getElementById('previewModalPdf');

            titleEl.textContent = title;
            extLink.href = url;

            const isPdf = mimeType === 'application/pdf' || url.toLowerCase().split('?')[0].endsWith('.pdf');

            if (isPdf) {
                imgEl.classList.add('hidden');
                imgEl.src = '';
                pdfEl.src = url;
                pdfEl.classList.remove('hidden');
            } else {
                pdfEl.classList.add('hidden');
                pdfEl.src = 'about:blank';
                imgEl.src = url;
                imgEl.classList.remove('hidden');
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeFilePreviewModal() {
            const modal = document.getElementById('filePreviewModal');
            const imgEl = document.getElementById('previewModalImage');
            const pdfEl = document.getElementById('previewModalPdf');

            modal.classList.add('hidden');
            modal.classList.remove('flex');
            imgEl.src = '';
            pdfEl.src = 'about:blank';
        }

        function previewPickedAttachment(btnEl) {
            const picker = btnEl.closest('.attachment-picker');
            if (!picker || !picker.dataset.previewUrl) return;

            openFilePreviewModal(
                picker.dataset.previewUrl,
                picker.dataset.previewName || 'Preview Lampiran',
                picker.dataset.previewType || ''
            );
        }

        // =====================================================================
        // 1. Dropdown Lampirkan Nota (Pilih Dokumen / Kamera) + Kompresi
        // =====================================================================
        function closeAllAttachMenus() {
            document.querySelectorAll('.attach-menu').forEach(m => m.classList.add('hidden'));
        }

        function toggleAttachMenu(btnEl) {
            const picker = btnEl.closest('.attachment-picker');
            const menu = picker.querySelector('.attach-menu');
            const willOpen = menu.classList.contains('hidden');

            closeAllAttachMenus();

            if (willOpen) {
                const rect = btnEl.getBoundingClientRect();
                menu.classList.remove('hidden');

                const menuWidth = 192; // w-48
                const menuHeight = menu.offsetHeight || 84;
                let left = rect.left;
                let top = rect.bottom + 6;

                if (left + menuWidth > window.innerWidth - 12) {
                    left = Math.max(12, window.innerWidth - menuWidth - 12);
                }
                if (top + menuHeight > window.innerHeight - 12) {
                    top = Math.max(12, rect.top - menuHeight - 6);
                }

                menu.style.left = `${left}px`;
                menu.style.top = `${top}px`;
            }
        }

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.attachment-picker')) {
                closeAllAttachMenus();
            }
        });

        window.addEventListener('scroll', closeAllAttachMenus, true);
        window.addEventListener('resize', closeAllAttachMenus);

        function triggerDocumentPicker(menuBtnEl) {
            const picker = menuBtnEl.closest('.attachment-picker');
            closeAllAttachMenus();
            const fileInput = picker.querySelector('.real-file-input');
            if (fileInput) fileInput.click();
        }

        async function triggerCameraPicker(menuBtnEl) {
            activeAttachmentPicker = menuBtnEl.closest('.attachment-picker');
            closeAllAttachMenus();

            const modal = document.getElementById('receiptCameraModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');

            await startCameraStream();
        }

        function resetAttachmentPicker(picker) {
            if (!picker) return;
            const fileInput = picker.querySelector('.real-file-input');
            const statusWrap = picker.querySelector('.attach-status');
            const btnLabel = picker.querySelector('.attach-btn-label');
            const defaultLabel = picker.dataset.defaultLabel || 'Lampirkan Nota';

            if (fileInput) {
                fileInput.value = '';
                delete fileInput.dataset.isCompressed;
            }
            if (statusWrap) statusWrap.classList.add('hidden');
            if (btnLabel) btnLabel.textContent = defaultLabel;

            if (picker.dataset.previewUrl) {
                URL.revokeObjectURL(picker.dataset.previewUrl);
                delete picker.dataset.previewUrl;
                delete picker.dataset.previewName;
                delete picker.dataset.previewType;
            }
        }

        function clearAttachment(clearBtnEl) {
            const picker = clearBtnEl.closest('.attachment-picker');
            resetAttachmentPicker(picker);
        }

        function updateAttachmentUI(picker, file, isCompressedImage) {
            if (picker.dataset.previewUrl) {
                URL.revokeObjectURL(picker.dataset.previewUrl);
            }
            picker.dataset.previewUrl = URL.createObjectURL(file);
            picker.dataset.previewName = file.name;
            picker.dataset.previewType = file.type || '';

            const statusWrap = picker.querySelector('.attach-status');
            const infoEl = picker.querySelector('.attach-file-info');
            const btnLabel = picker.querySelector('.attach-btn-label');

            const sizeKb = Math.max(1, Math.round(file.size / 1024));
            const tag = isCompressedImage ? `${sizeKb} KB` : `PDF • ${sizeKb} KB`;

            if (infoEl) infoEl.textContent = `${file.name} (${tag})`;
            if (statusWrap) statusWrap.classList.remove('hidden');
            if (btnLabel) btnLabel.textContent = 'Ganti File';
        }

        async function startCameraStream() {
            stopCameraStream();

            const video = document.getElementById('receiptCameraVideo');
            const errorBox = document.getElementById('receiptCameraError');
            const btnCapture = document.getElementById('btnCaptureReceipt');

            video.classList.remove('hidden');
            errorBox.classList.add('hidden');
            btnCapture.disabled = false;

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                video.classList.add('hidden');
                errorBox.classList.remove('hidden');
                btnCapture.disabled = true;
                return;
            }

            try {
                activeCameraStream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: { ideal: currentFacingMode },
                        width: { ideal: 1920 },
                        height: { ideal: 1080 }
                    },
                    audio: false
                });
                video.srcObject = activeCameraStream;
            } catch (err) {
                video.classList.add('hidden');
                errorBox.classList.remove('hidden');
                btnCapture.disabled = true;
            }
        }

        function stopCameraStream() {
            if (activeCameraStream) {
                activeCameraStream.getTracks().forEach(track => track.stop());
                activeCameraStream = null;
            }
        }

        function closeReceiptCamera() {
            stopCameraStream();
            const modal = document.getElementById('receiptCameraModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        async function switchReceiptCamera() {
            currentFacingMode = currentFacingMode === 'environment' ? 'user' : 'environment';
            await startCameraStream();
        }

        function compressCanvasOrImage(sourceEl, origWidth, origHeight, maxWidth = 1400, quality = 0.78) {
            return new Promise((resolve) => {
                let targetWidth = origWidth;
                let targetHeight = origHeight;

                if (origWidth > maxWidth) {
                    targetWidth = maxWidth;
                    targetHeight = Math.round((origHeight / origWidth) * maxWidth);
                }

                const canvas = document.getElementById('receiptCameraCanvas');
                canvas.width = targetWidth;
                canvas.height = targetHeight;

                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, targetWidth, targetHeight);
                ctx.drawImage(sourceEl, 0, 0, targetWidth, targetHeight);

                canvas.toBlob((blob) => {
                    if (!blob) {
                        resolve(null);
                        return;
                    }
                    const fileName = `nota_${Date.now()}.jpg`;
                    resolve(new File([blob], fileName, {
                        type: 'image/jpeg',
                        lastModified: Date.now()
                    }));
                }, 'image/jpeg', quality);
            });
        }

        function compressImageFileObject(file) {
            return new Promise((resolve) => {
                const img = new Image();
                const url = URL.createObjectURL(file);
                img.onload = async () => {
                    const compressed = await compressCanvasOrImage(img, img.width, img.height);
                    URL.revokeObjectURL(url);
                    resolve(compressed || file);
                };
                img.onerror = () => {
                    URL.revokeObjectURL(url);
                    resolve(file);
                };
                img.src = url;
            });
        }

        function assignFileToPicker(picker, file, isCompressedImage) {
            const fileInput = picker.querySelector('.real-file-input');
            const dt = new DataTransfer();
            dt.items.add(file);

            fileInput.dataset.isCompressed = '1';
            fileInput.files = dt.files;
            updateAttachmentUI(picker, file, isCompressedImage);
        }

        async function captureReceiptPhoto() {
            const video = document.getElementById('receiptCameraVideo');
            if (!video.videoWidth || !activeAttachmentPicker) return;

            const compressed = await compressCanvasOrImage(video, video.videoWidth, video.videoHeight);
            if (compressed) {
                assignFileToPicker(activeAttachmentPicker, compressed, true);
            }
            closeReceiptCamera();
        }

        document.getElementById('nativeCameraFallbackInput').addEventListener('change', async function (e) {
            const file = e.target.files?.[0];
            if (!file || !activeAttachmentPicker) return;

            const compressed = await compressImageFileObject(file);
            assignFileToPicker(activeAttachmentPicker, compressed, true);
            e.target.value = '';
            closeReceiptCamera();
        });

        document.addEventListener('change', async function (e) {
            const input = e.target;
            if (!input.classList.contains('real-file-input')) return;
            if (input.dataset.isCompressed === '1') {
                delete input.dataset.isCompressed;
                return;
            }

            const picker = input.closest('.attachment-picker');
            const file = input.files?.[0];
            if (!file || !picker) return;

            if (file.type.startsWith('image/')) {
                const compressed = await compressImageFileObject(file);
                assignFileToPicker(picker, compressed, true);
            } else {
                updateAttachmentUI(picker, file, false);
            }
        });

        // =====================================================================
        // 2. Logika Gabungkan Nota, Baris Tambahan & Kalkulasi LPJ
        // =====================================================================
        function handleMergeToggle(checkbox) {
            const row = checkbox.closest('.lpj-item-row');
            const uploadWrap = row.querySelector('.individual-upload-wrap');
            const fileInput = row.querySelector('.individual-file-input');
            const picker = row.querySelector('.attachment-picker');
            const targetWrap = row.querySelector('.merge-target-wrap');

            if (checkbox.checked) {
                resetAttachmentPicker(picker);
                if (fileInput) fileInput.disabled = true;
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
                        <div class="attachment-picker relative" data-default-label="Lampirkan Nota">
                            <input type="file"
                                   name="new_items[${idx}][receipt_file]"
                                   accept="image/*,.jpg,.jpeg,.png,.webp,.pdf"
                                   class="individual-file-input real-file-input sr-only">

                            <button type="button"
                                    onclick="toggleAttachMenu(this)"
                                    class="attach-trigger-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold transition shadow-2xs">
                                <i class="fa-solid fa-paperclip text-teal-600"></i>
                                <span class="attach-btn-label">Lampirkan Nota</span>
                                <i class="fa-solid fa-chevron-down text-[9px] text-slate-400 ml-0.5"></i>
                            </button>

                            <div class="attach-menu hidden fixed w-48 rounded-xl bg-white border border-slate-200 shadow-xl py-1.5 z-50">
                                <button type="button"
                                        onclick="triggerDocumentPicker(this)"
                                        class="w-full px-3.5 py-2 text-left text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2.5 transition">
                                    <i class="fa-solid fa-folder-open text-amber-500 w-4 text-center"></i>
                                    <span>Pilih dari Dokumen</span>
                                </button>
                                <button type="button"
                                        onclick="triggerCameraPicker(this)"
                                        class="w-full px-3.5 py-2 text-left text-xs text-slate-700 hover:bg-teal-50 hover:text-teal-800 flex items-center gap-2.5 transition">
                                    <i class="fa-solid fa-camera text-teal-600 w-4 text-center"></i>
                                    <span>Ambil Foto (Kamera)</span>
                                </button>
                            </div>

                            <div class="attach-status hidden mt-1.5 flex items-center justify-between gap-1.5 px-2.5 py-1 rounded-md bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-800 font-medium">
                                <span class="inline-flex items-center gap-1 min-w-0">
                                    <i class="fa-solid fa-check-circle text-emerald-600 shrink-0"></i>
                                    <span class="attach-file-info truncate"></span>
                                </span>
                                <button type="button" onclick="previewPickedAttachment(this)" title="Lihat hasil foto/dokumen"
                                        class="px-1.5 py-0.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-semibold transition">
                                    <i class="fa-solid fa-eye mr-0.5"></i>Lihat
                                </button>
                                <button type="button" onclick="clearAttachment(this)" title="Hapus lampiran"
                                        class="text-slate-400 hover:text-rose-600 shrink-0 px-1">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                        </div>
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