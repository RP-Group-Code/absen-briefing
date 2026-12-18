<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BcfUndianController;
use App\Http\Controllers\BcfRegistrasiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImportPegawaiController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InputAbsenController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PegawaiController;
use App\Models\Pegawai;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" m®ddleware group. Make something great!
|
*/

Route::get(
    '/',
    fn() => Auth::check()
        ? redirect()->route('home')
        : redirect()->route('login')
);


Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // ── Portal General ──
    Route::get('/home', [HomeController::class, 'index' ])->name('home');
    Route::get('/portal/bcf', [HomeController::class, 'bcf'])->name('portal.bcf');
    Route::get('/portal/briefing', [HomeController::class, 'briefing'])->name('portal.briefing');
    Route::get('/portal/eyeforce', [HomeController::class, 'eyeForce'])->name('portal.eyeforce');
    Route::get('/portal/analytics', [HomeController::class, 'analytics'])->name('portal.analytics');

    Route::get('/dashboard/index', [DashboardController::class, 'index'])->name('dashboard');
    
    Route::get('/dashboard/absen', [DashboardController::class, 'index'])->name('absen.index');
    Route::get('/dashboard/pegawai', [PegawaiController::class, 'index'])->name('pegawai.dashboard');
    Route::put('/pegawai/{pegawai}', [PegawaiController::class, 'update'])->name('pegawai.update');
    Route::delete('/pegawai/{pegawai}', [PegawaiController::class, 'destroy'])->name('pegawai.destroy');
    Route::get('/dashboard/pegawai-kanca', [PegawaiController::class, 'indexKanca'])->name('pegawai.kanca.index');
    Route::post('/dashboard/pegawai-kanca', [PegawaiController::class, 'storeKanca'])->name('pegawai.kanca.store');
    Route::put('/dashboard/pegawai-kanca/{kanca}', [PegawaiController::class, 'updateKanca'])->name('pegawai.kanca.update');
    Route::delete('/dashboard/pegawai-kanca/{kanca}', [PegawaiController::class, 'destroyKanca'])->name('pegawai.kanca.destroy');
    Route::get('/pegawai/import', [ImportPegawaiController::class, 'index'])->name('pegawai.import');
    Route::post('/pegawai/import', [ImportPegawaiController::class, 'store'])->name('pegawai.import.store');
    Route::get('/pegawai/import/template', [ImportPegawaiController::class, 'template'])->name('pegawai.import.template');
    Route::get('/delete-absen/{id}', [InputAbsenController::class, 'destroy'])->name('Delete-Absen');
    Route::get('/bcf-registrasi/admin', [BcfRegistrasiController::class, 'admin'])->name('bcf.registrasi.admin');
    Route::get('/bcf-registrasi/export', [BcfRegistrasiController::class, 'export'])->name('bcf.registrasi.export');
    Route::patch('/bcf-registrasi/{id}/attendance', [BcfRegistrasiController::class, 'updateAttendance'])->name('bcf.registrasi.attendance');
    Route::put('/bcf-registrasi/{id}', [BcfRegistrasiController::class, 'update'])->name('bcf.registrasi.update');
    Route::delete('/bcf-registrasi/{id}', [BcfRegistrasiController::class, 'destroy'])->name('bcf.registrasi.destroy');
    Route::get('/bcf-undian', [BcfUndianController::class, 'index'])->name('bcf.undian.index');
    Route::get('/undi-manual', [BcfUndianController::class, 'manual'])->name('bcf.undian.manual');
    Route::get('/bcf-undian/pengaturan', [BcfUndianController::class, 'settings'])->name('bcf.undian.settings');
    Route::get('/bcf-undian/live', [BcfUndianController::class, 'live'])->name('bcf.undian.live');
    Route::get('/bcf-undian/{jenis}/template', [BcfUndianController::class, 'downloadTemplate'])
        ->whereIn('jenis', ['peserta', 'hadiah'])
        ->name('bcf.undian.template');
    Route::post('/bcf-undian/peserta', [BcfUndianController::class, 'storePeserta'])->name('bcf.undian.peserta.store');
    Route::delete('/bcf-undian/peserta/{peserta}', [BcfUndianController::class, 'destroyPeserta'])
        ->whereNumber('peserta')->name('bcf.undian.peserta.destroy');
    Route::post('/bcf-undian/peserta/import', [BcfUndianController::class, 'importPeserta'])->name('bcf.undian.peserta.import');
    Route::post('/bcf-undian/hadiah', [BcfUndianController::class, 'storeHadiah'])->name('bcf.undian.hadiah.store');
    Route::post('/bcf-undian/hadiah/import', [BcfUndianController::class, 'importHadiah'])->name('bcf.undian.hadiah.import');
    Route::put('/bcf-undian/kategori', [BcfUndianController::class, 'updateCategoryModes'])->name('bcf.undian.categories.update');
    Route::post('/bcf-undian/draw', [BcfUndianController::class, 'draw'])->name('bcf.undian.draw');
    Route::post('/bcf-undian/reject', [BcfUndianController::class, 'reject'])->name('bcf.undian.reject');
    Route::post('/bcf-undian/reset', [BcfUndianController::class, 'resetUndianData'])->name('bcf.undian.reset');
    Route::get('/bcf-undian/rekap/export', [BcfUndianController::class, 'exportRekap'])->name('bcf.undian.rekap.export');
    Route::post('/bcf-undian/manual', [BcfUndianController::class, 'storeManualUndian'])->name('bcf.undian.manual.store');
    Route::delete('/bcf-undian/manual/{id}', [BcfUndianController::class, 'destroyManualUndian'])->name('bcf.undian.manual.destroy');

    Route::get('/absen-briefing-kanca', [InputAbsenController::class, 'indexKanca'])->name('Input-Index-Kanca');
    Route::get('/absen-briefing-kanca/export', [InputAbsenController::class, 'exportKanca'])->name('absen.kanca.export');
    Route::post('/absen-briefing-kanca/status', [InputAbsenController::class, 'saveKancaStatus'])->name('absen.kanca.status.save');
});

Route::middleware('guest')->group(function () {
    Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login',  [AuthController::class, 'login']);
});


Route::get('/absen-briefing', [InputAbsenController::class, 'index'])->name('Input-Index');

Route::get('/pegawai/by-unit/{uker_id}', [InputAbsenController::class, 'getPegawaiByUnit']);
Route::post('/submit/absen/briefing', [InputAbsenController::class, 'store'])->name('submit.absen');

Route::get('/bcf-registrasi', [BcfRegistrasiController::class, 'index'])->name('bcf.registrasi.index');
Route::post('/bcf-registrasi', [BcfRegistrasiController::class, 'store'])->name('bcf.registrasi.store');
