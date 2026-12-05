@extends('owner.dashboard')

@section('title', 'Slip Gaji Karyawan')

@section('content')
<div class="crumb">Home <span>›</span> <b>Slip Gaji Karyawan</b></div>
<div class="page-title" style="margin-bottom:18px;">Slip Gaji Karyawan</div>

@if ($periods->isEmpty())
    <div class="owner-panel-note">
        Belum ada slip gaji yang diterbitkan. Terbitkan payroll dari halaman
        <a href="{{ route('payroll.index') }}">Payroll</a> terlebih dahulu.
    </div>
@else
    <div style="display:flex; align-items:center; gap:12px; margin-bottom:18px; flex-wrap:wrap;">
        <label for="periode-slip" style="font-size:12px; font-weight:700; color:#666;">Periode:</label>
        <select id="periode-slip"
                onchange="const [y,m]=this.value.split('-'); window.location='{{ route('slip-karyawan.index') }}?year='+y+'&month='+m;"
                style="padding:6px 10px; border:1px solid #ddd; border-radius:6px;">
            @foreach ($periods as $p)
                <option value="{{ $p->period_year }}-{{ $p->period_month }}"
                    {{ (int) $p->period_year === (int) $selectedYear && (int) $p->period_month === (int) $selectedMonth ? 'selected' : '' }}>
                    {{ \Carbon\Carbon::createFromDate($p->period_year, $p->period_month, 1)->translatedFormat('F Y') }}
                </option>
            @endforeach
        </select>

        <div style="margin-left:auto;">
            <a href="{{ route('payroll.history', ['year' => $selectedYear, 'month' => $selectedMonth]) }}"
               class="btn btn-line btn-sm">Rekap Payroll</a>
        </div>
    </div>

    <div class="divider-label" style="margin-top:0;">Slip Gaji — {{ $periodeLabel }}</div>

    <div class="table-wrap">
        <table class="paytable">
            <tr>
                <th>Karyawan</th>
                <th>Status</th>
                <th>Total Diterima</th>
                <th>Diterbitkan</th>
                <th>Slip Gaji (PDF)</th>
            </tr>

            @forelse ($payslips as $slip)
                @php $periodeKey = sprintf('%04d-%02d', $slip->period_year, $slip->period_month); @endphp
                <tr class="payrow">
                    <td>
                        <div style="font-weight:700; font-size:12.5px;">{{ $slip->employee->full_name }}</div>
                        <div class="row-updated">
                            {{ $slip->employee->employee_code }}
                            @if ($slip->employee->position) · {{ $slip->employee->position }} @endif
                        </div>
                    </td>
                    <td>
                        {{ $slip->employee->employee_type === 'tetap' ? 'Karyawan Tetap' : 'Part Time' }}
                    </td>
                    <td class="row-total mono">Rp {{ number_format($slip->total_diterima, 0, ',', '.') }}</td>
                    <td class="row-updated">{{ $slip->published_at?->translatedFormat('d M Y, H:i') }}</td>
                    <td style="white-space:nowrap;">
                        <a href="{{ route('slip-karyawan.pdf', ['employee' => $slip->employee_id, 'periode' => $periodeKey, 'lihat' => 1]) }}"
                           target="_blank" class="btn btn-line btn-sm">Lihat</a>
                        <a href="{{ route('slip-karyawan.pdf', ['employee' => $slip->employee_id, 'periode' => $periodeKey]) }}"
                           class="btn btn-gold btn-sm">Unduh PDF</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align:center; color:#9AA0A8; padding:25px;">
                        Tidak ada slip untuk periode ini.
                    </td>
                </tr>
            @endforelse
        </table>
    </div>
@endif
@endsection