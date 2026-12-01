<?php

use App\Http\Controllers\ChungTuController;
use App\Http\Controllers\KhachHangController;
use App\Http\Controllers\LoaiChungTuController;
use App\Http\Controllers\LoHangController;
use App\Http\Controllers\MauChecklistController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TepDinhKemController;
use App\Http\Controllers\ViecCanLamController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Trang chủ sau khi đăng nhập: "Việc cần làm"
Route::get('/dashboard', ViecCanLamController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // Tài khoản
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Khách hàng
    Route::resource('khach-hang', KhachHangController::class)
        ->parameters(['khach-hang' => 'khachHang'])
        ->except('show');

    // Danh mục và mẫu checklist (chỉ admin)
    Route::middleware('admin')->group(function () {
        Route::resource('loai-chung-tu', LoaiChungTuController::class)
            ->parameters(['loai-chung-tu' => 'loaiChungTu'])
            ->except(['show', 'destroy']);

        Route::resource('mau-checklist', MauChecklistController::class)
            ->parameters(['mau-checklist' => 'mauChecklist'])
            ->except(['show', 'destroy']);
    });

    // Lô hàng
    Route::resource('lo-hang', LoHangController::class)
        ->parameters(['lo-hang' => 'loHang']);
    Route::patch('lo-hang/{loHang}/trang-thai', [LoHangController::class, 'chuyenTrangThai'])
        ->name('lo-hang.trang-thai');

    // Chứng từ trong lô
    Route::post('lo-hang/{loHang}/chung-tu', [ChungTuController::class, 'store'])
        ->name('lo-hang.chung-tu.store');
    Route::patch('chung-tu/{chungTu}/khong-ap-dung', [ChungTuController::class, 'khongApDung'])
        ->name('chung-tu.khong-ap-dung');
    Route::patch('chung-tu/{chungTu}/ap-dung-lai', [ChungTuController::class, 'apDungLai'])
        ->name('chung-tu.ap-dung-lai');
    Route::patch('chung-tu/{chungTu}/ban-goc', [ChungTuController::class, 'banGoc'])
        ->name('chung-tu.ban-goc');
            Route::patch('chung-tu/{chungTu}/thong-tin', [ChungTuController::class, 'thongTin'])
        ->name('chung-tu.thong-tin');
    Route::delete('chung-tu/{chungTu}', [ChungTuController::class, 'destroy'])
        ->name('chung-tu.destroy');

    // File đính kèm (lưu ở đĩa riêng, chỉ truy cập qua các route này)
    Route::post('chung-tu/{chungTu}/tep', [TepDinhKemController::class, 'store'])
        ->name('chung-tu.tep.store');
    Route::get('tep/{tepDinhKem}/xem', [TepDinhKemController::class, 'xem'])
        ->name('tep.xem');
    Route::get('tep/{tepDinhKem}/tai', [TepDinhKemController::class, 'tai'])
        ->name('tep.tai');
});

require __DIR__.'/auth.php';