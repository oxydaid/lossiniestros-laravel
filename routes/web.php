<?php

use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\IntegrationController;
use App\Http\Controllers\Admin\LeaveController as AdminLeaveController;
use App\Http\Controllers\Admin\MediaUploadController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\RankController;
use App\Http\Controllers\Admin\RecruitmentController as AdminRecruitmentController;
use App\Http\Controllers\Admin\StoryController as AdminStoryController;
use App\Http\Controllers\Admin\TreasuryTransactionController;
use App\Http\Controllers\Admin\TreasuryWeekController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IcStoryController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\MemberDirectoryController;
use App\Http\Controllers\OrganizationPageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecruitmentController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StoryController;
use App\Http\Controllers\TreasuryController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/members', [MemberDirectoryController::class, 'index'])->name('members.index');
Route::get('/members/{member}', [MemberDirectoryController::class, 'show'])->whereNumber('member')->name('members.show');
Route::get('/structure', [OrganizationPageController::class, 'structure'])->name('structure');
Route::get('/rules', [OrganizationPageController::class, 'rules'])->name('rules');
Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
Route::get('/ssrp', [StoryController::class, 'index'])->name('ssrp.index');
Route::get('/ssrp-maker', [StoryController::class, 'maker'])->name('ssrp.maker');
Route::get('/ssrp/{story}', [StoryController::class, 'show'])->whereNumber('story')->name('ssrp.show');
Route::get('/treasury', [TreasuryController::class, 'index'])->name('treasury.index');
Route::get('/treasury/deposits', [TreasuryController::class, 'deposits'])->name('treasury.deposits');
Route::get('/treasury/cash', [TreasuryController::class, 'cash'])->name('treasury.cash');
Route::get('/treasury/inventory', [TreasuryController::class, 'inventory'])->name('treasury.inventory');
Route::post('/recruitment', [RecruitmentController::class, 'store'])
    ->middleware('throttle:recruitment')
    ->name('recruitment.store');
Route::get('/recruitment/{application}', [RecruitmentController::class, 'show'])
    ->middleware('signed')
    ->name('recruitment.show');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
// Lets unknown URLs through the web middleware so the 404 page gets its session and shared props.
Route::fallback(fn () => abort(404));

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/bio', [ProfileController::class, 'updateBio'])->name('profile.bio');
    Route::post('/profile/bio/tidy', [ProfileController::class, 'tidyBio'])
        ->middleware('throttle:bio-tidy')
        ->name('profile.bio.tidy');
    Route::get('/leave', [LeaveController::class, 'create'])->name('leave.create');
    Route::post('/leave', [LeaveController::class, 'store'])->middleware('throttle:leave')->name('leave.store');
    Route::get('/story-generator', [IcStoryController::class, 'show'])->name('ic-story.show');
    Route::post('/story-generator', [IcStoryController::class, 'generate'])
        ->middleware('throttle:ic-story')
        ->name('ic-story.generate');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('profile.password');
});

// One login for everyone; the role decides where you land after signing in.
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('admin.login.store');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('admin.logout');

// Old bookmark of the login page.
Route::get('/admin/login', fn () => redirect()->route('login'));

Route::prefix('admin')->group(function (): void {
    // Authors, officers and admins write stories and upload photos.
    Route::middleware(['auth', 'can:author'])->group(function (): void {
        Route::get('/gallery', [AdminGalleryController::class, 'index'])->name('admin.gallery.index');
        Route::post('/gallery', [AdminGalleryController::class, 'store'])->name('admin.gallery.store');
        Route::put('/gallery/{item}', [AdminGalleryController::class, 'update'])->name('admin.gallery.update');
        Route::get('/ssrp', [AdminStoryController::class, 'index'])->name('admin.ssrp.index');
        Route::post('/ssrp', [AdminStoryController::class, 'store'])->name('admin.ssrp.store');
        Route::put('/ssrp/{story}', [AdminStoryController::class, 'update'])->name('admin.ssrp.update');
        Route::post('/media', [MediaUploadController::class, 'store'])->middleware('throttle:30,1')->name('admin.media.store');
    });

    // Officers share these with admins.
    Route::middleware(['auth', 'can:panel'])->group(function (): void {
        Route::delete('/gallery/{item}', [AdminGalleryController::class, 'destroy'])->name('admin.gallery.destroy');
        Route::delete('/ssrp/{story}', [AdminStoryController::class, 'destroy'])->name('admin.ssrp.destroy');
        Route::get('/announcements', [AdminAnnouncementController::class, 'index'])->name('admin.announcements.index');
        Route::post('/announcements', [AdminAnnouncementController::class, 'store'])->name('admin.announcements.store');
        Route::put('/announcements/{announcement}', [AdminAnnouncementController::class, 'update'])->name('admin.announcements.update');
        Route::delete('/announcements/{announcement}', [AdminAnnouncementController::class, 'destroy'])->name('admin.announcements.destroy');
        Route::get('/recruitment', [AdminRecruitmentController::class, 'index'])->name('admin.recruitment.index');
        Route::put('/recruitment/{application}', [AdminRecruitmentController::class, 'update'])->name('admin.recruitment.update');
        Route::delete('/recruitment/{application}', [AdminRecruitmentController::class, 'destroy'])->name('admin.recruitment.destroy');
        Route::get('/leaves', [AdminLeaveController::class, 'index'])->name('admin.leaves.index');
        Route::get('/treasury/weeks', [TreasuryWeekController::class, 'index'])->name('admin.treasury.weeks.index');
        Route::post('/treasury/weeks', [TreasuryWeekController::class, 'store'])->name('admin.treasury.weeks.store');
        Route::put('/treasury/weeks/{week}', [TreasuryWeekController::class, 'update'])->name('admin.treasury.weeks.update');
        Route::post('/treasury/weeks/{week}/members', [TreasuryWeekController::class, 'addMembers'])->name('admin.treasury.weeks.members');
        Route::put('/treasury/weeks/{week}/deposits', [TreasuryWeekController::class, 'updateDeposits'])->name('admin.treasury.weeks.deposits');
        Route::get('/treasury/cash', [TreasuryTransactionController::class, 'cash'])->name('admin.treasury.cash');
        Route::get('/treasury/inventory', [TreasuryTransactionController::class, 'inventory'])->name('admin.treasury.inventory');
        Route::post('/treasury/transactions', [TreasuryTransactionController::class, 'store'])->name('admin.treasury.transactions.store');
        Route::put('/treasury/transactions/{transaction}', [TreasuryTransactionController::class, 'update'])->name('admin.treasury.transactions.update');
    });

    Route::middleware(['auth', 'can:admin'])->group(function (): void {
        Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('admin.index');
        Route::get('/dashboard', DashboardController::class)->name('admin.dashboard');

        Route::get('/content', [ContentController::class, 'editContent'])->name('admin.content');
        Route::get('/seo', [ContentController::class, 'editSeo'])->name('admin.seo');
        Route::put('/content', [ContentController::class, 'update'])->name('admin.content.update');
        Route::get('/integrations', IntegrationController::class)->name('admin.integrations');

        Route::get('/members', [MemberController::class, 'index'])->name('admin.members.index');
        Route::post('/members', [MemberController::class, 'store'])->name('admin.members.store');
        Route::put('/members/{member}', [MemberController::class, 'update'])->name('admin.members.update');
        Route::delete('/members/{member}', [MemberController::class, 'destroy'])->name('admin.members.destroy');
        Route::put('/members/{member}/role', [MemberController::class, 'role'])->name('admin.members.role');
        Route::post('/members/{member}/account', [MemberController::class, 'account'])->name('admin.members.account');

        Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::post('/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');

        Route::get('/organization', [OrganizationController::class, 'index'])->name('admin.organization');
        Route::post('/divisions', [DivisionController::class, 'store'])->name('admin.divisions.store');
        Route::put('/divisions/{division}', [DivisionController::class, 'update'])->name('admin.divisions.update');
        Route::delete('/divisions/{division}', [DivisionController::class, 'destroy'])->name('admin.divisions.destroy');

        Route::post('/ranks', [RankController::class, 'store'])->name('admin.ranks.store');
        Route::put('/ranks/{rank}', [RankController::class, 'update'])->name('admin.ranks.update');
        Route::delete('/ranks/{rank}', [RankController::class, 'destroy'])->name('admin.ranks.destroy');

        Route::delete('/leaves/{leave}', [AdminLeaveController::class, 'destroy'])->name('admin.leaves.destroy');

        // Officers keep the books; only admins can erase from them.
        Route::delete('/treasury/weeks/{week}', [TreasuryWeekController::class, 'destroy'])->name('admin.treasury.weeks.destroy');
        Route::delete('/treasury/weeks/{week}/deposits/{deposit}', [TreasuryWeekController::class, 'destroyDeposit'])
            ->scopeBindings()
            ->name('admin.treasury.deposits.destroy');
        Route::delete('/treasury/transactions/{transaction}', [TreasuryTransactionController::class, 'destroy'])->name('admin.treasury.transactions.destroy');

        Route::get('/backup', [BackupController::class, 'index'])->name('admin.backup.index');
        Route::get('/backup/download', [BackupController::class, 'download'])->name('admin.backup.download');
        Route::post('/backup/restore', [BackupController::class, 'restore'])->name('admin.backup.restore');

        Route::delete('/media', [MediaUploadController::class, 'destroy'])->name('admin.media.destroy');
    });
});
