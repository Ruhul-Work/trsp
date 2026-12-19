<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\backend\PosController;


Route::prefix('backend')->middleware(['auth', 'admin', 'HasAccess'])->group(function () {

Route::group(['prefix' => 'pos'], function () {

Route::get('/', [PosController::class,'index'])->name('pos.index');
Route::post('/cart/store', [PosController::class,'orderStore'])->name('pos.cart.store');
Route::post('/cart/update/{id}', [PosController::class, 'orderUpdate'])->name('pos.orders.update');
Route::post('/shipping/summary', [PosController::class, 'shippingSummary'])->name('pos.shipping.summary');

Route::post('/search/product', [PosController::class, 'searchProduct'])->name('pos.search.product');
Route::get('search/customer', [PosController::class, 'searchCustomer'])->name('pos.search.customer');
Route::get('get/customer/info', [PosController::class,'getCustomerInfo'])->name('pos.customer.inf');
Route::post('/customer/store', [PosController::class,'storeCustomer'])->name('pos.customers.store');
Route::post('/payment/method/store', [PosController::class,'paymentMethodStore'])->name('pos.method.store');
Route::post('/remove/payment/method', [PosController::class,'removePaymentMethod'])->name('pos.method.remove');
Route::post('/apply-coupon', [PosController::class,'applyCoupon'])->name('apply.coupon');

});

});
