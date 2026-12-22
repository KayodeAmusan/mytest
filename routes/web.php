<?php

use App\Http\Controllers\Web\AccessRequestController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\GuardianConsentController;
use App\Http\Controllers\Web\IntegrationSettingsController;
use App\Http\Controllers\Web\OperatorAuthController;
use App\Http\Controllers\Web\PaymentSettingsController;
use App\Http\Controllers\Web\PracticeController;
use App\Http\Controllers\Web\PublicCheckoutController;
use App\Http\Controllers\Web\PublicWebAuthController;
use App\Http\Controllers\Web\SchoolLaunchController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/content-standards', 'content-standards')->name('content-standards');
Route::get('/sitemap.xml', function () {
    $updated = now()->toDateString();
    $base = rtrim(config('app.url'), '/');
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'
        .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
        ."<url><loc>{$base}/</loc><lastmod>{$updated}</lastmod><changefreq>weekly</changefreq><priority>1.0</priority></url>"
        ."<url><loc>{$base}/privacy</loc><lastmod>{$updated}</lastmod><changefreq>monthly</changefreq><priority>0.4</priority></url>"
        ."<url><loc>{$base}/content-standards</loc><lastmod>{$updated}</lastmod><changefreq>monthly</changefreq><priority>0.5</priority></url>"
        .'</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');
Route::get('/school/launch', SchoolLaunchController::class)->middleware('throttle:30,1')->name('school.launch');
Route::get('/operator/login', [OperatorAuthController::class, 'show'])->name('operator.login');
Route::post('/operator/login', [OperatorAuthController::class, 'login'])->middleware('throttle:5,1')->name('operator.login.submit');
Route::view('/payment/callback', 'public.payment-callback')->name('payment.callback');

Route::middleware('hub.web')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'redirect'])->name('dashboard');

    Route::middleware('hub.web.role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'student'])->name('dashboard');
        Route::get('/access/request', [DashboardController::class, 'accessRequest'])->name('access.request');
        Route::post('/access/request', [AccessRequestController::class, 'store'])
            ->middleware('throttle:10,1')->name('access.store');
        Route::get('/practice/new', [DashboardController::class, 'practice'])->name('practice.new');
        Route::post('/practice', [PracticeController::class, 'store'])->middleware('throttle:10,1')->name('practice.store');
        Route::get('/practice/{practiceSession:public_id}', [PracticeController::class, 'show'])->name('practice.show');
        Route::post('/practice/{practiceSession:public_id}/submit', [PracticeController::class, 'submit'])
            ->middleware('throttle:10,1')->name('practice.submit');
        Route::get('/history', [DashboardController::class, 'history'])->name('history');
        Route::get('/results/{practiceSession:public_id}', [DashboardController::class, 'result'])
            ->name('results.show');
        Route::post('/subscribe', PublicCheckoutController::class)->middleware('throttle:5,1')->name('subscribe');
    });

    Route::get('/parent/dashboard', [DashboardController::class, 'parent'])
        ->middleware('hub.web.role:parent')->name('parent.dashboard');
    Route::get('/teacher/analytics', [DashboardController::class, 'teacher'])
        ->middleware('hub.web.role:teacher')->name('teacher.analytics');

    Route::middleware('hub.web.role:teacher,admin,school_admin')->prefix('school')->name('school.')->group(function () {
        Route::get('/access-requests', [DashboardController::class, 'schoolRequests'])->name('access-requests');
        Route::post('/access-requests/{accessRequest:public_id}/{action}', [AccessRequestController::class, 'decide'])
            ->whereIn('action', ['approve', 'reject'])->middleware('throttle:30,1')->name('access-requests.decide');
    });
    Route::get('/school/billing', [DashboardController::class, 'schoolBilling'])
        ->middleware('hub.web.role:admin,school_admin')->name('school.billing');

    Route::middleware('hub.web.role:auracle_admin')->prefix('operator')->name('operator.')->group(function () {
        Route::get('/', [DashboardController::class, 'operator'])->name('dashboard');
        Route::get('/pricing', [DashboardController::class, 'pricing'])->name('pricing');
        Route::get('/payments', [PaymentSettingsController::class, 'edit'])->name('payments.edit');
        Route::put('/payments', [PaymentSettingsController::class, 'update'])->name('payments.update');
        Route::get('/integrations', [IntegrationSettingsController::class, 'edit'])->name('integrations.edit');
        Route::put('/integrations/flutterwave', [IntegrationSettingsController::class, 'updateFlutterwave'])->name('integrations.flutterwave');
        Route::put('/integrations/aloc', [IntegrationSettingsController::class, 'updateAloc'])->name('integrations.aloc');
        Route::post('/logout', [OperatorAuthController::class, 'logout'])->name('logout');
    });
});

Route::get('/register', [PublicWebAuthController::class, 'showRegister'])->name('public.register');
Route::post('/register', [PublicWebAuthController::class, 'register'])->middleware('throttle:5,1')->name('public.register.submit');
Route::get('/login', [PublicWebAuthController::class, 'showLogin'])->name('public.login');
Route::post('/login', [PublicWebAuthController::class, 'login'])->middleware('throttle:10,1')->name('public.login.submit');
Route::get('/guardian-consent/{token}', [GuardianConsentController::class, 'show'])
    ->middleware('throttle:30,1')->name('guardian.consent');
Route::post('/guardian-consent/{token}', [GuardianConsentController::class, 'decide'])
    ->middleware('throttle:10,1')->name('guardian.consent.decide');
