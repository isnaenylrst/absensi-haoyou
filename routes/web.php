<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\PayslipController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\Karyawan\PresensiController;
use App\Http\Controllers\Karyawan\ClientVisitController;
use App\Http\Controllers\Owner\EmployeeController;
use App\Http\Controllers\Owner\JadwalKerjaController;
use App\Http\Controllers\Owner\KunjunganController;
use App\Http\Controllers\Owner\SettingController;
use Illuminate\Support\Facades\Route;

// ======================================================
// AUTH
// ======================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->name('login.store');
});

// ======================================================
// AUTHENTICATED
// ======================================================
Route::middleware('auth')->group(function () {

    // Dashboard
    Route::get('/beranda', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Logout
    Route::post('/logout', [LoginController::class, 'destroy'])
        ->name('logout');

    // ==================================================
    // PROFIL & PASSWORD (semua role)
    // ==================================================
    Route::get('/profil', [ProfileController::class, 'edit'])
        ->name('profil.edit');

    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])
        ->name('profil.password');

    Route::post('/profil/foto', [ProfileController::class, 'updatePhoto'])
        ->name('profil.foto');
    Route::delete('/profil/foto', [ProfileController::class, 'removePhoto'])
        ->name('profil.foto.destroy');

    // ==================================================
    // PRESENSI KARYAWAN (khusus karyawan tetap)
    // ==================================================
    Route::middleware('can:access-presensi')->group(function () {
        Route::get('/presensi', PresensiController::class)
            ->name('presensi');

        Route::post('/presensi/check-in', [PresensiController::class, 'checkIn'])
            ->name('presensi.check-in');

        Route::post('/presensi/check-out', [PresensiController::class, 'checkOut'])
            ->name('presensi.check-out');
    });

    // ==================================================
    // KUNJUNGAN KLIEN - KARYAWAN
    // ==================================================
    Route::get('/kunjungan-klien-saya', [ClientVisitController::class, 'index'])
        ->name('kunjungan-klien-saya');

    Route::post('/kunjungan-klien-saya', [ClientVisitController::class, 'store'])
        ->name('kunjungan-klien-saya.store');

    // ==================================================
    // IZIN & CUTI (semua role - karyawan ajukan, owner approve)
    // ==================================================
    Route::get('/izin', [LeaveRequestController::class, 'index'])
        ->name('leave-requests.index');

    Route::post('/izin', [LeaveRequestController::class, 'store'])
        ->name('leave-requests.store');

    Route::patch('/izin/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])
        ->name('leave-requests.approve');

    Route::patch('/izin/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])
        ->name('leave-requests.reject');

    // ==================================================
    // GAJI SAYA - khusus karyawan (read-only)
    // ==================================================
    Route::get('/gaji-saya', [PayslipController::class, 'index'])
        ->name('payslips.index');

    Route::get('/gaji-saya/unduh-pdf', [PayslipController::class, 'downloadPdf'])
        ->name('payslips.download-pdf');

    // ==================================================
    // KARYAWAN — OWNER & ADMIN
    // ==================================================
    Route::middleware('role:owner,admin')->group(function () {

        Route::get('karyawan-export', [EmployeeController::class, 'exportCsv'])
            ->name('karyawan.export');

        Route::get('karyawan-import', [EmployeeController::class, 'importForm'])
            ->name('karyawan.import.form');

        Route::post('karyawan-import', [EmployeeController::class, 'importStore'])
            ->name('karyawan.import.store');

        Route::get('karyawan-import/template', [EmployeeController::class, 'downloadTemplate'])
            ->name('karyawan.import.template');

        Route::resource('karyawan', EmployeeController::class);

        Route::post('karyawan/{karyawan}/reset-password', [EmployeeController::class, 'resetPassword'])
            ->name('karyawan.reset-password');

        Route::post('karyawan/{karyawan}/toggle-status', [EmployeeController::class, 'toggleStatus'])
            ->name('karyawan.toggle-status');
    });

    // ==================================================
    // OWNER ONLY
    // ==================================================
    Route::middleware('role:owner')->group(function () {

        // ----------------------------------------------
        // Profil Owner
        // ----------------------------------------------
        Route::put('/profil', [ProfileController::class, 'update'])
            ->name('profil.update');

        // ----------------------------------------------
        // Jadwal Kerja
        // ----------------------------------------------
        Route::get('/jadwal-kerja', JadwalKerjaController::class)
            ->name('jadwal-kerja');

        Route::post('/jadwal-kerja/shift', [JadwalKerjaController::class, 'storeShift'])
            ->name('owner.shift.store');

        Route::put('/owner/shift/{shift}', [JadwalKerjaController::class, 'updateShift'])
            ->name('owner.shift.update');  
            
        Route::put('/owner/attendance/{attendance}/status', [JadwalKerjaController::class, 'updateAttendanceStatus'])
            ->name('owner.attendance.status.update');

        Route::post('/owner/attendance/override', [JadwalKerjaController::class, 'overrideAttendanceForDate'])
            ->name('owner.attendance.status.override');
            
        Route::get('/owner/presensi/{kategori}', [JadwalKerjaController::class, 'presensiKategori'])
            ->name('owner.presensi.kategori');

        Route::get('/owner/jadwal-kerja/archive/download/{filename}', [JadwalKerjaController::class, 'downloadArchive'])
            ->name('owner.archive.download');

        Route::post('/owner/hari-libur', [JadwalKerjaController::class, 'storeHoliday'])
            ->name('owner.holiday.store');
        
        Route::delete('/owner/hari-libur/{holiday}', [JadwalKerjaController::class, 'destroyHoliday'])
            ->name('owner.holiday.destroy');

        Route::get('/owner/jadwal-kerja/riwayat/{employee}', [JadwalKerjaController::class, 'riwayatDetail'])
            ->name('owner.riwayat.detail');

        // ----------------------------------------------
        // Kunjungan Klien - Owner
        // ----------------------------------------------
        Route::get('/kunjungan-klien', [KunjunganController::class, 'index'])
            ->name('kunjungan-klien');

        Route::patch('/kunjungan-klien/{visit}/status', [KunjunganController::class, 'updateStatus'])
            ->name('kunjungan-klien.update-status');

        // ----------------------------------------------
        // Pengaturan
        // ----------------------------------------------
        Route::get('/pengaturan', [SettingController::class, 'edit'])
            ->name('pengaturan.edit');

        Route::put('/pengaturan/lokasi', [SettingController::class, 'updateLokasi'])
            ->name('pengaturan.lokasi');

        Route::put('/pengaturan/aturan', [SettingController::class, 'updateAturan'])
            ->name('pengaturan.aturan');

        Route::post('cabang', [SettingController::class, 'storeBranch'])->name('cabang.store');
        Route::put('cabang/{branch}', [SettingController::class, 'updateBranch'])->name('cabang.update');
        Route::delete('cabang/{branch}', [SettingController::class, 'destroyBranch'])->name('cabang.destroy');

        // ----------------------------------------------
        // Payroll
        // ----------------------------------------------
        Route::get('/payroll', [PayrollController::class, 'index'])
            ->name('payroll.index');
    
        Route::get('/payroll/history', [PayrollController::class, 'history'])
            ->name('payroll.history');

        Route::get('/payroll/history/pdf', [PayrollController::class, 'historyPdf'])
            ->name('payroll.history.pdf');

         // Pengaturan gaji pokok (master, terkunci)
        Route::get('/payroll/master', [PayrollController::class, 'master'])
            ->name('payroll.master');

        Route::patch('/payroll/master/{employee}', [PayrollController::class, 'updateMaster'])
            ->name('payroll.master.update');

        Route::patch('/payroll/{employee}', [PayrollController::class, 'updateComponent'])
            ->name('payroll.update');

        Route::post('/payroll/publish', [PayrollController::class, 'publishAll'])
            ->name('payroll.publish');

        Route::post('/payroll/periode', [PayrollController::class, 'updatePeriod'])
            ->name('payroll.update-period');
        
        // ----------------------------------------------
        // Slip Gaji Karyawan (Owner)
        // ----------------------------------------------
        Route::get('/slip-karyawan', [PayslipController::class, 'ownerIndex'])
            ->name('slip-karyawan.index');

        Route::get('/slip-karyawan/{employee}/pdf', [PayslipController::class, 'ownerPdf'])
            ->name('slip-karyawan.pdf');
});
});

// ======================================================
// ROOT
// ======================================================
Route::get('/', fn () => redirect()->route('login'));

