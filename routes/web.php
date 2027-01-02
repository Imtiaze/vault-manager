<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Middleware\EnsureVaultPinUnlocked;
use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\CredentialController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SpaceController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('account.password.update');
    Route::put('/account/vault-pin', [PasswordController::class, 'updateVaultPin'])->name('account.vault-pin.update');
    Route::delete('/account/vault-pin', [PasswordController::class, 'destroyVaultPin'])->name('account.vault-pin.destroy');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', SearchController::class)->name('search');

    // Spaces (slug-bound)
    Route::get('/spaces', [SpaceController::class, 'index'])->name('spaces.index');
    Route::post('/spaces', [SpaceController::class, 'store'])->name('spaces.store');
    Route::get('/spaces/{space:slug}', [SpaceController::class, 'show'])->name('spaces.show');
    Route::match(['put', 'patch'], '/spaces/{space:slug}', [SpaceController::class, 'update'])->name('spaces.update');
    Route::delete('/spaces/{space:slug}', [SpaceController::class, 'destroy'])->name('spaces.destroy');
    Route::patch('/spaces/{space:slug}/toggle-active', [SpaceController::class, 'toggleActive'])->name('spaces.toggle-active');
    Route::post('/spaces/{space:slug}/sections', [SpaceController::class, 'storeEntrySection'])->name('spaces.sections.store');
    Route::put('/spaces/{space:slug}/sections/{slug}', [SpaceController::class, 'updateEntrySection'])->name('spaces.sections.update');
    Route::delete('/spaces/{space:slug}/sections/{slug}', [SpaceController::class, 'destroyEntrySection'])->name('spaces.sections.destroy');

    // Space-scoped modules with automatic child-to-space binding verification
    Route::scopeBindings()->group(function (): void {
        // Partners
        Route::get('/spaces/{space:slug}/partners', [PartnerController::class, 'index'])->name('spaces.partners.index');
        Route::get('/spaces/{space:slug}/partners/{partner}', [PartnerController::class, 'show'])->name('spaces.partners.show');
        Route::post('/spaces/{space:slug}/partners', [PartnerController::class, 'store'])->name('spaces.partners.store');
        Route::match(['put', 'patch'], '/spaces/{space:slug}/partners/{partner}', [PartnerController::class, 'update'])->name('spaces.partners.update');
        Route::delete('/spaces/{space:slug}/partners/{partner}', [PartnerController::class, 'destroy'])->name('spaces.partners.destroy');

        // Entries
        Route::get('/spaces/{space:slug}/entries', [EntryController::class, 'index'])->name('spaces.entries.index');
        Route::get('/spaces/{space:slug}/entries/{entry}', [EntryController::class, 'show'])->name('spaces.entries.show');
        Route::post('/spaces/{space:slug}/entries', [EntryController::class, 'store'])->name('spaces.entries.store');
        Route::post('/spaces/{space:slug}/entries/{entry}/attach-credential', [EntryController::class, 'attachCredential'])->name('spaces.entries.attach-credential');
        Route::delete('/spaces/{space:slug}/entries/{entry}/detach-credential/{credential}', [EntryController::class, 'detachCredential'])->name('spaces.entries.detach-credential');
        Route::post('/spaces/{space:slug}/entries/{entry}/attach-partner', [EntryController::class, 'attachPartner'])->name('spaces.entries.attach-partner');
        Route::delete('/spaces/{space:slug}/entries/{entry}/detach-partner/{partner}', [EntryController::class, 'detachPartner'])->name('spaces.entries.detach-partner');
        Route::post('/spaces/{space:slug}/entries/{entry}/sections', [EntryController::class, 'storeSection'])->name('spaces.entries.sections.store');
        Route::put('/spaces/{space:slug}/entries/{entry}/sections/{sectionId}', [EntryController::class, 'updateSection'])->name('spaces.entries.sections.update');
        Route::delete('/spaces/{space:slug}/entries/{entry}/sections/{sectionId}', [EntryController::class, 'destroySection'])->name('spaces.entries.sections.destroy');
        Route::match(['put', 'patch'], '/spaces/{space:slug}/entries/{entry}', [EntryController::class, 'update'])->name('spaces.entries.update');
        Route::patch('/spaces/{space:slug}/entries/{entry}/toggle-pin', [EntryController::class, 'togglePin'])->name('spaces.entries.toggle-pin');
        Route::delete('/spaces/{space:slug}/entries/{entry}', [EntryController::class, 'destroy'])->name('spaces.entries.destroy');

        // Credentials
        Route::get('/spaces/{space:slug}/credentials', [CredentialController::class, 'index'])->name('spaces.credentials.index');
        Route::post('/spaces/{space:slug}/credentials', [CredentialController::class, 'store'])->name('spaces.credentials.store');
        Route::match(['put', 'patch'], '/spaces/{space:slug}/credentials/{credential}', [CredentialController::class, 'update'])->name('spaces.credentials.update');
        Route::delete('/spaces/{space:slug}/credentials/{credential}', [CredentialController::class, 'destroy'])->name('spaces.credentials.destroy');

        // Bank Accounts & Wallets
        Route::get('/spaces/{space:slug}/bank-accounts', [BankAccountController::class, 'index'])->name('spaces.bank-accounts.index');
        Route::post('/spaces/{space:slug}/bank-accounts', [BankAccountController::class, 'store'])->name('spaces.bank-accounts.store');
        Route::match(['put', 'patch'], '/spaces/{space:slug}/bank-accounts/{bankAccount}', [BankAccountController::class, 'update'])->name('spaces.bank-accounts.update');
        Route::patch('/spaces/{space:slug}/bank-accounts/{bankAccount}/toggle-pin', [BankAccountController::class, 'togglePin'])->name('spaces.bank-accounts.toggle-pin');
        Route::delete('/spaces/{space:slug}/bank-accounts/{bankAccount}', [BankAccountController::class, 'destroy'])->name('spaces.bank-accounts.destroy');
    });

    // Audited sensitive reveal/copy endpoints (rate-limited + optional 4-digit Vault PIN)
    Route::middleware(['throttle:60,1', EnsureVaultPinUnlocked::class])->group(function (): void {
        Route::post('/partners/{partner}/reveal-nid', [PartnerController::class, 'revealNid'])->name('partners.reveal-nid');
        Route::post('/credentials/{credential}/reveal', [CredentialController::class, 'reveal'])->name('credentials.reveal');
        Route::post('/credentials/{credential}/copy', [CredentialController::class, 'copy'])->name('credentials.copy');
        Route::post('/bank-accounts/{bankAccount}/reveal', [BankAccountController::class, 'reveal'])->name('bank-accounts.reveal');
        Route::post('/entries/{entry}/sections/{sectionId}/reveal', [EntryController::class, 'revealSection'])->name('entries.sections.reveal');
    });

    // Polymorphic attachments & authenticated private streaming
    Route::post('/attachments', [AttachmentController::class, 'store'])->name('attachments.store');
    Route::get('/attachments/{attachment}/view', [AttachmentController::class, 'view'])->name('attachments.view');
    Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::match(['put', 'patch'], '/attachments/{attachment}', [AttachmentController::class, 'update'])->name('attachments.update');
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

    // Activity logs
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
});
