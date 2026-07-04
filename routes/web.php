<?php

use App\Http\Controllers\PublicCmsController;
use App\Http\Controllers\PublicOrderRequestController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicWorkerApplicationController;
use App\Http\Controllers\WorkerApplicantPortalController;
use App\Http\Controllers\PublicWorkerInvitationController;
use App\Http\Controllers\WorkerCockpitController;
use App\Http\Controllers\WorkerShoppingController;
use App\Http\Controllers\AdminLiveOperationsMapDataController;
use App\Http\Controllers\AdminWorkerDocumentDownloadController;
use App\Http\Controllers\AccountSupportController;
use App\Http\Controllers\WorkerSupportController;
use App\Http\Controllers\AdminSupportActivityController;
use App\Http\Controllers\AdminSupportAttachmentDownloadController;
use App\Http\Controllers\AccountBillingController;
use App\Http\Controllers\AccountDashboardController;
use App\Http\Controllers\AccountOrderController;
use App\Http\Controllers\AccountManualQuoteController;
use App\Http\Controllers\AccountManualQuotePaymentController;
use App\Http\Controllers\OrderCompletionController;
use App\Http\Controllers\ThemePaletteController;
use App\Http\Controllers\WorkerPayoutProfileController;
use App\Http\Controllers\WorkerPayoutReviewController;
use App\Http\Controllers\WorkerPayoutEvidenceController;
use App\Http\Controllers\AdminSecurityAuditExportDownloadController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PublicSitePreviewController;

Route::pattern('order', '[0-9]+');
Route::post('/locale', LocaleController::class)->name('locale.update');

Route::get('/', function () {
    return view('public.home');
});

Route::get('/legal/terms', fn() => view('public.legal.terms'))->name('public.legal.terms');
Route::get('/legal/privacy', fn() => view('public.legal.privacy'))->name('public.legal.privacy');
Route::get('/services/delivery', [PublicOrderRequestController::class, 'deliveryCategory'])->name('public.categories.delivery');
Route::redirect('/category/delivery', '/services/delivery', 301);

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/public-site-preview/{page}', PublicSitePreviewController::class)->name('admin.public-site-preview');
});
Route::get('/p/{slug}', [PublicCmsController::class, 'page'])->name('public.cms.page');
Route::get('/services', [PublicCmsController::class, 'servicesIndex'])->name('public.services.index');
Route::get('/services/social-help', fn () => view('public.social'))->name('public.social');
Route::get('/classifieds', [PublicCmsController::class, 'unavailableCategory'])->name('public.classifieds-landing');
Route::get('/services/food', [PublicCmsController::class, 'unavailableCategory'])->name('public.food');
Route::get('/services/tow', [PublicCmsController::class, 'unavailableCategory'])->name('public.tow');
Route::get('/services/personal-task', [PublicCmsController::class, 'personalTaskCategory'])->name('public.personal-task');
Route::get('/services/moving', [PublicCmsController::class, 'movingCategory'])->name('public.moving');
Route::get('/services/eco', [PublicCmsController::class, 'unavailableCategory'])->name('public.eco');
Route::get('/services/it', fn () => view('public.wash'))->name('public.wash');
Route::get('/services/{serviceSlug}', [PublicCmsController::class, 'servicePage'])->name('public.cms.service-page');
Route::get('/services/{serviceSlug}/request', [PublicOrderRequestController::class, 'create'])->name('public.orders.request');
Route::post('/services/{serviceSlug}/request', [PublicOrderRequestController::class, 'store'])->name('public.orders.store');
Route::get('/orders/{orderNumber}/payment', [App\Http\Controllers\Public\OrderPaymentController::class, 'show'])->name('public.orders.payment');
Route::get('/orders/{orderNumber}/status', [App\Http\Controllers\Public\OrderStatusController::class, 'show'])->name('public.orders.status');
Route::post('/orders/{orderNumber}/payment/contact', [App\Http\Controllers\Public\OrderPaymentController::class, 'saveContact'])->name('public.orders.payment.contact');
Route::post('/orders/{orderNumber}/payment/status', [App\Http\Controllers\Public\OrderPaymentController::class, 'updateStatus'])->name('public.orders.payment.status');
Route::get('/order-requests/{orderNumber}/received', [PublicOrderRequestController::class, 'confirmation'])->name('public.orders.confirmation');
Route::get('/become-worker', [PublicWorkerApplicationController::class, 'create'])->name('public.workers.apply');
Route::post('/become-worker', [PublicWorkerApplicationController::class, 'store'])->name('public.workers.store');
Route::get('/become-worker/received', [PublicWorkerApplicationController::class, 'received'])->name('public.workers.received');
Route::get('/worker-invitations/received', [PublicWorkerInvitationController::class, 'received'])->name('public.worker-invitations.received');
Route::get('/worker-invitations/{token}', [PublicWorkerInvitationController::class, 'show'])->name('public.worker-invitations.show');
Route::post('/worker-invitations/{token}', [PublicWorkerInvitationController::class, 'store'])->name('public.worker-invitations.store');

Route::get('/worker', fn () => redirect()->route('worker.dashboard'))->name('worker.entry');


Route::middleware('auth')->prefix('worker/applicant')->name('worker.applicant.')->group(function () {
    Route::get('/dashboard', [WorkerApplicantPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/documents', [WorkerApplicantPortalController::class, 'documents'])->name('documents');
    Route::post('/documents/{workerDocument}/upload', [WorkerApplicantPortalController::class, 'uploadDocument'])->whereNumber('workerDocument')->name('documents.upload');
    Route::get('/terms', [WorkerApplicantPortalController::class, 'terms'])->name('terms');
    Route::post('/terms', [WorkerApplicantPortalController::class, 'acceptTerms'])->name('terms.accept');
    Route::get('/status', [WorkerApplicantPortalController::class, 'status'])->name('status');
});

Route::middleware(['auth', 'approved.worker'])->prefix('worker')->name('worker.')->group(function () {
    Route::get('/dashboard', [WorkerCockpitController::class, 'dashboard'])->name('dashboard');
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

    // D1 — Worker Shopping Session
    Route::get('/orders/{order}/shopping', [WorkerShoppingController::class, 'session'])->name('shopping.session');
    Route::post('/orders/{order}/shopping/scan', [WorkerShoppingController::class, 'scan'])->name('shopping.scan');
    Route::post('/orders/{order}/shopping/items/{item}', [WorkerShoppingController::class, 'updateItem'])->name('shopping.update-item');
    Route::post('/orders/{order}/shopping/complete', [WorkerShoppingController::class, 'complete'])->name('shopping.complete');

    Route::post('/location-pings', [WorkerCockpitController::class, 'location'])->name('location-pings.store');
    Route::get('/payout-profile', [WorkerPayoutProfileController::class, 'show'])->name('payout-profile.show');
    Route::post('/payout-profile', [WorkerPayoutProfileController::class, 'update'])->name('payout-profile.update');
    Route::post('/payout-profile/submit', [WorkerPayoutProfileController::class, 'submit'])->name('payout-profile.submit');
    Route::get('/payout-reviews', [WorkerPayoutReviewController::class, 'index'])->name('payout-reviews.index');
    Route::post('/payout-reviews/{type}/submit', [WorkerPayoutReviewController::class, 'submit'])->whereIn('type',['identity','tax','payout_compliance'])->name('payout-reviews.submit');
    Route::post('/payout-reviews/{review}/evidence', [WorkerPayoutEvidenceController::class, 'upload'])->name('payout-reviews.evidence.upload');
    Route::get('/payout-reviews/evidence/{evidence}/download', [WorkerPayoutEvidenceController::class, 'download'])->name('payout-reviews.evidence.download');
        // Worker notifications
    Route::get('/notifications', [\App\Http\Controllers\WorkerNotificationsController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [\App\Http\Controllers\WorkerNotificationsController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\WorkerNotificationsController::class, 'markRead'])->name('notifications.read');
    // Worker profile
    Route::get('/profile', [\App\Http\Controllers\WorkerProfileController::class, 'index'])->name('profile.index');
    Route::patch('/profile', [\App\Http\Controllers\WorkerProfileController::class, 'update'])->name('profile.update');
    // Worker schedule
    Route::get('/schedule', [\App\Http\Controllers\WorkerScheduleController::class, 'index'])->name('schedule.index');
    // Worker finances
    Route::get('/wallet', [\App\Http\Controllers\WorkerWalletController::class, 'index'])->name('wallet.index');
    Route::get('/support', [WorkerSupportController::class, 'index'])->name('support.index');
    Route::get('/support/{ticket}', [WorkerSupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply', [WorkerSupportController::class, 'reply'])->name('support.reply');
})->whereNumber('order');

Route::get('/account', AccountDashboardController::class)->middleware('auth')->name('account.dashboard');
Route::redirect('/account/dashboard', '/account')->middleware('auth')->name('account.dashboard.redirect');
Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
    Route::get('/orders', [AccountOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [AccountOrderController::class, 'show'])->whereNumber('order')->name('orders.show');
    Route::get('/billing', [AccountBillingController::class, 'index'])->name('billing.index');
    Route::get('/billing/documents/{billingDocument}', [AccountBillingController::class, 'show'])->whereNumber('billingDocument')->name('billing.documents.show');
    Route::get('/support', [AccountSupportController::class, 'index'])->name('support.index');
    Route::get('/support/create', [AccountSupportController::class, 'create'])->name('support.create');
    Route::post('/support', [AccountSupportController::class, 'store'])->name('support.store');
    Route::get('/support/{ticket}', [AccountSupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply', [AccountSupportController::class, 'reply'])->name('support.reply');
    Route::post('/completion-proofs/{proof}/accept', [OrderCompletionController::class, 'accept'])->whereNumber('proof')->name('completion-proofs.accept');
    Route::post('/completion-proofs/{proof}/dispute', [OrderCompletionController::class, 'dispute'])->whereNumber('proof')->name('completion-proofs.dispute');
    // Customer GPS tracking endpoint
    Route::get('/orders/{order}/location', [AccountOrderController::class, 'location'])->whereNumber('order')->name('orders.location');
    Route::post('/orders/{order}/manual-quote/accept', [AccountManualQuoteController::class, 'accept'])->whereNumber('order')->name('orders.manual-quote.accept');
    Route::post('/orders/{order}/manual-quote/decline', [AccountManualQuoteController::class, 'decline'])->whereNumber('order')->name('orders.manual-quote.decline');
    Route::get('/orders/{order}/manual-quote/payment', [AccountManualQuotePaymentController::class, 'show'])->whereNumber('order')->name('orders.manual-quote.payment.show');
    Route::post('/orders/{order}/manual-quote/payment/reserve', [AccountManualQuotePaymentController::class, 'reserve'])->whereNumber('order')->name('orders.manual-quote.payment.reserve');
    Route::post('/orders/{order}/manual-quote/payment/verify', [AccountManualQuotePaymentController::class, 'verify'])->whereNumber('order')->name('orders.manual-quote.payment.verify');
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

Route::get('/admin/support-activity', AdminSupportActivityController::class)
    ->middleware('auth')
    ->name('admin.support.activity');
Route::redirect('/admin/support', '/admin/support-center')->middleware('auth')->name('admin.support.redirect');
Route::get('/admin/support-attachments/{media}/download', AdminSupportAttachmentDownloadController::class)
    ->middleware('auth')->whereNumber('media')->name('admin.support.attachments.download');
Route::get('/admin/security-audit-exports/{export}/download', AdminSecurityAuditExportDownloadController::class)
    ->middleware('auth')->whereNumber('export')->name('admin.security-audit-exports.download');
