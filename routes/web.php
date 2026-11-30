<?php

use Illuminate\Support\Facades\Route;

Route::get('/', [\App\Http\Controllers\HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');
Route::get('/client', [\App\Http\Controllers\ClientController::class, 'index'])->name('client');
Route::get('/fb', [\App\Http\Controllers\ClientController::class, 'facebook'])->name('client.facebook');

// -----------------------------------------------
// 求人管理（掲載主向け）
// -----------------------------------------------
Route::redirect('/apply', '/jobs/create'); // 営業FAX資料用の短縮URL
Route::get('/jobs/create', [\App\Http\Controllers\JobController::class, 'create'])->name('jobs.create');
Route::get('/jobs/check-trial', [\App\Http\Controllers\JobController::class, 'checkTrial'])->name('jobs.check_trial');
Route::post('/jobs', [\App\Http\Controllers\JobController::class, 'store'])->middleware('throttle:5,60')->name('jobs.store');
Route::get('/jobs/verify-sent', [\App\Http\Controllers\JobController::class, 'verifySent'])->name('jobs.verify_sent');
Route::get('/jobs/verify/{verificationToken}', [\App\Http\Controllers\JobVerificationController::class, 'verify'])->name('jobs.verify');
Route::get('/jobs/duplicate', [\App\Http\Controllers\JobController::class, 'duplicate'])->name('jobs.duplicate');
Route::get('/jobs/resend', [\App\Http\Controllers\JobResendController::class, 'show'])->name('jobs.resend.show');
Route::post('/jobs/resend', [\App\Http\Controllers\JobResendController::class, 'resend'])->middleware('throttle:5,60')->name('jobs.resend');
// -----------------------------------------------
// SEOページ（求職者向け求人一覧）
// -----------------------------------------------
Route::get('/jobs/okinawa', [\App\Http\Controllers\SeoJobController::class, 'index'])->name('seo.jobs.okinawa');
Route::get('/jobs/okinawa/{slug}', [\App\Http\Controllers\SeoJobController::class, 'area'])->name('seo.jobs.area');
// 沖縄全体×職種(例: 沖縄の児童指導員の求人)。下の「市町村×職種」より先に置く(shokushu を市町村名として扱わないため)
Route::get('/jobs/okinawa/shokushu/{jobTypeSlug}', [\App\Http\Controllers\SeoJobController::class, 'jobType'])->name('seo.jobs.jobtype');
Route::get('/jobs/okinawa/{areaSlug}/{jobTypeSlug}', [\App\Http\Controllers\SeoJobController::class, 'areaJobType'])->name('seo.jobs.area_jobtype');

// -----------------------------------------------
// ハローワーク求人ページ
// -----------------------------------------------
Route::get('/hellowork', [\App\Http\Controllers\HelloworkJobController::class, 'index'])->name('hellowork.index');

// -----------------------------------------------
// コンテンツSEO記事
// -----------------------------------------------
Route::get('/articles', [\App\Http\Controllers\ContentArticleController::class, 'index'])->name('articles.index');
Route::get('/articles/{slug}', [\App\Http\Controllers\ContentArticleController::class, 'show'])->name('articles.show');

Route::get('/jobs/{token}', [\App\Http\Controllers\JobController::class, 'manage'])->name('jobs.manage');
Route::put('/jobs/{token}', [\App\Http\Controllers\JobController::class, 'update'])->name('jobs.update');
Route::post('/jobs/{token}/continue', [\App\Http\Controllers\JobController::class, 'continue'])->name('jobs.continue');
Route::patch('/jobs/{token}/close', [\App\Http\Controllers\JobController::class, 'close'])->name('jobs.close');
Route::patch('/jobs/{token}/reopen', [\App\Http\Controllers\JobController::class, 'reopen'])->name('jobs.reopen');
Route::patch('/jobs/{token}/notifications', [\App\Http\Controllers\JobController::class, 'updateNotifications'])->name('jobs.notifications');
Route::patch('/jobs/{token}/plan', [\App\Http\Controllers\JobController::class, 'updatePlan'])->name('jobs.plan');
Route::patch('/jobs/{token}/screener', [\App\Http\Controllers\JobController::class, 'updateScreener'])->name('jobs.screener');
Route::delete('/jobs/{token}', [\App\Http\Controllers\JobController::class, 'destroy'])->name('jobs.destroy');
Route::get('/jobs/{token}/disputes/{application}', [\App\Http\Controllers\DisputeController::class, 'create'])->name('disputes.create');
Route::post('/jobs/{token}/disputes/{application}', [\App\Http\Controllers\DisputeController::class, 'store'])->name('disputes.store')->middleware('throttle:10,60');

// -----------------------------------------------
// LINE 応募エントリー（検索条件付きでLINEに遷移）
// -----------------------------------------------
Route::get('/line-entry/{token}', [\App\Http\Controllers\LineEntryController::class, 'entry'])->name('line.entry');

// -----------------------------------------------
// LINE LIFF（求職者向け）
// -----------------------------------------------
Route::get('/liff', [\App\Http\Controllers\LiffController::class, 'callback'])->name('liff.callback');
Route::get('/liff/auto-send/{token}', [\App\Http\Controllers\LiffController::class, 'autoSend'])->name('liff.auto_send');
Route::post('/liff/auto-send/{token}/start', [\App\Http\Controllers\LiffController::class, 'startConversation'])->name('liff.auto_send.start');
Route::get('/liff/{token}', [\App\Http\Controllers\LiffController::class, 'show'])->name('liff.show');
Route::post('/liff/{token}/apply', [\App\Http\Controllers\LiffController::class, 'store'])->name('liff.apply.store');
Route::get('/liff/{token}/thanks', [\App\Http\Controllers\LiffController::class, 'thanks'])->name('liff.thanks');

// -----------------------------------------------
// LINE Webhook（LINEサーバーからのコールバック）
// -----------------------------------------------
Route::post('/webhook/line', [\App\Http\Controllers\LineWebhookController::class, 'handle'])->name('webhook.line');

// -----------------------------------------------
// 求人LP（求職者向け）
// -----------------------------------------------
Route::get('/lp/{token}', [\App\Http\Controllers\LpController::class, 'show'])->name('lp.show');
Route::get('/lp/{token}/apply', [\App\Http\Controllers\ApplyController::class, 'show'])->name('lp.apply');
Route::post('/lp/{token}/apply/judge', [\App\Http\Controllers\ApplyController::class, 'judge'])->middleware('throttle:20,60')->name('lp.apply.judge');
Route::post('/lp/{token}/apply', [\App\Http\Controllers\ApplyController::class, 'store'])->middleware('throttle:10,60')->name('lp.apply.store');
Route::get('/lp/{token}/apply/thanks', [\App\Http\Controllers\ApplyController::class, 'thanks'])->name('lp.apply.thanks');

// -----------------------------------------------
// 管理画面
// -----------------------------------------------
Route::get('/admin/login',  [\App\Http\Controllers\Admin\AuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [\App\Http\Controllers\Admin\AuthController::class, 'login'])->name('admin.login.post');
Route::get('/admin/logout', [\App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('admin.logout');

Route::middleware('admin.auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn() => redirect()->route('admin.jobs.index'));

    // 求人・企業一覧
    Route::get('/jobs', [\App\Http\Controllers\Admin\JobController::class, 'index'])->name('jobs.index');
    Route::patch('/jobs/{job}/toggle-hidden', [\App\Http\Controllers\Admin\JobController::class, 'toggleHidden'])->name('jobs.toggle_hidden');
    Route::patch('/jobs/{job}/toggle-monitor', [\App\Http\Controllers\Admin\JobController::class, 'toggleMonitor'])->name('jobs.toggle_monitor');
    Route::patch('/jobs/{job}/toggle-permanently-free', [\App\Http\Controllers\Admin\JobController::class, 'togglePermanentlyFree'])->name('jobs.toggle_permanently_free');
    Route::patch('/jobs/{job}/toggle-featured', [\App\Http\Controllers\Admin\JobController::class, 'toggleFeatured'])->name('jobs.toggle_featured');
    Route::patch('/jobs/{job}/toggle-plan', [\App\Http\Controllers\Admin\JobController::class, 'togglePlan'])->name('jobs.toggle_plan');
    Route::patch('/jobs/{job}/memo', [\App\Http\Controllers\Admin\JobController::class, 'updateMemo'])->name('jobs.memo');
    Route::delete('/jobs/{job}', [\App\Http\Controllers\Admin\JobController::class, 'destroy'])->name('jobs.destroy');

    // 応募一覧
    Route::get('/applications', [\App\Http\Controllers\Admin\ApplicationController::class, 'index'])->name('applications.index');
    Route::patch('/applications/{application}', [\App\Http\Controllers\Admin\ApplicationController::class, 'update'])->name('applications.update');
    Route::delete('/applications/{application}', [\App\Http\Controllers\Admin\ApplicationController::class, 'destroy'])->name('applications.destroy');
    Route::patch('/applications/{id}/restore', [\App\Http\Controllers\Admin\ApplicationController::class, 'restore'])->name('applications.restore');
    Route::delete('/applications/{id}/force', [\App\Http\Controllers\Admin\ApplicationController::class, 'forceDestroy'])->name('applications.force_destroy');

    Route::delete('/companies/by-email', [\App\Http\Controllers\Admin\JobController::class, 'destroyCompany'])->name('companies.destroy');

    // 記事管理
    Route::get('/articles', [\App\Http\Controllers\Admin\ArticleController::class, 'index'])->name('articles.index');
    Route::post('/articles/generate', [\App\Http\Controllers\Admin\ArticleController::class, 'generate'])->name('articles.generate');
    Route::get('/articles/{article}/edit', [\App\Http\Controllers\Admin\ArticleController::class, 'edit'])->name('articles.edit');
    Route::put('/articles/{article}', [\App\Http\Controllers\Admin\ArticleController::class, 'update'])->name('articles.update');
    Route::delete('/articles/{article}', [\App\Http\Controllers\Admin\ArticleController::class, 'destroy'])->name('articles.destroy');

    // ハローワーク求人管理
    Route::get('/hellowork', [\App\Http\Controllers\Admin\HelloworkJobController::class, 'index'])->name('hellowork.index');
    Route::get('/hellowork/{job}/edit', [\App\Http\Controllers\Admin\HelloworkJobController::class, 'edit'])->name('hellowork.edit');
    Route::put('/hellowork/{job}', [\App\Http\Controllers\Admin\HelloworkJobController::class, 'update'])->name('hellowork.update');
    Route::delete('/hellowork/{job}', [\App\Http\Controllers\Admin\HelloworkJobController::class, 'destroy'])->name('hellowork.destroy');

    // 設定
    Route::get('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/toggle-monitor', [\App\Http\Controllers\Admin\SettingController::class, 'toggleMonitor'])->name('settings.toggle_monitor');

    // 無効申告管理
    Route::get('/disputes', [\App\Http\Controllers\Admin\DisputeController::class, 'index'])->name('disputes.index');
    Route::patch('/disputes/{dispute}/approve', [\App\Http\Controllers\Admin\DisputeController::class, 'approve'])->name('disputes.approve');
    Route::patch('/disputes/{dispute}/reject', [\App\Http\Controllers\Admin\DisputeController::class, 'reject'])->name('disputes.reject');

    // 請求管理
    Route::get('/billings', [\App\Http\Controllers\Admin\BillingController::class, 'index'])->name('billings.index');
    Route::patch('/billings/{billing}/status', [\App\Http\Controllers\Admin\BillingController::class, 'updateStatus'])->name('billings.status');
    Route::post('/billings/{billing}/send', [\App\Http\Controllers\Admin\BillingController::class, 'send'])->name('billings.send');
    Route::post('/billings/generate', [\App\Http\Controllers\Admin\BillingController::class, 'generate'])->name('billings.generate');
});

// -----------------------------------------------
// 固定ページ
// -----------------------------------------------
Route::view('/company', 'pages.company')->name('company');
Route::view('/privacy-policy', 'pages.privacy_policy')->name('privacy-policy');
Route::view('/terms', 'pages.terms')->name('terms');
Route::view('/legal', 'pages.legal')->name('legal');

// -----------------------------------------------
// お問い合わせフォーム
// -----------------------------------------------
Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'show'])->name('contact.show');
Route::post('/contact', [\App\Http\Controllers\ContactController::class, 'send'])
    ->middleware('throttle:5,1')
    ->name('contact.send');

// クリック計測(求人ページ・記事・トップの応募ボタン/送客枠)
Route::post('/t/click', [\App\Http\Controllers\ClickTrackController::class, 'store'])->middleware('throttle:120,1')->name('click.track');
Route::post('/t/impression', [\App\Http\Controllers\ImpressionTrackController::class, 'store'])->middleware('throttle:120,1')->name('impression.track');
