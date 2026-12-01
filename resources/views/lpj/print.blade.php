<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak LPJ — {{ $proposal->code }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 24px; }
        h1 { font-size: 16px; margin: 0 0 4px; text-transform: uppercase; }
        .meta { margin-bottom: 16px; border-collapse: collapse; width: 100%; }
        .meta td { padding: 3px 6px; vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th, table.items td { border: 1px solid #94a3b8; padding: 6px 8px; }
        table.items th { background: #f1f5f9; text-align: left; font-size: 11px; }
        .num { text-align: right; white-space: nowrap; }
        .signs { width: 100%; margin-top: 40px; text-align: center; }
        .signs td { width: 50%; vertical-align: top; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 16px;">
        <button onclick="window.print()" style="padding: 8px 14px; cursor: pointer;">Cetak / Simpan PDF</button>
    </div>

    <h1>Laporan Pertanggungjawaban (LPJ) Penggunaan Dana</h1>
    <div style="color:#475569; margin-bottom: 14px;">Sistem Informasi Pengajuan Dana (SIPDANA)</div>

    <table class="meta">
        <tr><td width="170"><strong>Kode Pengajuan</strong></td><td>: {{ $proposal->code }}</td></tr>
        <tr><td><strong>Judul Kegiatan</strong></td><td>: {{ $proposal->title }}</td></tr>
        <tr><td><strong>Unit / Pengaju</strong></td><td>: {{ $proposal->user?->name }} ({{ $proposal->applicant_role_code }})</td></tr>
        <tr><td><strong>Status LPJ</strong></td><td>: {{ $lpj->status }}</td></tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>No</th>
                <th>Uraian Item</th>
                <th class="num">Anggaran Awal</th>
                <th class="num">Realisasi Riil</th>
                <th>Bukti Nota / Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lpj->items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>
                        {{ $item->name }}
                        @if($item->is_additional) <em>(Tambahan)</em> @endif
                        @if($item->spec)<br><small>{{ $item->spec }}</small>@endif
                    </td>
                    <td class="num">
                        @if($item->is_additional)
                            -
                        @else
                            {{ rtrim(rtrim(number_format($item->planned_qty, 2, '.', ''), '0'), '.') }} {{ $item->unit }} &times; {{ number_format($item->planned_unit_price, 0, ',', '.') }}<br>
                            <strong>Rp {{ number_format($item->plannedTotal(), 0, ',', '.') }}</strong>
                        @endif
                    </td>
                    <td class="num">
                        {{ rtrim(rtrim(number_format($item->actual_qty, 2, '.', ''), '0'), '.') }} {{ $item->unit }} &times; {{ number_format($item->actual_unit_price, 0, ',', '.') }}<br>
                        <strong>Rp {{ number_format($item->actualTotal(), 0, ',', '.') }}</strong>
                    </td>
                    <td>
                        {{ $item->receipt ? $item->receipt->title : 'Tanpa nota' }}
                        @if($item->note)<br><small>{{ $item->note }}</small>@endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3" class="num">Total Dana Dicairkan</th>
                <th class="num" colspan="2">Rp {{ number_format($lpj->disbursed_amount, 0, ',', '.') }}</th>
            </tr>
            <tr>
                <th colspan="3" class="num">Total Pengeluaran Riil</th>
                <th class="num" colspan="2">Rp {{ number_format($lpj->total_actual, 0, ',', '.') }}</th>
            </tr>
            <tr>
                <th colspan="3" class="num">{{ (float) $lpj->remaining_amount < 0 ? 'Selisih Lebih (Dana Talangan)' : 'Sisa Dana' }}</th>
                <th class="num" colspan="2">Rp {{ number_format(abs((float) $lpj->remaining_amount), 0, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>

    @if($lpj->summary_note)
        <p style="margin-top: 12px;"><strong>Catatan Pelaksanaan:</strong> {{ $lpj->summary_note }}</p>
    @endif

    <table class="signs">
        <tr>
            <td>
                Pengaju / Pelaksana,<br><br><br><br>
                <strong>{{ $proposal->user?->name }}</strong>
            </td>
            <td>
                Pemeriksa / Keuangan,<br><br><br><br>
                <strong>{{ $lpj->reviewer?->name ?? '________________________' }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>