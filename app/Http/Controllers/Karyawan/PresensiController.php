<?php

namespace App\Http\Controllers\Karyawan;

use App\Exceptions\AttendanceException;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PresensiController extends Controller
{
    private const DAY_ORDER = [
        'senin' => 1, 'selasa' => 2, 'rabu' => 3, 'kamis' => 4,
        'jumat' => 5, 'sabtu' => 6, 'minggu' => 7,
    ];

    public function __construct(private readonly AttendanceService $service)
    {
    }

    public function __invoke(Request $request): View
    {
        $employee = Employee::with('branch')->findOrFail(Auth::user()->employee_id);
        $now = Carbon::now();
        $tanggal = $now->toDateString();
        $todayKey = array_flip(self::DAY_ORDER)[$now->dayOfWeekIso] ?? null;

        // Hanya shift yang berlaku untuk hari ini.
        $shifts = Shift::orderBy('start_time')
            ->get()
            ->filter(fn ($s) => in_array($todayKey, $s->applicable_days ?? [], true))
            ->values();

        $todayAttendance = Attendance::where('employee_id', $employee->id)
            ->where('tanggal', $tanggal)
            ->whereNotNull('shift_id')
            ->first();

        // Riwayat: minggu yang dilihat (default minggu ini, bisa mundur lewat ?minggu=Y-m-d)
        $thisWeek = $now->copy()->startOfWeek();
        $weekStart = $this->resolveWeekStart($request->query('minggu'), $thisWeek);
        $weekEnd = $weekStart->copy()->endOfWeek();
        $isCurrentWeek = $weekStart->isSameDay($thisWeek);
        $weeksAgo = (int) floor($thisWeek->diffInDays($weekStart, true) / 7);

        $weekDays = $this->buildWeekDays($employee, $weekStart, $weekEnd);

        // Tombol "sebelumnya" hanya aktif kalau masih ada presensi di minggu-minggu sebelumnya
        $earliest = Attendance::where('employee_id', $employee->id)
            ->whereNotNull('shift_id')
            ->min('tanggal');

        $prevWeek = ($earliest && Carbon::parse($earliest)->startOfWeek()->lt($weekStart))
            ? $weekStart->copy()->subWeek()->toDateString()
            : null;

        $nextWeek = $isCurrentWeek ? null : $weekStart->copy()->addWeek()->toDateString();

        return view('karyawan.presensi', [
            'employee' => $employee,
            'shifts' => $shifts,
            'todayAttendance' => $todayAttendance,
            'weekDays' => $weekDays,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'isCurrentWeek' => $isCurrentWeek,
            'weeksAgo' => $weeksAgo,
            'prevWeek' => $prevWeek,
            'nextWeek' => $nextWeek,
        ]);
    }

    /**
     * Riwayat satu minggu: record presensi + hari kerja tanpa presensi
     * (cuti kalau ada izin disetujui, selain itu alpa) + baris libur.
     * Hari ini & masa depan tanpa presensi tidak ditampilkan (belum bisa dinilai).
     */
    private function buildWeekDays(Employee $employee, Carbon $weekStart, Carbon $weekEnd): Collection
    {
        $hariIni = now()->toDateString();
        $dari = $weekStart->toDateString();
        $sampai = $weekEnd->toDateString();

        $attendances = Attendance::with('shift')
            ->where('employee_id', $employee->id)
            ->whereBetween('tanggal', [$dari, $sampai])
            ->where(fn ($q) => $q->whereNotNull('shift_id')->orWhere('manual_override', true))
            ->get()
            ->keyBy(fn ($a) => Carbon::parse($a->tanggal)->toDateString());

        $holidays = Holiday::whereBetween('tanggal', [$dari, $sampai])
            ->get()
            ->mapWithKeys(fn (Holiday $h) => [$h->tanggal->toDateString() => $h->keterangan])
            ->all();

        $leaves = LeaveRequest::where('employee_id', $employee->id)
            ->where('status', 'disetujui')
            ->whereDate('start_date', '<=', $sampai)
            ->whereDate('end_date', '>=', $dari)
            ->get();

        $rows = collect();

        for ($tgl = $weekEnd->copy()->startOfDay(); $tgl->gte($weekStart); $tgl->subDay()) {
            $key = $tgl->toDateString();
            $attendance = $attendances->get($key);
            $libur = $holidays[$key] ?? ($tgl->isSunday() ? 'Hari Minggu' : null);

            if ($attendance) {
                $rows->push((object) [
                    'tanggal' => $tgl->copy(),
                    'attendance' => $attendance,
                    'status' => $this->resolveStatus($attendance, $key < $hariIni),
                    'libur' => $libur,
                    'keterangan' => null,
                ]);
                continue;
            }

            if ($key >= $hariIni) {
                continue; // hari ini / masa depan, belum bisa dinilai
            }

            if ($libur !== null) {
                $rows->push((object) [
                    'tanggal' => $tgl->copy(),
                    'attendance' => null,
                    'status' => null,
                    'libur' => $libur,
                    'keterangan' => null,
                ]);
                continue;
            }

            $leave = $leaves->first(
                fn ($lr) => $key >= Carbon::parse($lr->start_date)->toDateString()
                    && $key <= Carbon::parse($lr->end_date)->toDateString()
            );

            $rows->push((object) [
                'tanggal' => $tgl->copy(),
                'attendance' => null,
                'status' => $leave ? 'cuti' : 'alpa',
                'libur' => null,
                'keterangan' => $leave ? ucfirst(str_replace('_', ' ', (string) $leave->leave_type)) : null,
            ]);
        }

        return $rows;
    }

    /**
     * Aturan status yang sama dengan halaman owner (JadwalKerjaController::resolveStatus).
     * Kalau aturan di sana diubah, ubah di sini juga.
     */
    private function resolveStatus(Attendance $attendance, bool $sudahLewat): string
    {
        if ($attendance->manual_override) {
            return $attendance->status ?? 'alpa';
        }

        if (! $attendance->check_in) {
            return $sudahLewat ? 'alpa' : ($attendance->status ?? 'alpa');
        }

        if (! $attendance->check_out && $sudahLewat) {
            return 'tidak_checkout';
        }

        return (int) ($attendance->late_minutes ?? 0) > 0 ? 'terlambat' : 'tepat_waktu';
    }

    /**
     * Ubah parameter ?minggu=Y-m-d menjadi hari Senin minggu tsb.
     * Input tidak valid atau di masa depan -> minggu ini.
     */
    private function resolveWeekStart(mixed $param, Carbon $thisWeek): Carbon
    {
        if (! is_string($param) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $param)) {
            return $thisWeek->copy();
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $param)->startOfWeek();
        } catch (\Throwable) {
            return $thisWeek->copy();
        }

        return $date->gt($thisWeek) ? $thisWeek->copy() : $date;
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $employee = Employee::findOrFail(Auth::user()->employee_id);

        try {
            $data = $request->validate([
                'shift_id' => ['required', 'integer', 'exists:shifts,id'],
                'photo' => ['required', 'image', 'max:5120'],
                'latitude' => ['required', 'numeric', 'between:-90,90'],
                'longitude' => ['required', 'numeric', 'between:-180,180'],
            ], [
                'shift_id.required' => 'Pilih shift terlebih dahulu.',
                'photo.required' => 'Foto dari kamera wajib diambil sebelum menyimpan presensi.',
                'latitude.required' => 'Lokasi tidak terdeteksi, aktifkan GPS/izinkan akses lokasi.',
                'longitude.required' => 'Lokasi tidak terdeteksi, aktifkan GPS/izinkan akses lokasi.',
            ]);

            $this->service->checkInTetap(
                $employee, (int) $data['shift_id'], $request->file('photo'),
                (float) $data['latitude'], (float) $data['longitude']
            );
        } catch (AttendanceException $e) {
            return back()->withErrors(['attendance' => $e->getMessage()])->withInput();
        }

        return redirect()->route('presensi')->with('success', 'Presensi masuk berhasil dicatat.');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $employee = Employee::findOrFail(Auth::user()->employee_id);

        try {
            $request->validate([
                'photo' => ['required', 'image', 'max:5120'],
            ], [
                'photo.required' => 'Foto dari kamera wajib diambil sebelum menyimpan presensi.',
            ]);

            $this->service->checkOutTetap($employee, $request->file('photo'));
        } catch (AttendanceException $e) {
            return back()->withErrors(['attendance' => $e->getMessage()]);
        }

        return redirect()->route('presensi')->with('success', 'Presensi pulang berhasil dicatat.');
    }
}