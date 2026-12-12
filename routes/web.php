<?php

use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\RatingController as AdminRatingController;
use App\Http\Controllers\Admin\RecommendationController as AdminRecommendationController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\StockController as AdminStockController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\ProductController as StoreProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Autentikasi (guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
    Route::get('/register', [RegisterController::class, 'showRegister'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.store');
});

// Toko (publik)
Route::get('/', HomeController::class)->name('home');
Route::get('/produk', [CatalogController::class, 'index'])->name('products.index');
Route::get('/produk/{slug}/varian', [StoreProductController::class, 'variants'])->name('products.variants');
Route::get('/produk/{slug}', [StoreProductController::class, 'show'])->name('products.show');

// Konsumen (login)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

    Route::post('/alamat', [AddressController::class, 'store'])->name('addresses.store');
    Route::patch('/alamat/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::delete('/alamat/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
    Route::patch('/alamat/{address}/utama', [AddressController::class, 'setDefault'])->name('addresses.default');

    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang', [CartController::class, 'add'])->name('cart.add');
    Route::post('/beli-sekarang', [CartController::class, 'buyNow'])->name('buy.now');
    Route::patch('/keranjang/{variantId}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/{variantId}', [CartController::class, 'destroy'])->name('cart.destroy');

    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');

    Route::post('/rating', [RatingController::class, 'store'])->name('ratings.store');
    Route::patch('/rating/{rating}', [RatingController::class, 'update'])->name('ratings.update');

    Route::get('/rekomendasi', [RecommendationController::class, 'index'])->name('recommendations.index');
});

// Administrator
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('produk', AdminProductController::class)->parameters(['produk' => 'product']);
    Route::resource('kategori', AdminCategoryController::class)->parameters(['kategori' => 'category']);
    Route::resource('merk', AdminBrandController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['merk' => 'brand']);

    Route::get('stok', [AdminStockController::class, 'index'])->name('stok.index');
    Route::patch('stok/{variant}', [AdminStockController::class, 'update'])->name('stok.update');

    Route::get('transaksi', [AdminOrderController::class, 'index'])->name('transaksi.index');
    Route::get('transaksi/{order}', [AdminOrderController::class, 'show'])->name('transaksi.show');
    Route::patch('transaksi/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('transaksi.status');

    Route::get('pelanggan', [AdminCustomerController::class, 'index'])->name('pelanggan.index');
    Route::patch('pelanggan/{user}/toggle', [AdminCustomerController::class, 'toggle'])->name('pelanggan.toggle');

    Route::get('rating', [AdminRatingController::class, 'index'])->name('rating.index');
    Route::delete('rating/{rating}', [AdminRatingController::class, 'destroy'])->name('rating.destroy');

    Route::get('rekomendasi', [AdminRecommendationController::class, 'index'])->name('rekomendasi.index');
    Route::post('rekomendasi/retrain', [AdminRecommendationController::class, 'retrain'])->name('rekomendasi.retrain');
    Route::get('rekomendasi/export', [AdminRecommendationController::class, 'export'])->name('rekomendasi.export');

    // Pemilik (owner): kelola pengguna dan peran
    Route::middleware('owner')->group(function () {
        Route::get('pengguna', [AdminUserController::class, 'index'])->name('pengguna.index');
        Route::post('pengguna', [AdminUserController::class, 'store'])->name('pengguna.store');
        Route::get('peran', [AdminRoleController::class, 'index'])->name('peran.index');
        Route::post('peran', [AdminRoleController::class, 'store'])->name('peran.store');
    });
});
