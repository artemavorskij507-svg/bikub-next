<?php

use App\Http\Controllers\PublicCmsController;
use App\Http\Controllers\PublicOrderRequestController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicWorkerApplicationController;
use App\Http\Controllers\WorkerApplicantPortalController;
use App\Http\Controllers\PublicWorkerInvitationController;
use App\Http\Controllers\WorkerCockpitController;
use App\Http\Controllers\WorkerShoppingController;
use App\Http\Controllers\WorkerNotificationsController;
use App\Http\Controllers\WorkerProfileController;
use App\Http\Controllers\WorkerScheduleController;
use App\Http\Controllers\WorkerWalletController;
use App\Http\Controllers\AdminLiveOperationsMapDataController;
use App\Http\Controllers\AdminWorkerDocumentDownloadController;
use App\Http\Controllers\AdminWorkerDocumentPreviewController;
use App\Http\Controllers\AccountSupportController;
use App\Http\Controllers\WorkerSupportController;
use App\Http\Controllers\AdminSupportActivityController;
use App\Http\Controllers\AdminSupportAttachmentDownloadController;
use App\Http\Controllers\AdminOrderProofMediaController;
use App\Http\Controllers\AdminBillingDocumentMediaController;
use App\Http\Controllers\AccountBillingController;
use App\Http\Controllers\AccountProfileController;
use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\AccountSecurityController;
use App\Http\Controllers\AccountPushSubscriptionController;
use App\Http\Controllers\AccountSessionController;
use App\Http\Controllers\AccountNotificationController;
use App\Http\Controllers\CustomerPhoneVerificationController;
use App\Http\Controllers\CustomerEmailVerificationController;
use App\Http\Controllers\AccountDashboardController;
use App\Http\Controllers\AccountManualQuoteController;
use App\Http\Controllers\AccountManualQuotePaymentController;
use App\Http\Controllers\AccountOrderController;
use App\Http\Controllers\OrderCompletionController;
use App\Http\Controllers\ThemePaletteController;
use App\Http\Controllers\WorkerPayoutProfileController;
use App\Http\Controllers\WorkerPayoutReviewController;
use App\Http\Controllers\WorkerPayoutEvidenceController;
use App\Http\Controllers\AdminSecurityAuditExportDownloadController;
use App\Http\Controllers\CustomerOsController;
use App\Http\Controllers\LocaleController;
use Illuminate\Http\Request;

Route::pattern('order', '[0-9]+');
Route::post('/locale', LocaleController::class)->name('locale.update');

Route::get('/', function () {
    return view('public.home');
});

Route::get('/services', [PublicCmsController::class, 'servicesIndex'])->name('public.services.index');
Route::get('/services/delivery', [PublicOrderRequestController::class, 'deliveryCategory'])->name('public.categories.delivery');
Route::view('/services/personal-task', 'public.personal-task')->name('public.personal-task');
Route::get('/services/moving', [PublicCmsController::class, 'movingCategory'])->name('public.moving');
Route::get('/services/social-help', [PublicCmsController::class, 'unavailableCategory'])->name('public.social-help');
Route::get('/services/food', [PublicCmsController::class, 'unavailableCategory'])->name('public.food');
Route::get('/services/tow', [PublicCmsController::class, 'unavailableCategory'])->name('public.tow');
Route::get('/services/eco', [PublicCmsController::class, 'unavailableCategory'])->name('public.eco');
Route::get('/services/classifieds', [PublicCmsController::class, 'unavailableCategory'])->name('public.classifieds-service');
Route::get('/classifieds', [PublicCmsController::class, 'unavailableCategory'])->name('public.classifieds-landing');

Route::view('/legal/privacy', 'public.legal.privacy')->name('public.legal.privacy');
Route::view('/legal/terms', 'public.legal.terms')->name('public.legal.terms');
Route::view('/privacy/cookies', 'public.legal.cookies')->name('public.legal.cookies');

Route::get('/p/{slug}', [PublicCmsController::class, 'page'])->name('public.cms.page');
Route::get('/services/{serviceSlug}', [PublicCmsController::class, 'servicePage'])->name('public.cms.service-page');
Route::get('/services/{serviceSlug}/request', [PublicOrderRequestController::class, 'create'])->name('public.orders.request');
Route::post('/services/{serviceSlug}/request', [PublicOrderRequestController::class, 'store'])->name('public.orders.store');
Route::get('/orders/{orderNumber}/status', [App\Http\Controllers\Public\OrderStatusController::class, 'show'])->name('public.orders.status');
Route::get('/order-requests/{orderNumber}/received', [PublicOrderRequestController::class, 'confirmation'])->name('public.orders.confirmation');
Route::get('/become-worker', [PublicWorkerApplicationController::class, 'create'])->name('public.workers.apply');
Route::post('/become-worker', [PublicWorkerApplicationController::class, 'store'])->middleware('throttle:6,1')->name('public.workers.store');
Route::get('/become-worker/received', [PublicWorkerApplicationController::class, 'received'])->name('public.workers.received');
Route::get('/become-worker/status', [PublicWorkerApplicationController::class, 'statusLookup'])->name('public.workers.status-lookup');
Route::post('/become-worker/status', [PublicWorkerApplicationController::class, 'sendStatusLink'])->middleware('throttle:6,1')->name('public.workers.status-lookup.send');
Route::post('/become-worker/phone/send-code', [PublicWorkerApplicationController::class, 'sendPhoneCode'])->middleware('throttle:8,1')->name('public.workers.phone.send-code');
Route::post('/become-worker/phone/verify', [PublicWorkerApplicationController::class, 'verifyPhoneCode'])->middleware('throttle:12,1')->name('public.workers.phone.verify');
Route::get('/worker-invitations/received', [PublicWorkerInvitationController::class, 'received'])->name('public.worker-invitations.received');
Route::get('/worker-invitations/{token}', [PublicWorkerInvitationController::class, 'show'])->name('public.worker-invitations.show');
Route::post('/worker-invitations/{token}', [PublicWorkerInvitationController::class, 'store'])->name('public.worker-invitations.store');

Route::get('/email/verify-link/{id}/{hash}', CustomerEmailVerificationController::class)->middleware(['signed', 'throttle:6,1'])->name('customer.verification.verify');

Route::get('/worker', fn () => redirect()->route('worker.dashboard'))->name('worker.entry');

// Signed magic-link: proves email ownership and logs the applicant in.
// Deliberately outside auth middleware -- the signature IS the credential.
Route::get('/worker/applicant/email/verify/{application}', [WorkerApplicantPortalController::class, 'verifyEmail'])->name('worker.applicant.email.verify');

Route::middleware('auth')->prefix('worker/applicant')->name('worker.applicant.')->group(function () {
    Route::get('/dashboard', [WorkerApplicantPortalController::class, 'dashboard'])->name('dashboard');
    Route::post('/apply', [WorkerApplicantPortalController::class, 'storeApplication'])->name('apply.store');
    Route::post('/phone/send-code', [WorkerApplicantPortalController::class, 'sendPhoneCode'])->name('phone.send-code');
    Route::post('/phone/verify', [WorkerApplicantPortalController::class, 'verifyPhoneCode'])->name('phone.verify');
    Route::get('/documents', [WorkerApplicantPortalController::class, 'documents'])->name('documents');
    Route::post('/documents/{workerDocument}/upload', [WorkerApplicantPortalController::class, 'uploadDocument'])->whereNumber('workerDocument')->name('documents.upload');
    Route::get('/contract', [WorkerApplicantPortalController::class, 'contract'])->name('contract');
    Route::post('/contract/sign', [WorkerApplicantPortalController::class, 'signContract'])->name('contract.sign');
    Route::get('/contract/download', [WorkerApplicantPortalController::class, 'downloadContract'])->name('contract.download');
    Route::get('/status', [WorkerApplicantPortalController::class, 'status'])->name('status');
});

Route::middleware(['auth', 'approved.worker'])->prefix('worker')->name('worker.')->group(function () {
    Route::get('/dashboard', [WorkerCockpitController::class, 'dashboard'])->name('dashboard');
    Route::get('/notifications', [WorkerNotificationsController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [WorkerNotificationsController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [WorkerNotificationsController::class, 'markRead'])->name('notifications.read');
    Route::get('/wallet', [WorkerWalletController::class, 'index'])->name('wallet.index');
    Route::get('/profile', [WorkerProfileController::class, 'index'])->name('profile.index');
    Route::post('/profile', [WorkerProfileController::class, 'update'])->name('profile.update');
    Route::get('/schedule', [WorkerScheduleController::class, 'index'])->name('schedule.index');
    Route::get('/orders', [WorkerCockpitController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [WorkerCockpitController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/accept', [WorkerCockpitController::class, 'accept'])->name('orders.accept');
    Route::post('/orders/{order}/reject', [WorkerCockpitController::class, 'reject'])->name('orders.reject');
    Route::post('/orders/{order}/start', [WorkerCockpitController::class, 'start'])->name('orders.start');
    Route::post('/orders/{order}/arrived-pickup', [WorkerCockpitController::class, 'arrivedPickup'])->name('orders.arrived-pickup');
    Route::post('/orders/{order}/picked-up', [WorkerCockpitController::class, 'pickedUp'])->name('orders.picked-up');
    Route::post('/orders/{order}/arrived-dropoff', [WorkerCockpitController::class, 'arrivedDropoff'])->name('orders.arrived-dropoff');
    Route::post('/orders/{order}/complete', [WorkerCockpitController::class, 'complete'])->name('orders.complete');
    Route::post('/orders/{order}/completion-proof', [OrderCompletionController::class, 'submit'])->name('orders.completion-proof.submit');
    Route::get('/orders/{order}/shopping', [WorkerShoppingController::class, 'session'])->name('shopping.session');
    Route::post('/orders/{order}/shopping/scan', [WorkerShoppingController::class, 'scan'])->name('shopping.scan');
    Route::post('/orders/{order}/shopping/items/{item}', [WorkerShoppingController::class, 'updateItem'])->name('shopping.update-item');
    Route::post('/orders/{order}/shopping/complete', [WorkerShoppingController::class, 'complete'])->name('shopping.complete');
    Route::post('/presence/online', [WorkerCockpitController::class, 'online'])->name('presence.online');
    Route::post('/presence/offline', [WorkerCockpitController::class, 'offline'])->name('presence.offline');
    Route::post('/location-pings', [WorkerCockpitController::class, 'location'])->name('location-pings.store');
    Route::get('/payout-profile', [WorkerPayoutProfileController::class, 'show'])->name('payout-profile.show');
    Route::post('/payout-profile', [WorkerPayoutProfileController::class, 'update'])->name('payout-profile.update');
    Route::post('/payout-profile/submit', [WorkerPayoutProfileController::class, 'submit'])->name('payout-profile.submit');
    Route::get('/payout-reviews', [WorkerPayoutReviewController::class, 'index'])->name('payout-reviews.index');
    Route::post('/payout-reviews/{type}/submit', [WorkerPayoutReviewController::class, 'submit'])->whereIn('type',['identity','tax','payout_compliance'])->name('payout-reviews.submit');
    Route::post('/payout-reviews/{review}/evidence', [WorkerPayoutEvidenceController::class, 'upload'])->name('payout-reviews.evidence.upload');
    Route::get('/payout-reviews/evidence/{evidence}/download', [WorkerPayoutEvidenceController::class, 'download'])->name('payout-reviews.evidence.download');
    Route::get('/support', [WorkerSupportController::class, 'index'])->name('support.index');
    Route::get('/support/{ticket}', [WorkerSupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply', [WorkerSupportController::class, 'reply'])->name('support.reply');
})->whereNumber('order');

// Public referral landing (feature-flagged, no user created)
Route::get('/r/{code}', [\App\Http\Controllers\PublicReferralController::class, 'show'])->name('referral.landing');

// Public coupon redemption surface (feature-flagged)
Route::get('/coupon/redeem/{code}', [App\Http\Controllers\PublicCouponRedeemController::class, 'show'])->name('coupon.redeem');

// R2C3: POST redemption — authenticated + partner-linked only. CSRF via web, throttle against abuse.
Route::post('/coupon/redeem/{code}', [App\Http\Controllers\PublicCouponRedeemController::class, 'redeem'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('coupon.redeem.post');

// R2C4: partner coupon helper — auth + linked-partner only, manual code entry (no scanner package).
Route::middleware('auth')->prefix('partner')->name('partner.')->group(function () {
    Route::get('/coupons', [App\Http\Controllers\PartnerCouponController::class, 'hub'])->name('coupons');
    Route::post('/coupons', [App\Http\Controllers\PartnerCouponController::class, 'lookup'])->name('coupons.lookup');
});

// One authenticated Customer OS application. All GET /account UI paths resolve to this root;
// Laravel remains authoritative for API data and the mutation routes below.
Route::middleware(['auth', \App\Http\Middleware\EnsureCustomerSessionIsActive::class])->prefix('account')->name('account.')->group(function () {
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/bootstrap', [CustomerOsController::class, 'bootstrap'])->name('bootstrap');
        Route::get('/dashboard', [CustomerOsController::class, 'dashboard'])->name('dashboard');
        Route::get('/orders', [CustomerOsController::class, 'orders'])->name('orders.index');
        Route::get('/orders/{order}', [CustomerOsController::class, 'order'])->whereNumber('order')->name('orders.show');
        Route::get('/orders/{order}/tracking', [CustomerOsController::class, 'tracking'])->whereNumber('order')->name('orders.tracking');
        Route::get('/support', [CustomerOsController::class, 'support'])->name('support.index');
        Route::get('/support/{ticket}', [CustomerOsController::class, 'supportTicket'])->whereNumber('ticket')->name('support.show');
        Route::get('/billing', [CustomerOsController::class, 'billing'])->name('billing.index');
        Route::get('/documents', [CustomerOsController::class, 'documents'])->name('documents.index');
        Route::get('/finance', [CustomerOsController::class, 'finance'])->name('finance.show');
        Route::get('/payment-methods', [CustomerOsController::class, 'paymentMethods'])->name('payment-methods.index');
        Route::get('/notifications', [CustomerOsController::class, 'notifications'])->name('notifications.index');
        Route::get('/profile', [CustomerOsController::class, 'profile'])->name('profile.show');
        Route::get('/settings', [CustomerOsController::class, 'settings'])->name('settings.show');
        Route::patch('/settings', [AccountSettingsController::class, 'update'])->middleware('throttle:10,1')->name('settings.update');
        Route::get('/security', [CustomerOsController::class, 'security'])->name('security.show');
        Route::post('/push-subscriptions', [AccountPushSubscriptionController::class, 'store'])->middleware('throttle:10,1')->name('push-subscriptions.store');
        Route::delete('/push-subscriptions', [AccountPushSubscriptionController::class, 'destroy'])->middleware('throttle:10,1')->name('push-subscriptions.destroy');
        Route::post('/push-subscriptions/test', [AccountPushSubscriptionController::class, 'test'])->middleware('throttle:3,10')->name('push-subscriptions.test');
        Route::delete('/security/sessions/{session}', [AccountSessionController::class, 'destroy'])->middleware('throttle:5,1')->name('security.sessions.destroy');
        Route::delete('/security/sessions', [AccountSessionController::class, 'destroyOthers'])->middleware('throttle:5,1')->name('security.sessions.destroy-others');
        Route::get('/rewards', [CustomerOsController::class, 'rewards'])->name('rewards.show');
        Route::get('/rewards/api', [\App\Http\Controllers\AccountRewardsApiController::class, 'index'])->name('rewards.api');
        Route::get('/referrals/api', [\App\Http\Controllers\AccountRewardsApiController::class, 'index'])->name('referrals.api');
        Route::get('/coupons/api', [\App\Http\Controllers\AccountRewardsApiController::class, 'index'])->name('coupons.api');
        Route::get('/benefits/api', [\App\Http\Controllers\AccountRewardsApiController::class, 'index'])->name('benefits.api');
        Route::get('/loyalty/api', [\App\Http\Controllers\AccountRewardsApiController::class, 'index'])->name('loyalty.api');
        Route::get('/discount-cards', [\App\Http\Controllers\AccountDiscountCardController::class, 'index'])->name('discount-cards.index');
        Route::post('/discount-cards', [\App\Http\Controllers\AccountDiscountCardController::class, 'store'])->middleware('throttle:10,1')->name('discount-cards.store');
        Route::delete('/discount-cards/{card}', [\App\Http\Controllers\AccountDiscountCardController::class, 'destroy'])->middleware('throttle:10,1')->name('discount-cards.destroy');
        Route::get('/discount-cards/{card}/image', [\App\Http\Controllers\AccountDiscountCardController::class, 'image'])->name('discount-cards.image');
        Route::post('/support', [AccountSupportController::class, 'store'])->name('support.store');
        Route::post('/support/{ticket}/reply', [AccountSupportController::class, 'reply'])->whereNumber('ticket')->name('support.reply');
        Route::patch('/profile', [AccountProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
        Route::post('/profile/avatar', [\App\Http\Controllers\AccountProfileAvatarController::class, 'store'])->middleware('throttle:5,1')->name('profile.avatar.store');
        Route::get('/profile/avatar', [\App\Http\Controllers\AccountProfileAvatarController::class, 'show'])->middleware('throttle:30,1')->name('profile.avatar.show');
        Route::post('/profile/phone/request', [CustomerPhoneVerificationController::class, 'request'])->middleware('throttle:3,10')->name('profile.phone.request');
        Route::post('/profile/phone/confirm', [CustomerPhoneVerificationController::class, 'confirm'])->middleware('throttle:5,10')->name('profile.phone.confirm');
        Route::put('/security/password', [AccountSecurityController::class, 'updatePassword'])->middleware('throttle:5,1')->name('security.password.update');
        Route::post('/notifications/{notification}/read', [AccountNotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/orders/{order}/manual-quote/accept', [AccountManualQuoteController::class, 'accept'])->whereNumber('order')->name('orders.manual-quote.accept');
        Route::post('/orders/{order}/manual-quote/decline', [AccountManualQuoteController::class, 'decline'])->whereNumber('order')->name('orders.manual-quote.decline');
        Route::post('/orders/{order}/manual-quote/payment/reserve', [AccountManualQuotePaymentController::class, 'reserve'])->whereNumber('order')->name('orders.manual-quote.payment.reserve');
        Route::post('/orders/{order}/manual-quote/payment/verify', [AccountManualQuotePaymentController::class, 'verify'])->whereNumber('order')->name('orders.manual-quote.payment.verify');
        Route::post('/completion-proofs/{proof}/accept', [OrderCompletionController::class, 'accept'])->whereNumber('proof')->name('completion-proofs.accept');
        Route::post('/completion-proofs/{proof}/dispute', [OrderCompletionController::class, 'dispute'])->whereNumber('proof')->name('completion-proofs.dispute');
    });

    Route::get('/money-documents', [CustomerOsController::class, 'app'])->name('money-documents');

    Route::get('/finance', fn (Request $request) => redirect('/account/money-documents?view=overview&'.http_build_query($request->except('view'))))->name('finance.redirect');
    Route::get('/billing', fn (Request $request) => redirect('/account/money-documents?view=overview&'.http_build_query($request->except('view'))))->name('billing.redirect');
    Route::get('/documents', fn (Request $request) => redirect('/account/money-documents?view=documents&'.http_build_query($request->except('view'))))->name('documents.redirect');
    Route::get('/payment-methods', fn (Request $request) => redirect('/account/money-documents?view=methods&'.http_build_query($request->except('view'))))->name('payment-methods.redirect');

    Route::post('/orders/{order}/manual-quote/accept', [AccountManualQuoteController::class, 'accept'])->whereNumber('order')->name('orders.manual-quote.accept');
    Route::post('/orders/{order}/manual-quote/decline', [AccountManualQuoteController::class, 'decline'])->whereNumber('order')->name('orders.manual-quote.decline');
    Route::post('/orders/{order}/manual-quote/payment/reserve', [AccountManualQuotePaymentController::class, 'reserve'])->whereNumber('order')->name('orders.manual-quote.payment.reserve');
    Route::post('/orders/{order}/manual-quote/payment/verify', [AccountManualQuotePaymentController::class, 'verify'])->whereNumber('order')->name('orders.manual-quote.payment.verify');
    Route::post('/support', [AccountSupportController::class, 'store'])->name('support.store');
    Route::post('/support/{ticket}/reply', [AccountSupportController::class, 'reply'])->name('support.reply');
    Route::patch('/profile', [AccountProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
    Route::put('/security/password', [AccountSecurityController::class, 'updatePassword'])->middleware('throttle:5,1')->name('security.password.update');
    Route::post('/notifications/{notification}/read', [AccountNotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/completion-proofs/{proof}/accept', [OrderCompletionController::class, 'accept'])->whereNumber('proof')->name('completion-proofs.accept');
    Route::post('/completion-proofs/{proof}/dispute', [OrderCompletionController::class, 'dispute'])->whereNumber('proof')->name('completion-proofs.dispute');
    Route::post('/rewards/benefits/reserve', [\App\Http\Controllers\AccountRewardsBenefitsController::class, 'reserve'])->name('rewards.benefits.reserve');

    Route::get('/', [CustomerOsController::class, 'app'])->name('dashboard');
    Route::get('/{customerOsPath?}', [CustomerOsController::class, 'app'])->where('customerOsPath', '.*')->name('app');
});

Route::middleware(['auth', 'throttle:30,1'])->prefix('theme-palette')->name('theme-palette.')->group(function () {
    Route::get('/config', [ThemePaletteController::class, 'config'])->name('config');
    Route::post('/save', [ThemePaletteController::class, 'save'])->name('save');
    Route::post('/reset', [ThemePaletteController::class, 'reset'])->name('reset');
});

Route::get('/admin/live-operations-map/data', AdminLiveOperationsMapDataController::class)
    ->middleware(['auth', 'admin.operator'])
    ->name('admin.live-operations-map.data');

Route::get('/admin/worker-documents/{workerDocument}/download', AdminWorkerDocumentDownloadController::class)
    ->middleware('auth')->whereNumber('workerDocument')->name('admin.worker-documents.download');

Route::get('/admin/worker-documents/{workerDocument}/preview', AdminWorkerDocumentPreviewController::class)
    ->middleware('auth')->whereNumber('workerDocument')->name('admin.worker-documents.preview');

Route::get('/admin/support-activity', AdminSupportActivityController::class)
    ->middleware('auth')
    ->name('admin.support.activity');
Route::redirect('/admin/support', '/admin/support-center')->middleware('auth')->name('admin.support.redirect');
Route::get('/admin/support-attachments/{media}/download', AdminSupportAttachmentDownloadController::class)
    ->middleware('auth')->whereNumber('media')->name('admin.support.attachments.download');

Route::get('/admin/order-proofs/{proof}/media/{media}/download', [AdminOrderProofMediaController::class, 'download'])
    ->middleware('auth')->whereNumber('proof')->whereNumber('media')->name('admin.order-proofs.media.download');
Route::get('/admin/order-proofs/{proof}/media/{media}/preview', [AdminOrderProofMediaController::class, 'preview'])
    ->middleware('auth')->whereNumber('proof')->whereNumber('media')->name('admin.order-proofs.media.preview');
Route::get('/admin/billing-documents/{billingDocument}/download', [AdminBillingDocumentMediaController::class, 'download'])
    ->middleware('auth')->whereNumber('billingDocument')->name('admin.billing-documents.download');
Route::get('/admin/billing-documents/{billingDocument}/preview', [AdminBillingDocumentMediaController::class, 'preview'])
    ->middleware('auth')->whereNumber('billingDocument')->name('admin.billing-documents.preview');

Route::get('/admin/security-audit-exports/{export}/download', AdminSecurityAuditExportDownloadController::class)
    ->middleware('auth')->whereNumber('export')->name('admin.security-audit-exports.download');
