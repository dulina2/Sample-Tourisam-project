<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\Auth\TwoFactorAuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VendorApprovalController;
use App\Http\Controllers\Admin\TranslationController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Admin\SearchAnalyticsController;
use App\Http\Controllers\Analytics\AnalyticsController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\TranslationReportController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/packages', function () {
    return view('packages.public-index');
})->name('packages.public.index');

Route::get('/packages/sri-lanka-cultural-escape', function () {
    return view('packages.public-show');
})->name('packages.public.show');

Route::get('/checkout', function () {
    return view('checkout.index');
})->name('checkout.index');

/*
|--------------------------------------------------------------------------
| Language Routes
|--------------------------------------------------------------------------
*/
Route::prefix('language')->group(function () {
    Route::get('/switch/{language}', [LanguageController::class, 'switch'])->name('language.switch');
    Route::post('/preference', [LanguageController::class, 'updatePreference'])->name('language.preference')->middleware('auth');
    Route::get('/available', [LanguageController::class, 'getAvailableLanguages'])->name('language.available');
    Route::get('/current', [LanguageController::class, 'getCurrentLanguage'])->name('language.current');
});

/*
|--------------------------------------------------------------------------
| Translation Report Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/translations/{translation}/report', [TranslationReportController::class, 'create'])->name('translations.report.create');
    Route::post('/translations/{translation}/report', [TranslationReportController::class, 'report'])->name('translations.report');
});

/*
|--------------------------------------------------------------------------
| Search Routes
|--------------------------------------------------------------------------
*/
Route::prefix('search')->group(function () {
    Route::get('/', [SearchController::class, 'search'])->name('search');
    Route::get('/semantic', [SearchController::class, 'semanticSearch'])->name('search.semantic');
    Route::get('/suggestions', [SearchController::class, 'suggestions'])->name('search.suggestions');
    Route::get('/near-me', [SearchController::class, 'nearMe'])->name('search.near-me');
    Route::post('/track-click', [SearchController::class, 'trackClick'])->name('search.track-click');
    Route::post('/track-booking', [SearchController::class, 'trackBooking'])->name('search.track-booking');
});

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login']);
        Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
        Route::post('/register', [AuthController::class, 'register']);
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

    // Social Login
    Route::get('/social/{provider}', [SocialLoginController::class, 'redirectToProvider'])->name('social.login');
    Route::get('/social/{provider}/callback', [SocialLoginController::class, 'handleProviderCallback'])->name('social.callback');

    // Email Verification
    Route::get('/email/verify', function () {
        return view('auth.verify-email');
    })->middleware('auth')->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (Illuminate\Foundation\Auth\EmailVerificationRequest $request) {
        $request->fulfill();
        return redirect()->route($request->user()->role === 'Vendor' ? 'vendor.dashboard' : 'customer.dashboard')->with('success', 'Email verified successfully!');
    })->middleware(['auth', 'signed'])->name('verification.verify');

    Route::post('/email/verification-notification', function (Illuminate\Http\Request $request) {
        $request->user()->sendEmailVerificationNotification();
        return back()->with('success', 'Verification link sent!');
    })->middleware(['auth', 'throttle:6,1'])->name('verification.send');

    // Password Reset
    Route::get('/forgot-password', function () {
        return view('auth.forgot-password');
    })->middleware('guest')->name('password.request');

    Route::post('/forgot-password', function (Illuminate\Http\Request $request) {
        $request->validate(['email' => 'required|email']);
        $status = Illuminate\Support\Facades\Password::sendResetLink($request->only('email'));
        return $status === Illuminate\Support\Facades\Password::RESET_LINK_SENT
            ? back()->with(['status' => __($status)])
            : back()->with(['email' => __($status)]);
    })->middleware('guest')->name('password.email');

    Route::get('/reset-password/{token}', function (string $token) {
        return view('auth.reset-password', ['token' => $token]);
    })->middleware('guest')->name('password.reset');

    Route::post('/reset-password', function (Illuminate\Http\Request $request) {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|confirmed',
        ]);

        $status = Illuminate\Support\Facades\Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Illuminate\Support\Facades\Hash::make($password),
                ])->setRememberToken(str()->random(60));
                $user->save();
                event(new Illuminate\Auth\Events\PasswordReset($user));
            }
        );

        return $status === Illuminate\Support\Facades\Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    })->middleware('guest')->name('password.update');

    // Two-Factor Authentication (Admin Only)
    Route::middleware(['auth', 'check.role:Admin'])->group(function () {
        Route::get('/2fa/setup', [TwoFactorAuthController::class, 'showSetupForm'])->name('2fa.setup');
        Route::post('/2fa/enable', [TwoFactorAuthController::class, 'enable'])->name('2fa.enable');
        Route::get('/2fa/verify', [TwoFactorAuthController::class, 'showVerifyForm'])->name('2fa.verify');
        Route::post('/2fa/verify', [TwoFactorAuthController::class, 'verify'])->name('2fa.verify.submit');
        Route::post('/2fa/disable', [TwoFactorAuthController::class, 'disable'])->name('2fa.disable');
    });
});

/*
|--------------------------------------------------------------------------
| Customer Routes
|--------------------------------------------------------------------------
*/
Route::prefix('customer')->middleware(['auth', 'check.role:Customer'])->group(function () {
    Route::get('/dashboard', [CustomerController::class, 'dashboard'])->name('customer.dashboard');
    Route::get('/profile', [CustomerController::class, 'profile'])->name('customer.profile');
    Route::post('/profile', [CustomerController::class, 'updateProfile'])->name('customer.profile.update');
    Route::get('/bookings', [CustomerController::class, 'bookings'])->name('customer.bookings');
    Route::get('/wishlist', [CustomerController::class, 'wishlist'])->name('customer.wishlist');
    Route::get('/reviews', [CustomerController::class, 'reviews'])->name('customer.reviews');
});

/*
|--------------------------------------------------------------------------
| Booking Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    // Booking Wizard
    Route::get('/booking/{packageId}', \App\Http\Livewire\Booking\BookingWizard::class)->name('booking.wizard');
    
    // Booking Management
    Route::prefix('bookings')->group(function () {
        Route::get('/', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::get('/{booking}/edit', [BookingController::class, 'edit'])->name('bookings.edit');
        Route::put('/{booking}', [BookingController::class, 'update'])->name('bookings.update');
        Route::post('/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::get('/{booking}/invoice', [BookingController::class, 'downloadInvoice'])->name('bookings.invoice');
        Route::get('/{booking}/itinerary', [BookingController::class, 'downloadItinerary'])->name('bookings.itinerary');
    });
    
    // API Endpoints for Booking
    Route::prefix('api/bookings')->group(function () {
        Route::post('/check-availability', [BookingController::class, 'checkAvailability'])->name('api.bookings.check-availability');
        Route::post('/pricing-preview', [BookingController::class, 'getPricingPreview'])->name('api.bookings.pricing-preview');
        Route::post('/time-slots', [BookingController::class, 'getTimeSlots'])->name('api.bookings.time-slots');
    });
    
    // Review Routes
    Route::prefix('reviews')->group(function () {
        Route::get('/{review}', [ReviewController::class, 'show'])->name('reviews.show');
        Route::get('/package/{packageId}', [ReviewController::class, 'getPackageReviews'])->name('reviews.package');
        Route::get('/package/{packageId}/summary', [ReviewController::class, 'getPackageSummary'])->name('reviews.package-summary');
    });
});

/*
|--------------------------------------------------------------------------
| Vendor Routes
|--------------------------------------------------------------------------
*/
Route::prefix('vendor')->middleware(['auth', 'check.role:Vendor', 'verified'])->group(function () {
    Route::get('/pending', [VendorController::class, 'pending'])->name('vendor.pending');
    Route::post('/appeal', [VendorController::class, 'submitAppeal'])->name('vendor.submit-appeal');
    Route::get('/dashboard', [VendorController::class, 'dashboard'])->name('vendor.dashboard');
    Route::get('/profile', [VendorController::class, 'profile'])->name('vendor.profile');
    Route::post('/profile', [VendorController::class, 'updateProfile'])->name('vendor.profile.update');
    Route::get('/packages', [VendorController::class, 'packages'])->name('vendor.packages');
    Route::get('/bookings', [VendorController::class, 'bookings'])->name('vendor.bookings');
    Route::get('/analytics', [VendorController::class, 'analytics'])->name('vendor.analytics');
    
    // Package Management Routes
    Route::prefix('packages')->group(function () {
        Route::get('/', [PackageController::class, 'index'])->name('packages.index');
        Route::get('/create', [PackageController::class, 'create'])->name('packages.create');
        Route::post('/', [PackageController::class, 'store'])->name('packages.store');
        Route::get('/{package}', [PackageController::class, 'show'])->name('packages.show');
        Route::get('/{package}/edit', [PackageController::class, 'edit'])->name('packages.edit');
        Route::put('/{package}', [PackageController::class, 'update'])->name('packages.update');
        Route::delete('/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');
        Route::post('/{package}/duplicate', [PackageController::class, 'duplicate'])->name('packages.duplicate');
        Route::post('/{package}/status', [PackageController::class, 'updateStatus'])->name('packages.update-status');
        Route::post('/{package}/toggle-featured', [PackageController::class, 'toggleFeatured'])->name('packages.toggle-featured');
        Route::delete('/{package}/images/{image}', [PackageController::class, 'deleteImage'])->name('packages.delete-image');
        Route::get('/export', [PackageController::class, 'export'])->name('packages.export');
        Route::post('/import', [PackageController::class, 'import'])->name('packages.import');
    });
});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware(['auth', 'check.role:Admin'])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::resource('users', AdminUserController::class)->names('admin.users');
    Route::get('/packages', [AdminController::class, 'packages'])->name('admin.packages');
    Route::get('/bookings', [AdminController::class, 'bookings'])->name('admin.bookings');
    Route::get('/destinations', [AdminController::class, 'destinations'])->name('admin.destinations');
    Route::get('/settings', [AdminController::class, 'settings'])->name('admin.settings');
    Route::post('/settings', [AdminController::class, 'updateSettings'])->name('admin.settings.update');
    Route::get('/reviews', [AdminController::class, 'reviews'])->name('admin.reviews');
    
    // Analytics Dashboard Routes
    Route::get('/analytics', [AnalyticsController::class, 'dashboard'])->name('admin.analytics');
    
    // Vendor Approval Routes
    Route::prefix('vendor-approvals')->group(function () {
        Route::get('/', [VendorApprovalController::class, 'index'])->name('admin.vendor-approvals.index');
        Route::get('/{vendor}', [VendorApprovalController::class, 'show'])->name('admin.vendor-approvals.show');
        Route::post('/{vendor}/approve', [VendorApprovalController::class, 'approve'])->name('admin.vendor-approvals.approve');
        Route::post('/{vendor}/reject', [VendorApprovalController::class, 'reject'])->name('admin.vendor-approvals.reject');
        Route::post('/{vendor}/reconsider', [VendorApprovalController::class, 'reconsider'])->name('admin.vendor-approvals.reconsider');
        Route::post('/bulk-approve', [VendorApprovalController::class, 'bulkApprove'])->name('admin.vendor-approvals.bulk-approve');
        Route::post('/bulk-reject', [VendorApprovalController::class, 'bulkReject'])->name('admin.vendor-approvals.bulk-reject');
        Route::get('/{vendor}/logs', [VendorApprovalController::class, 'logs'])->name('admin.vendor-approvals.logs');
    });

    // Chat Management Routes
    Route::prefix('chat')->group(function () {
        Route::get('/conversations', \App\Http\Livewire\Admin\ChatConversationManager::class)->name('admin.chat.conversations');
        Route::get('/conversations/{id}', function ($id) {
            return redirect()->route('admin.chat.conversations');
        })->name('admin.chat.conversation');
    });

    // Search Analytics Routes
    Route::prefix('search-analytics')->group(function () {
        Route::get('/', [SearchAnalyticsController::class, 'index'])->name('admin.search-analytics.index');
        Route::get('/{id}', [SearchAnalyticsController::class, 'show'])->name('admin.search-analytics.show');
        Route::get('/export', [SearchAnalyticsController::class, 'export'])->name('admin.search-analytics.export');
        Route::get('/ai-suggestions', [SearchAnalyticsController::class, 'getAISuggestions'])->name('admin.search-analytics.ai-suggestions');
        Route::post('/clear', [SearchAnalyticsController::class, 'clearData'])->name('admin.search-analytics.clear');
    });

    // Translation Management Routes
    Route::prefix('translations')->group(function () {
        Route::get('/', [TranslationController::class, 'index'])->name('admin.translations.index');
        Route::get('/{translation}', [TranslationController::class, 'show'])->name('admin.translations.show');
        Route::get('/{translation}/edit', [TranslationController::class, 'edit'])->name('admin.translations.edit');
        Route::put('/{translation}', [TranslationController::class, 'update'])->name('admin.translations.update');
        Route::post('/{translation}/approve', [TranslationController::class, 'approve'])->name('admin.translations.approve');
        Route::post('/{translation}/reject', [TranslationController::class, 'reject'])->name('admin.translations.reject');
        Route::delete('/{translation}', [TranslationController::class, 'destroy'])->name('admin.translations.destroy');
        Route::post('/{translation}/retranslate', [TranslationController::class, 'retranslate'])->name('admin.translations.retranslate');
        Route::get('/reports', [TranslationController::class, 'reports'])->name('admin.translations.reports');
        Route::delete('/reports/{report}', [TranslationController::class, 'dismissReport'])->name('admin.translations.dismiss-report');
        Route::post('/batch-approve', [TranslationController::class, 'batchApprove'])->name('admin.translations.batch-approve');
        Route::post('/batch-delete', [TranslationController::class, 'batchDelete'])->name('admin.translations.batch-delete');
        Route::get('/statistics', [TranslationController::class, 'statistics'])->name('admin.translations.statistics');
        Route::get('/export', [TranslationController::class, 'export'])->name('admin.translations.export');
    });
});
