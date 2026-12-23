<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\AccountRecoveryController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\CafeCatalogController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\PartnershipController;
use App\Http\Controllers\CafeManagementController;
use App\Http\Controllers\CafeMenuManagementController;
use App\Http\Controllers\DiscoveryController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\AdminReviewController;
use App\Http\Controllers\PointController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\OwnerVoucherController;
use App\Http\Controllers\AdminOperationsController;
use App\Http\Controllers\UserFeaturesController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SavedCafeController;
use App\Http\Controllers\OwnerOrderController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\AdminRecommendationController;
use App\Http\Controllers\AppConfigController;
use App\Http\Controllers\BeanController;
use App\Http\Controllers\OwnerPanelController;
use App\Http\Controllers\AdminPanelController;
use App\Http\Controllers\QrMenuController;
use App\Http\Controllers\WhatsAppController;
use App\Http\Controllers\PaymentController;

Route::post('/v1/auth/register', [RegisterController::class, '__invoke'])
    ->middleware('throttle:5,60');
Route::post('/v1/auth/login', LoginController::class)
    ->middleware('throttle:60,1');
Route::post('/v1/auth/refresh', [SessionController::class, 'refresh'])
    ->middleware('throttle:30,1');
Route::post('/v1/auth/logout', [SessionController::class, 'logout'])
    ->middleware(['auth:sanctum', 'throttle:30,1']);
Route::post('/v1/auth/logout-all', [SessionController::class, 'logoutAll'])
    ->middleware(['auth:sanctum', 'throttle:30,1']);
Route::post('/v1/auth/verify-email', [AccountRecoveryController::class, 'verifyEmail'])
    ->middleware('throttle:10,60');
Route::get('/v1/auth/verify-email', [AccountRecoveryController::class, 'verifyEmailLink'])
    ->middleware('throttle:10,60');
Route::post('/v1/auth/resend-verification', [AccountRecoveryController::class, 'resendVerification'])
    ->middleware(['auth:sanctum', 'throttle:10,60']);
Route::post('/v1/auth/forgot-password', [AccountRecoveryController::class, 'forgotPassword'])
    ->middleware('throttle:10,60');
Route::post('/v1/auth/reset-password', [AccountRecoveryController::class, 'resetPassword'])
    ->middleware('throttle:10,60');
Route::get('/v1/app/config', [AppConfigController::class, 'show'])->middleware('throttle:120,1');

Route::middleware(['auth:sanctum', 'throttle:300,1'])->group(function (): void {
    Route::get('/v1/me', [ProfileController::class, 'show']);
    Route::get('/v1/me/sessions', [SessionController::class, 'sessions']);
    Route::delete('/v1/me/sessions/{sessionId}', [SessionController::class, 'revokeSession'])->whereUuid('sessionId');
    Route::post('/v1/auth/change-initial-password', [SessionController::class, 'changeInitialPassword']);
    Route::patch('/v1/me', [ProfileController::class, 'update']);
    Route::patch('/v1/me/password', [ProfileController::class, 'updatePassword']);
    Route::put('/v1/me/preferences', [ProfileController::class, 'updatePreferences']);
    Route::delete('/v1/me', [ProfileController::class, 'destroy']);
    Route::get('/v1/me/notifications', [UserFeaturesController::class, 'notifications']);
    Route::patch('/v1/me/notifications/{id}/read', [UserFeaturesController::class, 'readNotification'])->whereNumber('id');
    Route::post('/v1/me/notifications/read-all', [UserFeaturesController::class, 'readAllNotifications']);
    Route::post('/v1/me/devices', [UserFeaturesController::class, 'registerDevice'])->middleware('throttle:10,60');
    Route::delete('/v1/me/devices/{deviceId}', [UserFeaturesController::class, 'deleteDevice'])->where('deviceId', '[A-Za-z0-9._:-]{1,64}');
    Route::get('/v1/me/notification-preferences', [UserFeaturesController::class, 'notificationPreferences']);
    Route::put('/v1/me/notification-preferences', [UserFeaturesController::class, 'updateNotificationPreferences']);
    Route::get('/v1/me/security-settings', [UserFeaturesController::class, 'securitySettings']);
    Route::put('/v1/me/security-settings', [UserFeaturesController::class, 'updateSecuritySettings']);
    Route::get('/v1/me/privacy', [UserFeaturesController::class, 'privacy']);
    Route::put('/v1/me/privacy', [UserFeaturesController::class, 'updatePrivacy']);
    Route::post('/v1/me/events', [UserFeaturesController::class, 'storeEvents'])->middleware('throttle:60,1');
    Route::put('/v1/me/location', [UserFeaturesController::class, 'updateLocation'])->middleware('throttle:20,1');
    Route::delete('/v1/me/personalization', [UserFeaturesController::class, 'resetPersonalization'])->middleware('throttle:5,60');
    Route::put('/v1/me/whatsapp-consent', [WhatsAppController::class, 'consent']);
    Route::post('/v1/me/whatsapp-messages', [WhatsAppController::class, 'enqueue'])->middleware('throttle:10,1');
    Route::get('/v1/cart', [UserFeaturesController::class, 'cart']);
    Route::put('/v1/cart/items/{menuItemId}', [UserFeaturesController::class, 'putCartItem'])->whereNumber('menuItemId');
    Route::delete('/v1/cart/items/{menuItemId}', [UserFeaturesController::class, 'removeCartItem'])->whereNumber('menuItemId');
    Route::delete('/v1/cart', [UserFeaturesController::class, 'clearCart']);
    Route::get('/v1/me/feed', [RecommendationController::class, 'feed']);
    Route::post('/v1/me/saved-cafes/{cafePublicId}', [SavedCafeController::class, 'store'])->whereUuid('cafePublicId');
    Route::delete('/v1/me/saved-cafes/{cafePublicId}', [SavedCafeController::class, 'destroy'])->whereUuid('cafePublicId');
    Route::post('/v1/me/recommendations/hide/{cafePublicId}', [RecommendationController::class, 'hide'])->whereUuid('cafePublicId');
    Route::delete('/v1/me/recommendations/hide/{cafePublicId}', [RecommendationController::class, 'unhide'])->whereUuid('cafePublicId');
    Route::get('/v1/me/taste-profile', [RecommendationController::class, 'tasteProfile']);
    Route::post('/v1/orders', [OrderController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/v1/me/orders', [OrderController::class, 'index']);
    Route::get('/v1/orders/{publicId}', [OrderController::class, 'show'])->whereUuid('publicId');
    Route::post('/v1/orders/{publicId}/cancel', [OrderController::class, 'cancel'])->whereUuid('publicId');
    Route::post('/v1/orders/{publicId}/payments/qris', [PaymentController::class, 'createQris'])->whereUuid('publicId')->middleware('throttle:5,1');
    Route::get('/v1/owner/cafes/{cafeId}/payment-methods', [PaymentController::class, 'methods'])->whereUuid('cafeId');
    Route::put('/v1/owner/cafes/{cafeId}/payment-methods', [PaymentController::class, 'updateMethods'])->whereUuid('cafeId');
    Route::post('/v1/owner/orders/{publicId}/mark-paid', [PaymentController::class, 'markPaid'])->whereUuid('publicId');
});

foreach (['areas', 'beans', 'species', 'roast-levels', 'brew-methods', 'serving-methods', 'facilities', 'menu-categories'] as $masterType) {
    Route::get('/v1/master/' . $masterType, [MasterDataController::class, 'index'])
        ->defaults('type', $masterType)
        ->middleware('throttle:120,1');
}

Route::middleware(['auth:sanctum', 'admin', 'throttle:300,1'])->prefix('/v1/admin/master')->group(function (): void {
    Route::post('/{type}', [MasterDataController::class, 'store']);
    Route::patch('/{type}/{id}', [MasterDataController::class, 'update'])->whereNumber('id');
});

Route::get('/v1/cafes/nearby', [CafeCatalogController::class, 'nearby'])->middleware('throttle:120,1');
Route::get('/v1/cafes/popular', [CafeCatalogController::class, 'popular'])->middleware('throttle:120,1');
Route::get('/v1/cafes/featured', [CafeCatalogController::class, 'featured'])->middleware('throttle:120,1');
Route::get('/v1/testimonials', [CafeCatalogController::class, 'testimonials'])->middleware('throttle:120,1');
Route::get('/v1/cafes/{cafePublicId}/payment-methods', [PaymentController::class, 'publicMethods'])->whereUuid('cafePublicId')->middleware('throttle:120,1');
Route::get('/v1/cafes', [CafeCatalogController::class, 'index'])->middleware('throttle:120,1');
Route::get('/v1/cafes/{id}/similar', [CafeCatalogController::class, 'similar'])->whereUuid('id');
Route::get('/v1/cafes/{id}', [CafeCatalogController::class, 'show'])->whereUuid('id');
Route::get('/v1/cafes/{id}/menu', [CafeCatalogController::class, 'menu'])->whereUuid('id')->middleware('throttle:120,1');
Route::get('/v1/cafes/{id}/reviews', [ReviewController::class, 'index'])->whereUuid('id')->middleware('throttle:120,1');
Route::get('/v1/cafes/{id}/rating-summary', [ReviewController::class, 'ratingSummary'])->whereUuid('id')->middleware('throttle:120,1');
Route::get('/v1/cafes/{id}/vouchers', [VoucherController::class, 'cafeVouchers'])->whereNumber('id')->middleware('throttle:120,1');
Route::middleware(['auth:sanctum', 'throttle:300,1'])->group(function (): void {
    Route::get('/v1/me/wishlist', [DiscoveryController::class, 'wishlist']);
    Route::put('/v1/me/wishlist/{cafePublicId}', [DiscoveryController::class, 'addWishlist'])->whereUuid('cafePublicId');
    Route::delete('/v1/me/wishlist/{cafePublicId}', [DiscoveryController::class, 'removeWishlist'])->whereUuid('cafePublicId');
    Route::get('/v1/me/recent-cafes', [DiscoveryController::class, 'recentCafes']);
    Route::post('/v1/cafes/{cafePublicId}/view', [DiscoveryController::class, 'recordView'])->whereUuid('cafePublicId');
    Route::get('/v1/me/search-history', [DiscoveryController::class, 'searchHistory']);
    Route::post('/v1/me/search-history', [DiscoveryController::class, 'storeSearchHistory']);
    Route::delete('/v1/me/search-history', [DiscoveryController::class, 'deleteSearchHistory']);
    Route::delete('/v1/me/search-history/{id}', [DiscoveryController::class, 'deleteSearchHistory'])->whereNumber('id');
    Route::post('/v1/cafes/{id}/reviews', [ReviewController::class, 'store'])->whereUuid('id');
    Route::patch('/v1/reviews/{id}', [ReviewController::class, 'update'])->whereUuid('id');
    Route::delete('/v1/reviews/{id}', [ReviewController::class, 'destroy'])->whereUuid('id');
    Route::post('/v1/reviews/{id}/photos', [UploadController::class, 'attachReviewPhotos'])->whereUuid('id');
    Route::post('/v1/uploads/presign', [UploadController::class, 'presign']);
    Route::post('/v1/uploads/confirm', [UploadController::class, 'confirm']);
    Route::put('/v1/uploads/{id}/direct-put', [UploadController::class, 'directPut'])->whereUuid('id');
    Route::get('/v1/me/points', [PointController::class, 'getBalance']);
    Route::get('/v1/me/points/ledger', [PointController::class, 'getLedger']);
    Route::get('/v1/me/vouchers', [VoucherController::class, 'myVouchers']);
    Route::post('/v1/vouchers/{id}/redeem', [VoucherController::class, 'redeem'])->whereNumber('id')->middleware('throttle:10,1');
    Route::put('/v1/reviews/{id}/helpful', [ReviewController::class, 'voteHelpful'])->whereUuid('id');
    Route::delete('/v1/reviews/{id}/helpful', [ReviewController::class, 'removeHelpful'])->whereUuid('id');
    Route::post('/v1/reviews/{id}/reports', [ReviewController::class, 'report'])->whereUuid('id');
    Route::get('/v1/uploads/{id}', [UploadController::class, 'show'])->whereUuid('id');
});
Route::post('/v1/partnership-requests', [PartnershipController::class, 'store'])->middleware('throttle:30,1');
Route::post('/v1/partnership-requests/status', [PartnershipController::class, 'status'])->middleware('throttle:20,60');
Route::get('/v1/public/menu/{qrToken}', [QrMenuController::class, 'menu'])->where('qrToken', '[a-f0-9]{32}')->middleware('throttle:120,1');
Route::post('/v1/public/orders', [QrMenuController::class, 'guestOrder'])->middleware('throttle:10,1');
Route::get('/v1/public/orders/{publicId}', [QrMenuController::class, 'guestOrderStatus'])->whereUuid('publicId')->middleware('throttle:30,1');
Route::post('/v1/public/orders/{publicId}/payments/qris', [PaymentController::class, 'createQris'])->whereUuid('publicId')->middleware('throttle:5,1');
Route::post('/v1/payments/webhook/{provider}', [PaymentController::class, 'webhook'])->middleware('throttle:120,1');

Route::middleware(['auth:sanctum', 'cafe_owner', 'throttle:300,1'])->prefix('/v1/owner')->group(function (): void {
    Route::get('/cafes/{cafeId}/visit-qr', [VisitController::class, 'visitQr'])->whereUuid('cafeId');
    Route::post('/cafes/{cafeId}/visit-qr', [VisitController::class, 'createVisitQr'])->whereUuid('cafeId');
    Route::get('/cafes/{cafeId}/tables', [QrMenuController::class, 'tables'])->whereUuid('cafeId');
    Route::post('/cafes/{cafeId}/tables', [QrMenuController::class, 'createTable'])->whereUuid('cafeId');
    Route::patch('/cafes/{cafeId}/tables/{qrToken}', [QrMenuController::class, 'updateTable'])->whereUuid('cafeId')->where('qrToken', '[a-f0-9]{32}');
    Route::get('/cafes/{cafeId}/order-settings', [QrMenuController::class, 'orderSettings'])->whereUuid('cafeId');
    Route::put('/cafes/{cafeId}/order-settings', [QrMenuController::class, 'updateOrderSettings'])->whereUuid('cafeId');
    Route::get('/dashboard', [OwnerPanelController::class, 'dashboard']);
    Route::get('/cafes/export', [OwnerPanelController::class, 'export']);
    Route::get('/me', [OwnerPanelController::class, 'profile']);
    Route::patch('/me', [OwnerPanelController::class, 'updateProfile']);
    Route::get('/reviews', [OwnerPanelController::class, 'reviews']);
    Route::post('/reviews/{reviewPublicId}/reply', [OwnerPanelController::class, 'reply'])->whereUuid('reviewPublicId');
    Route::post('/reviews/{reviewPublicId}/reports', [OwnerPanelController::class, 'reportReview'])->whereUuid('reviewPublicId');
    Route::get('/cafes/{cafeId}/tags', [OwnerPanelController::class, 'tags'])->whereUuid('cafeId');
    Route::delete('/menu/{menuPublicId}', [OwnerPanelController::class, 'deleteMenu'])->whereUuid('menuPublicId');
    Route::put('/cafes/{cafeId}/tags', [OwnerPanelController::class, 'updateTags'])->whereUuid('cafeId');
    Route::put('/cafes/{cafeId}/visibility', [OwnerPanelController::class, 'visibility'])->whereUuid('cafeId');
    Route::get('/cafes/{cafeId}/orders', [OwnerOrderController::class, 'index'])->whereUuid('cafeId');
    Route::get('/orders', [OwnerOrderController::class, 'ownerIndex']);
    Route::patch('/orders/{publicId}/status', [OwnerOrderController::class, 'updateStatus'])->whereUuid('publicId');
    Route::get('/dashboard/summary', [OwnerOrderController::class, 'dashboard']);
    Route::get('/cafes/{cafeId}/beans', [BeanController::class, 'cafeInventory'])->whereUuid('cafeId');
    Route::post('/cafes/{cafeId}/beans', [BeanController::class, 'ownerCreate'])->whereUuid('cafeId');
    Route::put('/cafes/{cafeId}/beans', [BeanController::class, 'updateCafeInventory'])->whereUuid('cafeId');
    Route::post('/bean-options/{type}', [BeanController::class, 'createOwnerMasterOption'])->where('type', 'processes|roast-levels|flavor-notes');
    Route::get('/cafes/{cafeId}/vouchers', [OwnerVoucherController::class, 'index'])->whereNumber('cafeId');
    Route::post('/cafes/{cafeId}/vouchers', [OwnerVoucherController::class, 'store'])->whereNumber('cafeId');
    Route::patch('/vouchers/{voucherId}', [OwnerVoucherController::class, 'update'])->whereNumber('voucherId');
    Route::post('/voucher-redemptions/verify', [OwnerVoucherController::class, 'verify']);
    Route::post('/voucher-redemptions/{redemptionId}/use', [OwnerVoucherController::class, 'use'])->whereNumber('redemptionId');
    Route::prefix('cafes')->group(function (): void {
        Route::get('/', [CafeManagementController::class, 'ownerIndex']);
        Route::post('/', [CafeManagementController::class, 'ownerCreate']);
        Route::get('/{publicId}', [CafeManagementController::class, 'ownerShow'])->whereUuid('publicId');
        Route::patch('/{publicId}', [CafeManagementController::class, 'ownerUpdate'])->whereUuid('publicId');
        Route::put('/{publicId}/accepts-orders', [CafeManagementController::class, 'setAcceptsOrders'])->whereUuid('publicId');
        Route::get('/{publicId}/menu', [CafeMenuManagementController::class, 'index'])->whereUuid('publicId');
        Route::post('/{publicId}/menu', [CafeMenuManagementController::class, 'store'])->whereUuid('publicId');
    });
    Route::prefix('menu')->group(function (): void {
        Route::patch('/{publicId}', [CafeMenuManagementController::class, 'update'])->whereUuid('publicId');
        Route::delete('/{publicId}', [CafeMenuManagementController::class, 'destroy'])->whereUuid('publicId');
        Route::patch('/{publicId}/availability', [CafeMenuManagementController::class, 'setAvailability'])->whereUuid('publicId');
    });
});
Route::middleware(['auth:sanctum', 'admin', 'throttle:300,1'])->prefix('/v1/admin')->group(function (): void {
    Route::get('/activity', [AdminPanelController::class, 'activity']);
    Route::get('/dashboard', [AdminReviewController::class, 'dashboardSummary']);
    Route::get('/moderation-terms', [AdminPanelController::class, 'moderationTerms']);
    Route::post('/moderation-terms', [AdminPanelController::class, 'createModerationTerm']);
    Route::patch('/moderation-terms/{id}', [AdminPanelController::class, 'updateModerationTerm'])->whereNumber('id');
    Route::get('/reco/models', [AdminRecommendationController::class, 'models']);
    Route::patch('/reco/models/{id}', [AdminRecommendationController::class, 'updateModel'])->whereNumber('id');
    Route::get('/reco/metrics', [AdminRecommendationController::class, 'metrics']);
    Route::post('/reco/recompute', [AdminRecommendationController::class, 'recompute'])->middleware('throttle:2,60');
    Route::get('/beans', [BeanController::class, 'adminIndex']);
    Route::post('/beans', [BeanController::class, 'adminCreate']);
    Route::patch('/beans/{publicId}', [BeanController::class, 'adminUpdate'])->whereUuid('publicId');
    Route::get('/point-rules', [AdminOperationsController::class, 'pointRules']);
    Route::patch('/point-rules', [AdminOperationsController::class, 'updatePointRules']);
    Route::get('/audit-logs', [AdminOperationsController::class, 'auditLogs']);
    Route::get('/settings', [AdminOperationsController::class, 'settings']);
    Route::patch('/settings', [AdminOperationsController::class, 'updateSettings']);
    Route::get('/users', [AdminOperationsController::class, 'users']);
    Route::patch('/users/{id}', [AdminOperationsController::class, 'updateUser'])->whereNumber('id');
    Route::get('/cafes', [CafeManagementController::class, 'adminIndex']);
    Route::get('/cafes/{publicId}', [CafeManagementController::class, 'adminShow'])->whereUuid('publicId');
    Route::post('/cafes/{publicId}/verify', [CafeManagementController::class, 'verify'])->whereUuid('publicId');
    Route::post('/cafes/{publicId}/archive', [CafeManagementController::class, 'archive'])->whereUuid('publicId');
    Route::post('/cafes', [CafeManagementController::class, 'adminCreate']);
    Route::patch('/cafes/{publicId}', [CafeManagementController::class, 'adminEdit'])->whereUuid('publicId');
    Route::put('/featured-cafes/{id}', [CafeManagementController::class, 'setFeatured'])->whereNumber('id');
    Route::delete('/featured-cafes/{id}', [CafeManagementController::class, 'deleteFeatured'])->whereNumber('id');
    Route::get('/partnership-requests', [PartnershipController::class, 'index']);
    Route::post('/partnership-requests/{publicId}/approve', [PartnershipController::class, 'approve'])->whereUuid('publicId');
    Route::post('/partnership-requests/{publicId}/reject', [PartnershipController::class, 'reject'])->whereUuid('publicId');
    Route::patch('/partnership-requests/{publicId}', [PartnershipController::class, 'update'])->whereUuid('publicId');
    Route::get('/reviews', [AdminReviewController::class, 'index']);
    Route::patch('/reviews/{publicId}/moderate', [AdminReviewController::class, 'moderate'])->whereUuid('publicId');
    Route::post('/reviews/bulk-moderate', [AdminReviewController::class, 'bulkModerate']);
    Route::patch('/reviews/{publicId}/feature', [AdminReviewController::class, 'toggleFeature'])->whereUuid('publicId');
    Route::get('/reports', [AdminReviewController::class, 'reportsIndex']);
    Route::patch('/reports/{id}', [AdminReviewController::class, 'handleReport'])->whereNumber('id');
    Route::get('/dashboard/summary', [AdminReviewController::class, 'dashboardSummary']);
});

Route::get('/v1/master/{type}', [BeanController::class, 'master'])
    ->whereIn('type', ['bean-processes', 'flavor-notes', 'price-tiers', 'cafe-tags'])
    ->middleware('throttle:120,1');
Route::get('/v1/beans', [BeanController::class, 'catalog'])->middleware('throttle:120,1');
