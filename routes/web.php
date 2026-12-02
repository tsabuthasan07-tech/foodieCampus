<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuyerController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\MidtransCallbackController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Webhook Midtrans (CSRF dikecualikan di bootstrap/app.php)
|--------------------------------------------------------------------------
*/
Route::post('/api/midtrans/callback', [MidtransCallbackController::class, 'handle'])->name('midtrans.callback');

/*
|--------------------------------------------------------------------------
| Publik & Auth (Login, Register Pembeli, & OTP)
|--------------------------------------------------------------------------
*/
Route::get('/', [LandingController::class, 'index'])->name('landing');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::get('/verify-otp', [AuthController::class, 'showVerifyOtp'])->name('otp.show');
Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->name('otp.verify');
Route::post('/verify-otp/resend', [AuthController::class, 'resendOtp'])->name('otp.resend');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetOtp'])->name('password.email');
Route::post('/forgot-password/resend', [AuthController::class, 'resendResetOtp'])->name('password.resend');
Route::get('/reset-password', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Pembeli (role: buyer & seller terverifikasi; dilarang untuk admin)
|--------------------------------------------------------------------------
*/
Route::middleware('role:buyer')->name('buyer.')->controller(BuyerController::class)->group(function () {
    Route::get('/home', 'home')->name('home');
    Route::get('/search', 'search')->name('search');
    Route::get('/product/{id}', 'product')->name('product');
    Route::get('/store/{id}', 'store')->name('store');
    Route::get('/cart', 'cart')->name('cart');
    Route::post('/cart/add', 'cartAdd')->name('cart.add');
    Route::post('/cart/update', 'cartUpdate')->name('cart.update');
    Route::get('/checkout', 'checkout')->name('checkout');
    Route::post('/checkout', 'placeOrder')->name('checkout.place');
    Route::get('/payment', 'payment')->name('payment');
    Route::post('/payment', 'pay')->name('payment.pay');
    Route::get('/buyer/orders/{order}/payment/finish', 'paymentFinish')->name('orders.payment.finish');
    Route::post('/buyer/orders/{order}/verify-payment', 'verifyOrderPayment')->name('orders.verify-payment');
    Route::get('/status', 'status')->name('status');
    Route::get('/orders', 'orders')->name('orders');
    Route::get('/orders/{id}', 'orderDetail')->name('order');
    Route::post('/orders/{id}/cancel', 'cancelOrder')->name('order.cancel');
    Route::post('/orders/{id}/confirm-handover', 'confirmCodHandover')->name('order.confirm-handover');
    Route::post('/orders/{id}/messages', 'sendMessage')->name('order.message');
    Route::post('/orders/{id}/dispute', 'reportDispute')->name('order.dispute');
    Route::get('/profile', 'profile')->name('profile');
    Route::get('/buyer/upgrade-seller', 'showUpgradeSeller')->name('upgrade-seller');
    Route::post('/buyer/upgrade-seller', 'submitUpgradeSeller')->name('upgrade-seller.submit');
});

Route::middleware('role:buyer')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('buyer.notifications');
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
});

/*
|--------------------------------------------------------------------------
| Bantuan & Kebijakan (Cara Kerja, Syarat, Privasi)
|--------------------------------------------------------------------------
*/
Route::get('/cara-kerja', [LegalPageController::class, 'caraKerja'])->name('legal.cara-kerja');
Route::get('/syarat-ketentuan', [LegalPageController::class, 'syaratKetentuan'])->name('legal.syarat-ketentuan');
Route::get('/kebijakan-privasi', [LegalPageController::class, 'kebijakanPrivasi'])->name('legal.kebijakan-privasi');

/*
|--------------------------------------------------------------------------
| Obrolan Pembeli & Penjual (dengan Kartu Kesepakatan Titik Temu)
|--------------------------------------------------------------------------
*/
Route::middleware('role:buyer')->group(function () {
    Route::get('/chat', [ChatController::class, 'buyerIndex'])->name('buyer.chat.index');
    Route::get('/chat/{conversation}', [ChatController::class, 'buyerShow'])->whereNumber('conversation')->name('buyer.chat.show');
    Route::post('/chat/start/product/{product}', [ChatController::class, 'startFromProduct'])->name('chat.start.product');
    Route::get('/chat/order/{orderCode}', [ChatController::class, 'openFromOrder'])->name('chat.order');
    Route::post('/chat/{conversation}/messages', [ChatController::class, 'sendMessage'])->name('chat.messages.store');
    Route::get('/chat/{conversation}/poll', [ChatController::class, 'poll'])->name('chat.poll');
    Route::patch('/chat/messages/{message}/accept', [ChatController::class, 'acceptMeetup'])->name('chat.messages.accept');
});

Route::middleware('auth')->group(function () {
    Route::post('/orders/{order}/disputes', [DisputeController::class, 'store'])->name('orders.disputes.store');
});

Route::prefix('seller')->name('seller.')->middleware('role:seller')->group(function () {
    Route::get('/chat', [ChatController::class, 'sellerIndex'])->name('chat.index');
    Route::get('/chat/{conversation}', [ChatController::class, 'sellerShow'])->whereNumber('conversation')->name('chat.show');
});

/*
|--------------------------------------------------------------------------
| Penjual Terverifikasi (role: seller; dilarang untuk buyer & admin)
|--------------------------------------------------------------------------
*/
Route::prefix('seller')->name('seller.')->middleware('role:seller')->controller(SellerController::class)->group(function () {
    Route::get('/', 'dashboard')->name('dashboard');
    Route::get('/orders', 'orders')->name('orders');
    Route::get('/orders/{id}', 'orderDetail')->name('order');
    Route::post('/orders/{id}/status', 'updateStatus')->name('order.status');
    Route::post('/orders/{id}/decline', 'declineCodOrder')->name('order.decline');
    Route::post('/orders/{id}/handover', 'submitCodHandover')->name('order.handover');
    Route::post('/orders/{id}/messages', 'sendMessage')->name('order.message');
    Route::get('/products', 'products')->name('products');
    Route::get('/products/create', 'productForm')->name('products.create');
    Route::post('/products', 'storeProduct')->name('products.store');
    Route::get('/products/{id}/edit', 'productForm')->name('products.edit');
    Route::put('/products/{id}', 'updateProduct')->name('products.update');
    Route::post('/products/{id}/toggle-active', 'toggleProductActive')->name('products.toggle');
    Route::patch('/products/{id}/toggle-ready', 'toggleReadyAvailability')->name('products.toggle-ready');
    Route::patch('/products/{id}/ready-stock', 'updateReadyStock')->name('products.ready-stock');
    Route::get('/preorder/{id?}', 'preorder')->name('preorder');
    Route::put('/preorder/{id}', 'updatePreorder')->name('preorder.update');
    Route::get('/pickup', 'pickup')->name('pickup');
    Route::get('/earnings', 'earnings')->name('earnings');
    Route::post('/withdrawals', [WithdrawalController::class, 'store'])->name('withdrawals.store');
    Route::post('/cod-fee/pay', 'createCodFeePayment')->name('cod-fee.pay');
    Route::post('/cod-fee/{payment}/verify', 'verifyCodFeePayment')->name('cod-fee.verify');
    Route::get('/cod-fee/{payment}/finish', 'codFeePaymentFinish')->name('cod-fee.finish');
    Route::get('/store', 'store')->name('store');
    Route::put('/store', 'updateStore')->name('store.update');
    Route::patch('/profile/active-hours', 'updateActiveHours')->name('store.active-hours');
    Route::patch('/profile/bank-account', 'updateBankAccount')->name('store.bank-account');
});

Route::prefix('seller')->name('seller.')->middleware('role:seller')->controller(PromotionController::class)->group(function () {
    Route::get('/promo', 'sellerIndex')->name('promo');
    Route::get('/promo/{promotion}/payment/finish', 'paymentFinish')->name('promo.payment.finish');
    Route::post('/promo/{promotion}/verify-payment', 'verifyPayment')->name('promo.verify-payment');
    Route::post('/promotions', 'store')->name('promotions.store');
    Route::post('/promotions/{promotion}/confirm-payment', 'confirmPayment')->name('promotions.confirm');
    Route::post('/promotions/{promotion}/cancel', 'cancel')->name('promotions.cancel');
});

/*
|--------------------------------------------------------------------------
| Admin Kampus (role: admin; dilarang keras untuk buyer & seller)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware('role:admin')->controller(AdminController::class)->group(function () {
    Route::get('/', 'dashboard')->name('dashboard');
    Route::get('/verify', 'verify')->name('verify');
    Route::get('/bank-verifications', 'bankVerifications')->name('bank-verifications');
    Route::patch('/bank-verifications/{store}/approve', 'approveBankVerification')->name('bank-verifications.approve');
    Route::patch('/bank-verifications/{store}/reject', 'rejectBankVerification')->name('bank-verifications.reject');
    Route::get('/users', 'users')->name('users');
    Route::post('/users/{id}/approve-seller', 'approveSeller')->name('users.approve-seller');
    Route::post('/users/{id}/reject-seller', 'rejectSeller')->name('users.reject-seller');
    Route::delete('/users/{user}', 'destroyUser')->name('users.destroy');
    Route::get('/categories', 'categories')->name('categories');
    Route::get('/moderation', 'moderation')->name('moderation');
    Route::patch('/moderation/{product}/approve', 'approveProduct')->name('moderation.approve');
    Route::patch('/moderation/{product}/reject', 'rejectProduct')->name('moderation.reject');
    Route::get('/transactions', 'transactions')->name('transactions');
    Route::get('/orders/{id}', 'orderDetail')->name('order');
    Route::get('/products/{product}', 'productPreview')->name('products.show');
});

Route::prefix('admin')->name('admin.')->middleware('role:admin')->controller(WithdrawalController::class)->group(function () {
    Route::get('/payouts', 'adminIndex')->name('payouts');
    Route::patch('/payouts/{withdrawal}/approve', 'approve')->name('payouts.approve');
    Route::patch('/payouts/{withdrawal}/reject', 'reject')->name('payouts.reject');
});

Route::prefix('admin')->name('admin.')->middleware('role:admin')->controller(DisputeController::class)->group(function () {
    Route::get('/disputes', 'adminIndex')->name('disputes');
    Route::get('/disputes/{dispute}', 'adminShow')->name('disputes.show');
    Route::patch('/disputes/{dispute}/resolve', 'adminResolve')->name('disputes.resolve');
    Route::post('/strikes/{user}/unlock-cod', 'unlockCod')->name('strikes.unlock-cod');
    Route::post('/strikes/{user}/unsuspend', 'unsuspend')->name('strikes.unsuspend');
    Route::post('/strikes/{user}/reset', 'resetStrike')->name('strikes.reset');
});

Route::prefix('admin')->name('admin.')->middleware('role:admin')->controller(PromotionController::class)->group(function () {
    Route::get('/promotions', 'adminIndex')->name('promotions');
    Route::patch('/promotions/packages/{package}', 'updatePackage')->name('promotions.packages.update');
    Route::patch('/promotions/{promotion}/approve', 'approve')->name('promotions.approve');
    Route::patch('/promotions/{promotion}/reject', 'reject')->name('promotions.reject');
});
