<?php

use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Api\RentalApiController;
use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\CostumeController;
use App\Http\Controllers\LichThuDoController;
use App\Http\Controllers\NhanVien\GiaoNhanController;
use App\Http\Controllers\PhieuThueController;
use App\Http\Controllers\ThanhToanCocController;
use App\Http\Controllers\ThanhToanVNPayController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CostumeController::class, 'index'])->name('home');
Route::get('/trang-phuc', [CostumeController::class, 'index'])->name('costumes.index');
Route::get('/trang-phuc/{slug}', [CostumeController::class, 'show'])->name('costumes.show');

Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/dang-nhap', [WebAuthController::class, 'login']);
    Route::get('/login', [WebAuthController::class, 'showLogin']);
    Route::post('/login', [WebAuthController::class, 'login']);

    Route::get('/dang-ky', [WebAuthController::class, 'showRegister'])->name('register');
    Route::post('/dang-ky', [WebAuthController::class, 'register']);
    Route::get('/register', [WebAuthController::class, 'showRegister']);
    Route::post('/register', [WebAuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/dang-xuat', [WebAuthController::class, 'logout'])->name('logout');
    Route::post('/logout', [WebAuthController::class, 'logout']);
});

Route::get('/lich-thue', [CostumeController::class, 'available'])->name('rentals.calendar');
// Trang giỏ thuê của khách hàng
Route::view('/gio-hang', 'cart.index')->name('cart.index');

// Ngoài nhóm auth: khách có thể quay lại từ VNPay khi phiên đăng nhập đã hết; kết quả được kiểm bằng chữ ký.
Route::get('/thanh-toan/vnpay/ket-qua', [ThanhToanVNPayController::class, 'ketQua'])->name('vnpay.return');
Route::get('/thanh-toan/qr/{phieu}', [ThanhToanVNPayController::class, 'quetQr'])
    ->middleware('signed')->name('thanhtoan.qr');

Route::middleware('can:view-rental-admin')->group(function () {
    Route::get('/quan-tri', [AdminDashboardController::class, 'index'])->name('rentals.admin');
    Route::get('/quan-tri/kho', [InventoryController::class, 'index'])->name('rentals.inventory');

    Route::post('/quan-tri/danh-muc', [InventoryController::class, 'storeCategory'])->name('admin.categories.store');
    Route::put('/quan-tri/danh-muc/{danhMuc}', [InventoryController::class, 'updateCategory'])->name('admin.categories.update');
    Route::delete('/quan-tri/danh-muc/{danhMuc}', [InventoryController::class, 'destroyCategory'])->name('admin.categories.destroy');

    Route::post('/quan-tri/mau-trang-phuc', [InventoryController::class, 'storeCostume'])->name('admin.costumes.store');
    Route::put('/quan-tri/mau-trang-phuc/{mauTrangPhuc}', [InventoryController::class, 'updateCostume'])->name('admin.costumes.update');
    Route::delete('/quan-tri/mau-trang-phuc/{mauTrangPhuc}', [InventoryController::class, 'destroyCostume'])->name('admin.costumes.destroy');

    Route::post('/quan-tri/mau-trang-phuc/{mauTrangPhuc}/co', [InventoryController::class, 'storeSize'])->name('admin.sizes.store');
    Route::put('/quan-tri/co-trang-phuc/{coTrangPhuc}', [InventoryController::class, 'updateSize'])->name('admin.sizes.update');
    Route::delete('/quan-tri/co-trang-phuc/{coTrangPhuc}', [InventoryController::class, 'destroySize'])->name('admin.sizes.destroy');

    Route::post('/quan-tri/mau-trang-phuc/{mauTrangPhuc}/anh', [InventoryController::class, 'storeImages'])->name('admin.images.store');
    Route::delete('/quan-tri/anh-mau/{anhMau}', [InventoryController::class, 'destroyImage'])->name('admin.images.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/phieu-thue', [PhieuThueController::class, 'index'])->name('rentals.orders');
    // Giỏ hàng gọi bằng fetch trong phiên web (routes/api.php không có phiên đăng nhập của web).
    Route::post('/dat-thue', [RentalApiController::class, 'store'])->middleware('vai_tro:khach_hang')->name('rentals.store');
    Route::post('/phieu-thue/{phieu}/huy', [PhieuThueController::class, 'huy'])->name('rentals.orders.cancel');
    Route::post('/phieu-thue/{phieu}/thanh-toan-vnpay', [ThanhToanVNPayController::class, 'taoThanhToan'])->name('rentals.orders.vnpay');
    Route::get('/phieu-thue/{phieu}/trang-thai', [ThanhToanVNPayController::class, 'trangThai'])->name('rentals.orders.status');
    Route::post('/phieu-thue/{phieu}/dat-coc', [ThanhToanCocController::class, 'store'])
        ->middleware('throttle:10,1')->name('rentals.deposit.store');
    Route::get('/dat-coc/{giaoDich}', [ThanhToanCocController::class, 'show'])->name('rentals.deposit.show');
    Route::get('/lich-thu-do', [LichThuDoController::class, 'index'])->name('fittings.index');
    Route::post('/lich-thu-do', [LichThuDoController::class, 'store'])->name('fittings.store');
});

Route::middleware('can:view-rental-staff')->prefix('nhan-vien')->controller(GiaoNhanController::class)
    ->group(function () {
        Route::get('/giao-nhan', 'index')->name('rentals.handover');
        Route::post('/phieu/{phieu}/xac-nhan-coc', 'xacNhanCoc')->name('staff.deposit');
        Route::post('/phieu/{phieu}/giao', 'giao')->name('staff.deliver');
        Route::get('/phieu/{phieu}/tra-do', 'formTraDo')->name('staff.return.form');
        Route::post('/phieu/{phieu}/tra-do', 'traDo')->name('staff.return');
        Route::post('/lich-thu-do/{lich}/xac-nhan', 'xacNhanLichThu')->name('staff.fitting.confirm');
    });
