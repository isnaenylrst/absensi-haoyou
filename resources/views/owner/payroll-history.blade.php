@extends('owner.dashboard')

@section('title', 'Riwayat Payroll')

@section('content')
<div class="crumb">Home <span>›</span> <a href="{{ route('payroll.index') }}">Payroll</a> <span>›</span> <b>Riwayat</b></div>
<div class="page-title" style="margin-bottom:18px;">Riwayat Payroll</div>

@if ($errors->any())
    <div class="owner-panel-note" style="background:#FCEAE7; border-color:#F5CFC8;">
        {{ $errors->first() }}
    </div>
@endif

@if ($periods->isEmpty())
    <div class="owner-panel-note">
        Belum ada slip gaji yang diterbitkan. Terbitkan payroll dari halaman
        <a href="{{ route('payroll.index') }}">Payroll</a> terlebih dahulu.
    </div>
@else
    <div style="display:flex; align-items:center; gap:12px; margin-bottom:18px; flex-wrap:wrap;">
        <label for="periode-riwayat" style="font-size:12px; font-weight:700; color:#666;">Periode:</label>
        <select id="periode-riwayat"
                onchange="const [y,m]=this.value.split('-'); window.location='{{ route('payroll.history') }}?year='+y+'&month='+m;"
                style="padding:6px 10px; border:1px solid #ddd; border-radius:6px;">
            @foreach ($periods as $p)
                <option value="{{ $p->period_year }}-{{ $p->period_month }}"
                    {{ (int) $p->period_year === (int) $selectedYear && (int) $p->period_month === (int) $selectedMonth ? 'selected' : '' }}>
                    {{ \Carbon\Carbon::createFromDate($p->period_year, $p->period_month, 1)->translatedFormat('F Y') }}
                </option>
            @endforeach
        </select>

        <div style="margin-left:auto; display:flex; gap:8px;">
            <a href="{{ route('slip-karyawan.index', ['year' => $selectedYear, 'month' => $selectedMonth]) }}"
               class="btn btn-line btn-sm">
                Slip Gaji Karyawan
            </a>
            <a href="{{ route('payroll.history.pdf', ['year' => $selectedYear, 'month' => $selectedMonth]) }}"
               class="btn btn-gold btn-sm">
                Unduh Rekap PDF
            </a>
            <a href="{{ route('payroll.index', ['periode' => sprintf('%04d-%02d', $selectedYear, $selectedMonth)]) }}"
               class="btn btn-line btn-sm">
                Lihat / Edit di Payroll
            </a>
        </div>
    </div>

    <div class="divider-label" style="margin-top:0;">Slip Gaji — {{ $periodeLabel }}</div>
    <div class="table-wrap">
        <table class="paytable">
            <tr>
                <th>Karyawan</th>
                <th>Hari Hadir</th>
                <th>Gaji Pokok</th>
                <th>Uang Makan</th>
                <th>Uang Bensin</th>
                <th>Bonus Kerajinan</th>
                <th>Bonus Kinerja</th>
                <th>Potongan Telat</th>
                <th>THR</th>
                <th>Total Diterima</th>
                <th>Diterbitkan</th>
                <th>Slip</th>
            </tr>

            @forelse ($payslips as $slip)
                @php $periodeKey = sprintf('%04d-%02d', $slip->period_year, $slip->period_month); @endphp
                <tr class="payrow">
                    <td>
                        <div style="font-weight:700; font-size:12.5px;">{{ $slip->employee->full_name }}</div>
                        <div class="row-updated">{{ $slip->employee->employee_code }}</div>
                    </td>
                    <td>{{ $slip->hari_hadir }}</td>
                    <td class="mono">Rp {{ number_format($slip->gaji_pokok, 0, ',', '.') }}</td>
                    <td class="mono">Rp {{ number_format($slip->uang_makan, 0, ',', '.') }}</td>
                    <td class="mono">Rp {{ number_format($slip->uang_bensin, 0, ',', '.') }}</td>
                    <td class="mono">Rp {{ number_format($slip->bonus_kerajinan, 0, ',', '.') }}</td>
                    <td class="mono">Rp {{ number_format($slip->bonus_kinerja, 0, ',', '.') }}</td>
                    <td class="mono">Rp {{ number_format($slip->potongan_telat, 0, ',', '.') }}</td>
                    <td class="mono">Rp {{ number_format($slip->thr, 0, ',', '.') }}</td>
                    <td class="row-total mono">Rp {{ number_format($slip->total_diterima, 0, ',', '.') }}</td>
                    <td class="row-updated">{{ $slip->published_at?->translatedFormat('d M Y, H:i') }}</td>
                    <td style="white-space:nowrap;">
                        <a href="{{ route('slip-karyawan.pdf', ['employee' => $slip->employee_id, 'periode' => $periodeKey]) }}"
                           class="btn btn-line btn-sm">PDF</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="12" style="text-align:center; color:#9AA0A8;">Tidak ada slip untuk periode ini.</td></tr>
            @endforelse

            @if ($payslips->isNotEmpty())
                <tr>
                    <td colspan="9" style="text-align:right; font-weight:700;">Total Diterima Keseluruhan</td>
                    <td class="row-total mono" style="font-weight:800;">
                        Rp {{ number_format($payslips->sum('total_diterima'), 0, ',', '.') }}
                    </td>
                    <td colspan="2"></td>
                </tr>
            @endif
        </table>
    </div>
@endif
@endsection