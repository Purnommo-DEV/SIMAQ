<?php

use App\Http\Controllers\Activity\AbsensiController;
use App\Http\Controllers\Activity\JadwalHalaqohController;
use App\Http\Controllers\Activity\JurnalPembinaanController;
use App\Http\Controllers\Activity\LearningHistoryController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\PublicRegistrationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Master\GuruController;
use App\Http\Controllers\Master\HalaqohController;
use App\Http\Controllers\Master\IslamicQuoteController;
use App\Http\Controllers\Master\KeanggotaanHalaqohController;
use App\Http\Controllers\MemberPortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\Report\LaporanController;
use App\Http\Controllers\Setting\FaqController;
use Illuminate\Support\Facades\Route;

Route::controller(PublicPortalController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('jadwal', 'schedules')->name('public.schedules');
    Route::get('pendaftaran', 'registration')->name('public.registration');
    Route::get('pendaftaran/username-available', 'usernameAvailability')->middleware('throttle:30,1')->name('public.registration.username');
    Route::post('pendaftaran', 'storeRegistration')->middleware('throttle:5,1')->name('public.registration.store');
    Route::get('faq', 'faq')->name('public.faq');
});

Route::middleware('auth')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');
    Route::post('dashboard/meetings/{schedule}/start', [DashboardController::class, 'startMeeting'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard.meetings.start');
    Route::get('profile', [ProfileController::class, 'show'])->middleware('permission:profile.view')->name('profile.show');
    Route::put('profile', [ProfileController::class, 'update'])->middleware('permission:profile.update')->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->middleware('permission:profile.update')->name('profile.password');

    Route::prefix('akun-saya')->name('member.')->controller(MemberPortalController::class)->group(function () {
        Route::get('halaqoh', 'halaqoh')->name('halaqoh');
        Route::get('jadwal', 'schedules')->name('schedules');
        Route::get('riwayat-belajar', 'history')->name('history');
    });

    Route::prefix('master')->group(function () {
        Route::get('guru/datatable', [GuruController::class, 'datatable'])->middleware('permission:guru.view')->name('guru.datatable');
        Route::get('guru', [GuruController::class, 'index'])->middleware('permission:guru.view')->name('guru.index');
        Route::post('guru', [GuruController::class, 'store'])->middleware('permission:guru.create')->name('guru.store');
        Route::get('guru/{teacher}', [GuruController::class, 'show'])->middleware('permission:guru.view')->name('guru.show');
        Route::put('guru/{teacher}', [GuruController::class, 'update'])->middleware('permission:guru.update')->name('guru.update');
        Route::delete('guru/{teacher}', [GuruController::class, 'destroy'])->middleware('permission:guru.delete')->name('guru.destroy');

        Route::get('halaqoh/datatable', [HalaqohController::class, 'datatable'])->middleware('permission:halaqoh.view')->name('halaqoh.datatable');
        Route::get('halaqoh', [HalaqohController::class, 'index'])->middleware('permission:halaqoh.view')->name('halaqoh.index');
        Route::post('halaqoh', [HalaqohController::class, 'store'])->middleware('permission:halaqoh.create')->name('halaqoh.store');
        Route::get('halaqoh/{group}', [HalaqohController::class, 'show'])->middleware('permission:halaqoh.view')->name('halaqoh.show');
        Route::put('halaqoh/{group}', [HalaqohController::class, 'update'])->middleware('permission:halaqoh.update')->name('halaqoh.update');
        Route::delete('halaqoh/{group}', [HalaqohController::class, 'destroy'])->middleware('permission:halaqoh.delete')->name('halaqoh.destroy');

        Route::get('keanggotaan-halaqoh/datatable', [KeanggotaanHalaqohController::class, 'datatable'])->middleware('permission:keanggotaan.view')->name('keanggotaan-halaqoh.datatable');
        Route::get('keanggotaan-halaqoh', [KeanggotaanHalaqohController::class, 'index'])->middleware('permission:keanggotaan.view')->name('keanggotaan-halaqoh.index');
        Route::get('keanggotaan-halaqoh/groups/{group}/members', [KeanggotaanHalaqohController::class, 'managerData'])->middleware('permission:keanggotaan.view')->name('keanggotaan-halaqoh.members');
        Route::post('keanggotaan-halaqoh/groups/{group}/synchronize', [KeanggotaanHalaqohController::class, 'synchronize'])->middleware('permission:keanggotaan.view')->name('keanggotaan-halaqoh.synchronize');
        Route::post('keanggotaan-halaqoh', [KeanggotaanHalaqohController::class, 'store'])->middleware('permission:keanggotaan.create')->name('keanggotaan-halaqoh.store');
        Route::get('keanggotaan-halaqoh/{groupMember}', [KeanggotaanHalaqohController::class, 'show'])->middleware('permission:keanggotaan.view')->name('keanggotaan-halaqoh.show');
        Route::put('keanggotaan-halaqoh/{groupMember}', [KeanggotaanHalaqohController::class, 'update'])->middleware('permission:keanggotaan.update')->name('keanggotaan-halaqoh.update');
        Route::delete('keanggotaan-halaqoh/{groupMember}', [KeanggotaanHalaqohController::class, 'destroy'])->middleware('permission:keanggotaan.delete')->name('keanggotaan-halaqoh.destroy');

        Route::get('kutipan-islami/datatable', [IslamicQuoteController::class, 'datatable'])->middleware('permission:quote.view')->name('islamic-quotes.datatable');
        Route::get('kutipan-islami', [IslamicQuoteController::class, 'index'])->middleware('permission:quote.view')->name('islamic-quotes.index');
        Route::post('kutipan-islami', [IslamicQuoteController::class, 'store'])->middleware('permission:quote.create')->name('islamic-quotes.store');
        Route::put('kutipan-islami/display-mode', [IslamicQuoteController::class, 'updateDisplayMode'])->middleware('permission:quote.update')->name('islamic-quotes.display-mode');
        Route::get('kutipan-islami/{islamicQuote}', [IslamicQuoteController::class, 'show'])->middleware('permission:quote.view')->name('islamic-quotes.show');
        Route::put('kutipan-islami/{islamicQuote}', [IslamicQuoteController::class, 'update'])->middleware('permission:quote.update')->name('islamic-quotes.update');
        Route::delete('kutipan-islami/{islamicQuote}', [IslamicQuoteController::class, 'destroy'])->middleware('permission:quote.delete')->name('islamic-quotes.destroy');
        Route::put('kutipan-islami/{islamicQuote}/toggle-status', [IslamicQuoteController::class, 'toggleStatus'])->middleware('permission:quote.update')->name('islamic-quotes.toggle-status');
    });

    Route::prefix('activity')->group(function () {
        Route::get('jadwal-halaqoh/datatable', [JadwalHalaqohController::class, 'datatable'])->middleware('permission:jadwal.view')->name('jadwal-halaqoh.datatable');
        Route::get('jadwal-halaqoh', [JadwalHalaqohController::class, 'index'])->middleware('permission:jadwal.view')->name('jadwal-halaqoh.index');
        Route::post('jadwal-halaqoh', [JadwalHalaqohController::class, 'store'])->middleware('permission:jadwal.create')->name('jadwal-halaqoh.store');
        Route::get('jadwal-halaqoh/{schedule}', [JadwalHalaqohController::class, 'show'])->middleware('permission:jadwal.view')->name('jadwal-halaqoh.show');
        Route::put('jadwal-halaqoh/{schedule}', [JadwalHalaqohController::class, 'update'])->middleware('permission:jadwal.update')->name('jadwal-halaqoh.update');
        Route::delete('jadwal-halaqoh/{schedule}', [JadwalHalaqohController::class, 'destroy'])->middleware('permission:jadwal.delete')->name('jadwal-halaqoh.destroy');

        Route::get('absensi/datatable', [AbsensiController::class, 'datatable'])->middleware('permission:absensi.view')->name('absensi.datatable');
        Route::get('absensi/groups/{group}/members', [AbsensiController::class, 'members'])->middleware('permission:absensi.view')->name('absensi.members');
        Route::get('absensi', [AbsensiController::class, 'index'])->middleware('permission:absensi.view')->name('absensi.index');
        Route::post('absensi/guided/{group}/participant', [AbsensiController::class, 'saveGuidedMeeting'])
            ->middleware('permission:absensi.create')
            ->name('absensi.guided.save');
        Route::get('absensi/guided/{group}/members', [AbsensiController::class, 'guidedMembers'])
            ->middleware('permission:absensi.create')
            ->name('absensi.guided.members');
        Route::post('absensi/guided/{group}/member', [AbsensiController::class, 'addGuidedMember'])
            ->middleware('permission:absensi.create')
            ->name('absensi.guided.member.store');
        Route::post('absensi', [AbsensiController::class, 'store'])->middleware('permission:absensi.create')->name('absensi.store');
        Route::get('absensi/{attendanceSession}', [AbsensiController::class, 'show'])->middleware('permission:absensi.view')->name('absensi.show');
        Route::put('absensi/{attendanceSession}', [AbsensiController::class, 'update'])->middleware('permission:absensi.update')->name('absensi.update');
        Route::delete('absensi/{attendanceSession}', [AbsensiController::class, 'destroy'])->middleware('permission:absensi.delete')->name('absensi.destroy');

        Route::get('jurnal-pembinaan/datatable', [JurnalPembinaanController::class, 'datatable'])->middleware('permission:jurnal.view')->name('jurnal-pembinaan.datatable');
        Route::get('jurnal-pembinaan/groups/{group}/members', [JurnalPembinaanController::class, 'members'])->middleware('permission:jurnal.view')->name('jurnal-pembinaan.members');
        Route::get('jurnal-pembinaan', [JurnalPembinaanController::class, 'index'])->middleware('permission:jurnal.view')->name('jurnal-pembinaan.index');
        Route::post('jurnal-pembinaan', [JurnalPembinaanController::class, 'store'])->middleware('permission:jurnal.create')->name('jurnal-pembinaan.store');
        Route::get('jurnal-pembinaan/{learningJournal}', [JurnalPembinaanController::class, 'show'])->middleware('permission:jurnal.view')->name('jurnal-pembinaan.show');
        Route::put('jurnal-pembinaan/{learningJournal}', [JurnalPembinaanController::class, 'update'])->middleware('permission:jurnal.update')->name('jurnal-pembinaan.update');
        Route::delete('jurnal-pembinaan/{learningJournal}', [JurnalPembinaanController::class, 'destroy'])->middleware('permission:jurnal.delete')->name('jurnal-pembinaan.destroy');

        Route::get('riwayat-belajar/datatable', [LearningHistoryController::class, 'datatable'])->middleware('permission:timeline.view')->name('learning-history.datatable');
        Route::get('riwayat-belajar', [LearningHistoryController::class, 'index'])->middleware('permission:timeline.view')->name('learning-history.index');
        Route::get('riwayat-belajar/{member}', [LearningHistoryController::class, 'show'])->middleware('permission:timeline.view')->name('learning-history.show');

    });

    Route::prefix('laporan')->middleware('permission:laporan.view')->group(function () {
        Route::get('/', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('monthly-summary', [LaporanController::class, 'monthly'])->name('laporan.monthly-summary');
        Route::get('absensi/datatable', [LaporanController::class, 'attendance'])->name('laporan.absensi.datatable');
        Route::get('anggota/datatable', [LaporanController::class, 'members'])->name('laporan.anggota.datatable');
        Route::get('jurnal/datatable', [LaporanController::class, 'journals'])->name('laporan.jurnal.datatable');
    });

    Route::prefix('settings')->group(function () {
        Route::get('faq/datatable', [FaqController::class, 'datatable'])->middleware('permission:faq.view')->name('faq.datatable');
        Route::get('faq', [FaqController::class, 'index'])->middleware('permission:faq.view')->name('faq.index');
        Route::post('faq', [FaqController::class, 'store'])->middleware('permission:faq.create')->name('faq.store');
        Route::get('faq/{faq}', [FaqController::class, 'show'])->middleware('permission:faq.view')->name('faq.show');
        Route::put('faq/{faq}', [FaqController::class, 'update'])->middleware('permission:faq.update')->name('faq.update');
        Route::delete('faq/{faq}', [FaqController::class, 'destroy'])->middleware('permission:faq.delete')->name('faq.destroy');
        Route::put('faq/{faq}/toggle-status', [FaqController::class, 'toggleStatus'])->middleware('permission:faq.update')->name('faq.toggle-status');
        Route::put('faq/{faq}/move-up', [FaqController::class, 'moveUp'])->middleware('permission:faq.update')->name('faq.move-up');
        Route::put('faq/{faq}/move-down', [FaqController::class, 'moveDown'])->middleware('permission:faq.update')->name('faq.move-down');
    });

    Route::prefix('admin')->group(function () {
        Route::get('registrations/datatable', [PublicRegistrationController::class, 'datatable'])->middleware('permission:user.view')->name('registrations.datatable');
        Route::get('registrations', [PublicRegistrationController::class, 'index'])->middleware('permission:user.view')->name('registrations.index');
        Route::get('registrations/{publicRegistration}', [PublicRegistrationController::class, 'show'])->middleware('permission:user.view')->name('registrations.show');
        Route::put('registrations/{publicRegistration}/approve', [PublicRegistrationController::class, 'approve'])->middleware(['permission:user.create', 'permission:user.activate'])->name('registrations.approve');
        Route::put('registrations/{publicRegistration}/reject', [PublicRegistrationController::class, 'reject'])->middleware('permission:user.update')->name('registrations.reject');

        Route::get('users/datatable', [UserController::class, 'datatable'])->middleware('permission:user.view')->name('users.datatable');
        Route::get('users', [UserController::class, 'index'])->middleware('permission:user.view')->name('users.index');
        Route::post('users', [UserController::class, 'store'])->middleware('permission:user.create')->name('users.store');
        Route::get('users/{user}', [UserController::class, 'show'])->middleware('permission:user.view')->name('users.show');
        Route::put('users/{user}', [UserController::class, 'update'])->middleware('permission:user.update')->name('users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('permission:user.delete')->name('users.destroy');
        Route::put('users/{user}/activate', [UserController::class, 'activate'])->middleware('permission:user.activate')->name('users.activate');
        Route::put('users/{user}/reset-password', [UserController::class, 'resetPassword'])->middleware('permission:user.reset-password')->name('users.reset-password');

        Route::get('roles/datatable', [RoleController::class, 'datatable'])->middleware('permission:role.view')->name('roles.datatable');
        Route::get('roles', [RoleController::class, 'index'])->middleware('permission:role.view')->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])->middleware('permission:role.create')->name('roles.store');
        Route::get('roles/{role}', [RoleController::class, 'show'])->middleware('permission:role.view')->name('roles.show');
        Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('permission:role.update')->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:role.delete')->name('roles.destroy');
    });
});

require __DIR__.'/auth.php';
