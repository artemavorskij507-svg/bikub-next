<?php

use App\Http\Controllers\PublicCmsController;
use App\Http\Controllers\PublicOrderRequestController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicWorkerApplicationController;
use App\Http\Controllers\WorkerApplicantPortalController;
use App\Http\Controllers\PublicWorkerInvitationController;
use App\Http\Controllers\WorkerCockpitController;
use App\Http\Controllers\AdminLiveOperationsMapDataController;
use App\Http\Controllers\AdminWorkerDocumentDownloadController;
use App\Http\Controllers\AdminWorkerDocumentPreviewController;
use App\Http\Controllers\AccountSupportController;
use App\Http\Controllers\WorkerSupportController;
use App\Http\Controllers\AdminSupportActivityController;
use App\Http\Controllers\AdminSupportAttachmentDownloadController;
use App\Http\Controllers\AccountBillingController;
use App\Http\Controllers\AccountProfileController;
use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\AccountSecurityController;
use App\Http\Controllers\AccountNotificationController;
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
use App\Http\Controllers\LocaleController;

Route::pattern('order', '[0-9]+');
Route::post('/locale', LocaleController::class)->name('locale.update');

Route::get('/', function () {
    return view('public.home');
});

Route::get('/services/delivery', [PublicCmsController::class, 'deliveryCategory'])->name('public.categories.delivery');
Route::get('/services/personal-task', [PublicCmsController::class, 'personalTaskCategory'])->name('public.personal-task');
Route::get('/services/moving', [PublicCmsController::class, 'movingCategory'])->name('public.moving');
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
    Route::redirect('/notifications', '/worker/dashboard')->name('notifications.index');
    Route::redirect('/wallet', '/worker/payout-profile')->name('wallet.index');
    Route::redirect('/profile', '/worker/dashboard')->name('profile.index');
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

Route::get('/account', AccountDashboardController::class)->middleware('auth')->name('account.dashboard');
Route::redirect('/account/dashboard', '/account')->middleware('auth')->name('account.dashboard.redirect');
Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
    Route::get('/orders', [AccountOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [AccountOrderController::class, 'show'])->whereNumber('order')->name('orders.show');
    Route::get('/orders/{order}/location', [AccountOrderController::class, 'location'])->whereNumber('order')->name('orders.location');
    Route::post('/orders/{order}/manual-quote/accept', [AccountManualQuoteController::class, 'accept'])->whereNumber('order')->name('orders.manual-quote.accept');
    Route::post('/orders/{order}/manual-quote/decline', [AccountManualQuoteController::class, 'decline'])->whereNumber('order')->name('orders.manual-quote.decline');
    // Manual quote payment reservation — account-gated, not public orderNumber
    Route::get('/orders/{order}/manual-quote/payment', [AccountManualQuotePaymentController::class, 'show'])->whereNumber('order')->name('orders.manual-quote.payment.show');
    Route::post('/orders/{order}/manual-quote/payment/reserve', [AccountManualQuotePaymentController::class, 'reserve'])->whereNumber('order')->name('orders.manual-quote.payment.reserve');
    Route::post('/orders/{order}/manual-quote/payment/verify', [AccountManualQuotePaymentController::class, 'verifyStatus'])->whereNumber('order')->name('orders.manual-quote.payment.verify');
    Route::get('/billing', [AccountBillingController::class, 'index'])->name('billing.index');
    Route::get('/billing/documents/{billingDocument}', [AccountBillingController::class, 'show'])->whereNumber('billingDocument')->name('billing.documents.show');
    Route::get('/support', [AccountSupportController::class, 'index'])->name('support.index');
    Route::get('/support/create', [AccountSupportController::class, 'create'])->name('support.create');
    Route::post('/support', [AccountSupportController::class, 'store'])->name('support.store');
    Route::get('/support/{ticket}', [AccountSupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply', [AccountSupportController::class, 'reply'])->name('support.reply');
    Route::get("/profile", [AccountProfileController::class, "index"])->name("profile.index");
    Route::patch("/profile", [AccountProfileController::class, "update"])->middleware('throttle:10,1')->name("profile.update");
    Route::get("/settings", [AccountSettingsController::class, "index"])->name("settings.index");
    Route::get("/security", [AccountSecurityController::class, "index"])->name("security.index");
    Route::put("/security/password", [AccountSecurityController::class, "updatePassword"])->middleware('throttle:5,1')->name("security.password.update");
    Route::get("/notifications", [AccountNotificationController::class, "index"])->name("notifications.index");
    Route::get('/rewards', \App\Http\Controllers\AccountRewardsController::class)->name('rewards.index');
    Route::get('/rewards/referrals', [\App\Http\Controllers\AccountRewardsReferralsController::class, 'index'])->name('rewards.referrals');
    Route::get('/rewards/loyalty', [\App\Http\Controllers\AccountRewardsLoyaltyController::class, 'index'])->name('rewards.loyalty');
    Route::get('/rewards/coupons', [\App\Http\Controllers\AccountRewardsCouponsController::class, 'index'])->name('rewards.coupons');
    Route::get('/rewards/benefits', [\App\Http\Controllers\AccountRewardsBenefitsController::class, 'index'])->name('rewards.benefits');
    Route::post('/rewards/benefits/reserve', [\App\Http\Controllers\AccountRewardsBenefitsController::class, 'reserve'])->name('rewards.benefits.reserve');


    Route::post("/notifications/{notification}/read", [AccountNotificationController::class, "markRead"])->name("notifications.read");
    Route::post('/completion-proofs/{proof}/accept', [OrderCompletionController::class, 'accept'])->whereNumber('proof')->name('completion-proofs.accept');
    Route::post('/completion-proofs/{proof}/dispute', [OrderCompletionController::class, 'dispute'])->whereNumber('proof')->name('completion-proofs.dispute');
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
Route::get('/admin/security-audit-exports/{export}/download', AdminSecurityAuditExportDownloadController::class)
    ->middleware('auth')->whereNumber('export')->name('admin.security-audit-exports.download');
