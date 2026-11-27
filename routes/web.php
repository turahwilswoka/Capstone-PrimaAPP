<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DinasController;
use App\Http\Controllers\Admin\HakAksesController;
use App\Http\Controllers\Admin\IzinAdminController;
use App\Http\Controllers\Admin\KaryawanController;
use App\Http\Controllers\Admin\LemburAdminController;
use App\Http\Controllers\Admin\LokasiController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\PresensiAdminController;
use App\Http\Controllers\Admin\QrDinasController;
use App\Http\Controllers\Admin\RekapController;
use App\Http\Controllers\Admin\TimController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\Mobile\BerandaController;
use App\Http\Controllers\Mobile\IzinController;
use App\Http\Controllers\Mobile\LemburController;
use App\Http\Controllers\Mobile\PresensiController;
use App\Http\Controllers\Mobile\ProfilController;
use App\Http\Controllers\Mobile\QrDinasSayaController;
use App\Http\Controllers\Mobile\QrPindaiController;
use App\Http\Controllers\Mobile\RiwayatController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\SplController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
});

Route::post('logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::redirect('/', '/login');

Route::middleware(['auth', 'peran'])->group(function () {
    Route::get('notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('notifikasi/ringkas', [NotifikasiController::class, 'ringkas'])->name('notifikasi.ringkas');
    Route::post('notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
    Route::post('notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');

    Route::get('berkas/bukti/{bukti}', [BerkasController::class, 'bukti'])->name('berkas.bukti');
    Route::get('berkas/foto/{presensi}', [BerkasController::class, 'foto'])->name('berkas.foto');

    Route::get('spl/{lembur}', [SplController::class, 'show'])->name('spl.show');
    Route::get('spl/{lembur}/pdf', [SplController::class, 'pdf'])->name('spl.pdf');

    Route::prefix('m')->name('m.')->group(function () {
        Route::get('/', BerandaController::class)->name('beranda');

        Route::controller(PresensiController::class)->prefix('presensi')->name('presensi.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('cek-lokasi', 'cekLokasi')->name('cek-lokasi');
            Route::get('scan', 'scan')->name('scan');
            Route::post('kirim', 'kirim')->name('kirim');
            Route::get('gagal', 'gagal')->name('gagal');
            Route::get('hasil/{presensi}', 'hasil')->name('hasil');
        });

        Route::controller(QrPindaiController::class)->prefix('presensi/qr')->name('qr.')->group(function () {
            Route::get('pindai', 'pindai')->name('pindai');
            Route::post('periksa', 'periksa')->name('periksa');
            Route::get('valid', 'valid')->name('valid');
            Route::get('tidak-valid', 'tidakValid')->name('tidak-valid');
        });

        Route::get('qr-dinas', QrDinasSayaController::class)->name('qr-dinas');
        Route::get('riwayat', RiwayatController::class)->name('riwayat');
        Route::get('profil', [ProfilController::class, 'show'])->name('profil');
        Route::put('profil/sandi', [ProfilController::class, 'sandi'])->name('profil.sandi');

        Route::prefix('pengajuan')->middleware('peran:karyawan')->group(function () {
            Route::redirect('/', '/m/pengajuan/lembur')->name('pengajuan');

            Route::controller(LemburController::class)->prefix('lembur')->name('lembur.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('baru', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::post('pratinjau', 'pratinjau')->name('pratinjau');
                Route::get('dadakan', 'dadakan')->name('dadakan');
                Route::post('dadakan', 'simpanDadakan')->name('dadakan.store');
                Route::get('{lembur}', 'show')->name('show');
                Route::get('{lembur}/ubah', 'edit')->name('edit');
                Route::put('{lembur}', 'update')->name('update');
                Route::put('{lembur}/dadakan', 'perbaruiDadakan')->name('dadakan.update');
            });

            Route::controller(IzinController::class)->prefix('izin')->name('izin.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('baru', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{izin}', 'show')->name('show');
                Route::get('{izin}/ubah', 'edit')->name('edit');
                Route::put('{izin}', 'update')->name('update');
            });
        });
    });

    Route::prefix('admin')->name('admin.')->middleware('peran:pic,hr')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('presensi', PresensiAdminController::class)->name('presensi');
        Route::get('rekap', [RekapController::class, 'index'])->name('rekap');
        Route::get('rekap/ekspor', [RekapController::class, 'ekspor'])->name('rekap.ekspor');
        Route::get('hak-akses', HakAksesController::class)->name('hak-akses');

        Route::controller(LemburAdminController::class)->prefix('lembur')->name('lembur.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('ekspor', 'ekspor')->name('ekspor');
            Route::get('{lembur}', 'show')->name('show');
            Route::post('{lembur}/putuskan', 'putuskan')->name('putuskan');
        });

        Route::controller(IzinAdminController::class)->prefix('izin')->name('izin.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('ekspor', 'ekspor')->name('ekspor');
            Route::get('{izin}', 'show')->name('show');
            Route::post('{izin}/putuskan', 'putuskan')->name('putuskan');
        });

        // Dinas luar: PIC mengajukan untuk timnya, HR memutus dan mengajukan untuk PIC.
        Route::controller(DinasController::class)->prefix('dinas')->name('dinas.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('baru', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{dinas}', 'show')->name('show');
            Route::get('{dinas}/ubah', 'edit')->name('edit');
            Route::put('{dinas}', 'update')->name('update');
            Route::post('{dinas}/putuskan', 'putuskan')->name('putuskan');
        });

        // QR diterbitkan dari dinas yang sudah disetujui; PIC mengelola QR miliknya, HR melihat dan mencabut semua.
        Route::controller(QrDinasController::class)->prefix('qr')->name('qr.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('{qr}/kirim', 'kirim')->name('kirim');
            Route::post('{qr}/cabut', 'cabut')->name('cabut');
        });

        Route::middleware('peran:pic')->group(function () {
            Route::get('tim', TimController::class)->name('tim');
        });

        Route::middleware('peran:hr')->group(function () {
            Route::resource('karyawan', KaryawanController::class)->except('show', 'destroy');
            Route::post('karyawan/{karyawan}/aktif', [KaryawanController::class, 'aturAktif'])->name('karyawan.aktif');

            Route::get('pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
            Route::put('pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
            Route::post('lokasi', [LokasiController::class, 'store'])->name('lokasi.store');
            Route::put('lokasi/{lokasi}', [LokasiController::class, 'update'])->name('lokasi.update');
        });
    });
});
