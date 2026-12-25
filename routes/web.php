<?php

/**
 * ========================================================================
 * BUKU ALAMAT APLIKASI (ROUTING)
 * ========================================================================
 * File ini adalah "Pintu Masuk" utama aplikasi. 
 * Ibarat resepsionis gedung, setiap kali ada pengguna yang mengetik URL di browser
 * (misalnya: localhost:8000/login), file inilah yang menentukan ke ruangan mana 
 * (Controller) pengguna tersebut akan diarahkan.
 */

use Illuminate\Support\Facades\Route;

// Import Controller yang bertugas mengurus gerbang depan (Login & Logout)
use App\Http\Controllers\AuthController;

/**
 * PINTU UTAMA (Homepage)
 * Jika pengguna hanya mengetik 'localhost:8000/' tanpa embel-embel apapun, 
 * mereka akan langsung dilempar (redirect) ke halaman login.
 */
Route::get('/', function () {
    return redirect()->route('login');
});

/**
 * ZONA PUBLIK (Bisa diakses siapa saja, tidak perlu login)
 * - GET /login  : Menampilkan halaman form login ke layar.
 * - POST /login : Proses saat tombol "Masuk" ditekan (mengirim data email & password).
 * - POST /logout: Proses saat tombol "Keluar" ditekan (menghancurkan sesi pengguna).
 */
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/**
 * ========================================================================
 * ZONA WAJIB LOGIN (Middleware 'auth')
 * ========================================================================
 * Semua rute di dalam blok ini HANYA BISA DIAKSES jika pengguna sudah login.
 * Jika belum login, Middleware (Satpam) akan menendang mereka kembali ke halaman login.
 */
Route::middleware('auth')->group(function () {
    
    // Halaman pertama setelah berhasil login
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    
    // Fitur Profil Pengguna & Ganti Password
    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile/password', [\App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::post('/profile/photo', [\App\Http\Controllers\ProfileController::class, 'updatePhoto'])->name('profile.photo.update');

    /**
     * MODUL TRACKING (Pelacakan Laundry)
     * Hanya Administrator & Operator yang dapat mengakses modul operasional tracking.
     */
    Route::middleware('role:admin,operator')->prefix('tracking')->name('tracking.')->group(function () {
        // Halaman daftar pelacakan laundry
        Route::get('/', [\App\Http\Controllers\TrackingController::class, 'index'])->name('index');
        
        // Memperbarui status laundry (misal: dari Diterima menjadi Selesai)
        Route::patch('/{id}/status', [\App\Http\Controllers\TrackingController::class, 'updateStatus'])->name('update-status');
        
        // Menampilkan form penimbangan ulang (Bayar Akhir) dan menyimpannya
        Route::get('/{id}/weighing', [\App\Http\Controllers\TrackingController::class, 'weighingEdit'])->name('weighing.edit');
        Route::post('/{id}/weighing', [\App\Http\Controllers\TrackingController::class, 'weighingStore'])->name('weighing');
        
        // Menampilkan halaman Invoice (Struk Pembayaran) dan memproses pelunasan
        Route::get('/{id}/payment', [\App\Http\Controllers\TrackingController::class, 'paymentEdit'])->name('payment.edit');
        Route::post('/{id}/payment', [\App\Http\Controllers\TrackingController::class, 'paymentStore'])->name('payment');
        
        // Cetak Invoice Standalone
        Route::get('/{id}/payment/print', [\App\Http\Controllers\TrackingController::class, 'paymentPrint'])->name('payment.print');

        // Batalkan Pembayaran (Reset Lunas)
        Route::post('/{id}/payment/cancel', [\App\Http\Controllers\TrackingController::class, 'paymentCancel'])->name('payment.cancel');
    });

    /**
     * ZONA KHUSUS ADMIN (Master Data)
     * Hanya pengguna dengan level 'admin' yang bisa mengakses rute ini.
     * Route::resource akan otomatis membuat 7 rute CRUD (Create, Read, Update, Delete) sekaligus!
     */
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::resource('customer', \App\Http\Controllers\CustomerController::class)->except(['show']); // Kelola Data Pelanggan
        Route::resource('service', \App\Http\Controllers\ServiceController::class)->except(['show']);   // Kelola Daftar Jasa/Harga
        Route::resource('user', \App\Http\Controllers\UserController::class)->except(['show']);         // Kelola Akun Karyawan
    });
    
    /**
     * ZONA OPERASIONAL (Admin & Operator Kasir)
     * Pimpinan (Bos) TIDAK BISA mengakses area ini karena mereka tidak bertugas membuat nota.
     */
    Route::middleware('role:admin,operator')->group(function () {
        // Modul Transaksi (Point of Sale / Kasir)
        Route::get('/transaction', [\App\Http\Controllers\TransactionController::class, 'index'])->name('transaction.index');
        Route::get('/transaction/create', [\App\Http\Controllers\TransactionController::class, 'create'])->name('transaction.create');
        Route::post('/transaction', [\App\Http\Controllers\TransactionController::class, 'store'])->name('transaction.store');
        Route::get('/transaction/{id}/edit', [\App\Http\Controllers\TransactionController::class, 'edit'])->name('transaction.edit');
        Route::put('/transaction/{id}', [\App\Http\Controllers\TransactionController::class, 'update'])->name('transaction.update');
        Route::delete('/transaction/{id}', [\App\Http\Controllers\TransactionController::class, 'destroy'])->name('transaction.destroy');
        
        // Modul Pengambilan Cucian (Pickup)
        Route::get('/pickup', [\App\Http\Controllers\PickupController::class, 'index'])->name('pickup.index');
        Route::get('/pickup/{order}/create', [\App\Http\Controllers\PickupController::class, 'create'])->name('pickup.create');
        Route::post('/pickup/{order}', [\App\Http\Controllers\PickupController::class, 'store'])->name('pickup.store');
    });
    
    /**
     * ZONA KHUSUS LAPORAN (Admin & Pimpinan)
     * Tempat Bos/Pemilik melihat laporan omzet keuangan. Kasir (Operator) tidak boleh melihat ini.
     */
    Route::middleware('role:admin,pimpinan')->group(function () {
        Route::get('/report', [\App\Http\Controllers\ReportController::class, 'index'])->name('report.index');
        Route::get('/report/print', [\App\Http\Controllers\ReportController::class, 'print'])->name('report.print');
    });
    Route::middleware('role:admin')->delete('/report/reset', [\App\Http\Controllers\ReportController::class, 'reset'])->name('report.reset');
    
    /**
     * ZONA ARSIP (Admin & Operator)
     * Halaman riwayat transaksi yang sudah diambil pelanggan.
     */
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/archive', [\App\Http\Controllers\ArchiveController::class, 'index'])->name('archive.index');
        Route::delete('/archive/reset-all', [\App\Http\Controllers\ArchiveController::class, 'resetAll'])->name('archive.resetAll'); // Mengosongkan seluruh arsip
        Route::post('/archive/{id}/cancel', [\App\Http\Controllers\ArchiveController::class, 'cancel'])->name('archive.cancel'); // Membatalkan status diambil (kembalikan ke tracking)
        Route::delete('/archive/{id}', [\App\Http\Controllers\ArchiveController::class, 'destroy'])->name('archive.destroy');    // Menghapus permanen dari arsip
    });
});
