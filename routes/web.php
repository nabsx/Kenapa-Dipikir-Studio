<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\AssetFileController;
use App\Http\Controllers\AssetUploadController;
use App\Http\Controllers\BrandUploadController;
use App\Livewire\ActivityLog\ActivityLogIndex;
use App\Livewire\Analytics\AnalyticsDashboard;
use App\Livewire\Approvals\ApprovalQueue;
use App\Livewire\Assets\AssetList;
use App\Livewire\Brand\BrandLibrary;
use App\Livewire\Contents\ContentIndex;
use App\Livewire\Contents\ContentShow;
use App\Livewire\Dashboard\Overview;
use App\Livewire\Ideas\IdeaBank;
use App\Livewire\Production\ProductionBoard;
use App\Livewire\Prompts\PromptLibrary;
use App\Livewire\Publishing\PublishingCalendar;
use App\Livewire\Quality\QcQueue;
use App\Livewire\Scripts\ScriptIndex;
use App\Livewire\Storyboards\StoryboardIndex;
use App\Livewire\Settings\CategoryManager;
use App\Livewire\Settings\QcChecklistManager;
use App\Livewire\Settings\UserManager;
use App\Models\Content;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::livewire('/dashboard', Overview::class)->name('dashboard');

    Route::livewire('/contents', ContentIndex::class)->name('contents.index');
    Route::livewire('/contents/{content}', ContentShow::class)->name('contents.show');
    Route::livewire('/scripts', ScriptIndex::class)->name('scripts.index');
    Route::livewire('/storyboards', StoryboardIndex::class)->name('storyboards.index');
    Route::livewire('/production', ProductionBoard::class)->name('production');
    Route::livewire('/assets', AssetList::class)->name('assets.index');
    Route::livewire('/brand', BrandLibrary::class)->name('brand.index');
    Route::livewire('/quality', QcQueue::class)->name('quality.index');
    Route::livewire('/publishing', PublishingCalendar::class)->name('publishing.index');
    Route::livewire('/analytics', AnalyticsDashboard::class)->name('analytics.index');
    Route::livewire('/approvals', ApprovalQueue::class)->name('approvals.index');
    Route::get('/approvals/{content}', fn (Content $content) => redirect()->route('contents.show', ['content' => $content, 'tab' => 'approval']))->name('approvals.show');

    Route::get('/assets/{asset}/file', [AssetFileController::class, 'show'])->name('assets.file');
    Route::get('/assets/{asset}/download', [AssetFileController::class, 'download'])->name('assets.download');
    Route::get('/brand-files/{brandAsset}/file', [AssetFileController::class, 'showBrand'])->name('brand.file');
    Route::get('/brand-files/{brandAsset}/download', [AssetFileController::class, 'downloadBrand'])->name('brand.download');
    Route::post('/assets', [AssetUploadController::class, 'store'])->name('assets.store');
    Route::post('/brand', [BrandUploadController::class, 'store'])->name('brand.store');

    Route::middleware('role:owner,editor')->group(function () {
        Route::livewire('/ideas', IdeaBank::class)->name('ideas');
        Route::livewire('/prompts', PromptLibrary::class)->name('prompts');
    });

    Route::middleware('role:owner')->group(function () {
        Route::livewire('/activity-log', ActivityLogIndex::class)->name('activity-log.index');
    });

    Route::middleware('role:owner')->prefix('settings')->name('settings.')->group(function () {
        Route::livewire('/users', UserManager::class)->name('users');
        Route::livewire('/categories', CategoryManager::class)->name('categories');
        Route::livewire('/qc-checklist', QcChecklistManager::class)->name('qc-checklist');
    });
});
