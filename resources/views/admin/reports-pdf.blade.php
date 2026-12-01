<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Riwayat Peminjaman Auditorium</title>

    <style>
        @page {
            size: A4 landscape;
            margin: 24px 26px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
            color: #183829;
            line-height: 1.4;
        }

        h1 {
            font-size: 16px;
            margin: 0 0 5px;
            color: #163626;
        }

        .meta {
            color: #566b5e;
            margin-bottom: 12px;
            font-size: 8.5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #e8f2eb;
            color: #1c5035;
            font-weight: bold;
            text-align: left;
        }

        th,
        td {
            border: 1px solid #cddbd1;
            padding: 4px 5px;
            vertical-align: top;
            word-wrap: break-word;
        }

        .num {
            text-align: center;
            width: 32px;
        }

        .status-col {
            text-align: center;
            white-space: nowrap;
            font-weight: bold;
        }

        tr:nth-child(even) td {
            background: #f8fbf8;
        }

        .empty-cell {
            text-align: center;
            padding: 14px;
            color: #566b5e;
        }
    </style>
</head>

<body>
    @php
        $filterStart = $startDate ?? request('start_date');
        $filterEnd = $endDate ?? request('end_date');
        $filterStatus = request('status');
        $filterQuery = request('q');
        $printedAt = $generatedAt ?? now()->timezone('Asia/Jakarta');
        $periodeDisplay = $periodeLabel ?? (($filterStart || $filterEnd)
            ? (($filterStart ? \Carbon\Carbon::parse($filterStart)->format('d/m/Y') : 'Awal')
                . ' – '
                . ($filterEnd ? \Carbon\Carbon::parse($filterEnd)->format('d/m/Y') : 'Akhir'))
            : 'Semua Tanggal');
    @endphp

    <h1>Laporan Riwayat Peminjaman Auditorium</h1>

    <div class="meta">
        <strong>Periode:</strong> {{ $periodeDisplay }}
        @if($filterStatus && $filterStatus !== 'Pending')
            | <strong>Status:</strong> {{ $filterStatus }}
        @endif
        @if($filterQuery)
            | <strong>Pencarian:</strong> "{{ $filterQuery }}"
        @endif
        <br>
        <strong>Dicetak:</strong> {{ \Carbon\Carbon::parse($printedAt)->format('d/m/Y H:i') }} WIB
        | <strong>Total data:</strong> {{ $bookings->count() }}
    </div>

    <table>
        <thead>
            <tr>
                <th class="num">No</th>
                <th>Kode Pengajuan</th>
                <th>Peminjam</th>
                <th>Organisasi / Instansi</th>
                <th>Auditorium</th>
                <th>Nama Kegiatan</th>
                <th>Tanggal Kegiatan</th>
                <th>Sesi</th>
                <th class="status-col">Status</th>
            </tr>
        </thead>

        <tbody>
            @forelse($bookings as $index => $booking)
                <tr>
                    <td class="num">{{ $index + 1 }}</td>
                    <td>{{ 'SPD-' . str_pad((string) $booking->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td><strong>{{ $booking->user->name ?? '-' }}</strong><br><span style="font-size:7px;color:#52675b;">{{ $booking->applicant_identifier ?: ($booking->user->nim_nip ?? $booking->user->nim ?? $booking->user->nip ?? '-') }}</span></td>
                    <td>{{ $booking->organization ?? '-' }}</td>
                    <td>{{ $booking->auditorium->name ?? '-' }}</td>
                    <td>{{ $booking->event_name ?? '-' }}</td>
                    <td>{{ $booking->booking_date ? \Carbon\Carbon::parse($booking->booking_date)->format('d/m/Y') : '-' }}</td>
                    <td>{{ match (substr((string) $booking->start_time, 0, 5) . '-' . substr((string) $booking->end_time, 0, 5)) { '07:00-11:00' => 'Sesi Pagi (07-11)', '13:00-17:00' => 'Sesi Siang (13-17)', '07:00-17:00' => 'Full Day (07-17)', default => substr((string) $booking->start_time, 0, 5) . '-' . substr((string) $booking->end_time, 0, 5) } }}</td>
                    <td class="status-col">{{ $booking->status ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty-cell">
                        Tidak ada data riwayat peminjaman pada filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>