<?php

use App\Http\Controllers\Iman\AuthController;
use App\Http\Controllers\Iman\HomeController;
use App\Http\Controllers\Iman\PesanController;
use App\Http\Controllers\Iman\StudioController;
use App\Http\Controllers\Iman\TransaksiController;
use App\Http\Middleware\ImanAccess;
use Illuminate\Support\Facades\Route;

Route::name('iman.')->group(function () {
    // Iman: halaman publik (#1-#5)
    Route::get('/', [HomeController::class, 'homepage'])->name('home');
    Route::get('/layanan', [HomeController::class, 'layanan'])->name('services');
    Route::get('/portofolio', [HomeController::class, 'portofolio'])->name('archive');
    Route::get('/jadwal', [HomeController::class, 'jadwal'])->name('schedule');
    Route::get('/ketentuan', [HomeController::class, 'ketentuan'])->name('faq');

    // Lucas: autentikasi guest (#6)
    Route::middleware('guest')->group(function () {
        Route::get('/masuk', [AuthController::class, 'form'])->name('login');
        Route::get('/daftar', [AuthController::class, 'form'])->defaults('mode', 'daftar')->name('register');
        Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('signin');
        Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('signup');
    });

    // Bersama (login): profil (Lucas #7) + detail, invoice, brief, simulator (Rasyid #11-#14)
    Route::middleware(ImanAccess::class)->group(function () {
        Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
        Route::get('/profil', [AuthController::class, 'profil'])->name('profile');
        Route::post('/profil', [AuthController::class, 'updateProfil'])->name('profile.update');
        Route::post('/profil/sandi', [AuthController::class, 'updateSandi'])->name('profile.password');
        Route::get('/pesanan/{booking}', [TransaksiController::class, 'detail'])->whereNumber('booking')->name('detail');
        Route::get('/pesanan/{booking}/invoice.pdf', [TransaksiController::class, 'invoice'])->whereNumber('booking')->name('invoice');
        Route::get('/pesanan/{booking}/brief', [TransaksiController::class, 'unduhBrief'])->whereNumber('booking')->name('brief');
        Route::post('/pesanan/{booking}/simulasi/{payment}', [TransaksiController::class, 'hasilSimulasi'])->whereNumber('booking')->name('result');
    });

    // Lucas (#9-#10) + Rasyid (#11-#14) aksi pelanggan
    Route::middleware(ImanAccess::class.':customer')->group(function () {
        Route::get('/pesanan', [PesanController::class, 'index'])->name('orders');
        Route::get('/pesanan-data', [PesanController::class, 'data'])->name('ordersData');
        Route::get('/pesan', [PesanController::class, 'form'])->name('form');
        Route::post('/pesan', [PesanController::class, 'store'])->name('store');
        Route::post('/pesanan/{booking}/batal', [TransaksiController::class, 'batal'])->whereNumber('booking')->name('cancel');
        Route::post('/pesanan/{booking}/brief', [TransaksiController::class, 'unggahBrief'])->whereNumber('booking')->name('uploadBrief');
        Route::post('/pesanan/{booking}/bayar', [TransaksiController::class, 'bayar'])->whereNumber('booking')->name('pay');
        Route::post('/pesanan/{booking}/pengajuan', [TransaksiController::class, 'pengajuan'])->whereNumber('booking')->name('change');
    });

    // Andini (#15-#16, #18-#21) + Rasyid (#17) aksi admin studio
    Route::middleware(ImanAccess::class.':admin')->prefix('studio')->group(function () {
        Route::get('/', [StudioController::class, 'index'])->name('studio');
        Route::get('/pesanan-data', [StudioController::class, 'data'])->name('studioData');
        Route::get('/chart-data', [StudioController::class, 'chartData'])->name('chartData');
        Route::get('/pelanggan', [StudioController::class, 'pelanggan'])->name('customers');
        Route::post('/pengaturan', [StudioController::class, 'pengaturan'])->name('settings');
        Route::get('/transaksi.csv', [StudioController::class, 'exportCsv'])->name('export');
        Route::get('/transaksi.xlsx', [StudioController::class, 'exportExcel'])->name('exportExcel');
        Route::get('/laporan.pdf', [StudioController::class, 'exportPdf'])->name('exportPdf');
        Route::post('/kelola/jadwal-massal', [StudioController::class, 'jadwalMassal'])->name('bulkSlots');
        Route::get('/kelola/{type}', [StudioController::class, 'kelola'])->name('manage');
        Route::post('/kelola/{type}/{id?}', [StudioController::class, 'simpan'])->name('save');
        Route::delete('/kelola/{type}/{id}', [StudioController::class, 'hapus'])->name('remove');
        Route::post('/{booking}/status', [TransaksiController::class, 'aksiBooking'])->whereNumber('booking')->name('action');
        Route::post('/{booking}/pengajuan/{change}', [TransaksiController::class, 'putuskanPengajuan'])->whereNumber('booking')->name('decide');
        Route::post('/{booking}/refund', [TransaksiController::class, 'ulangRefund'])->whereNumber('booking')->name('refund');
        Route::post('/{booking}/dokumentasi', [TransaksiController::class, 'simpanDokumentasi'])->whereNumber('booking')->name('document');
    });
});
