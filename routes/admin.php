<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\BillingAdminController;
use App\Http\Controllers\Admin\ClassesOverviewController;
use App\Http\Controllers\Admin\Content\CourseAdminController;
use App\Http\Controllers\Admin\Content\LessonAdminController;
use App\Http\Controllers\Admin\Gamification\AchievementAdminController;
use App\Http\Controllers\Admin\Gamification\ChallengeAdminController;
use App\Http\Controllers\Admin\Settings\AdsSettingsController;
use App\Http\Controllers\Admin\Settings\PaymentSettingsController;
use App\Http\Controllers\Admin\Settings\PlanController;
use App\Http\Controllers\Admin\Settings\SettingsController;
use App\Http\Controllers\Admin\TeacherRequestController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:admin.access'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::middleware('can:users.manage')->group(function () {
            Route::get('users', [UserController::class, 'index'])->name('users.index');
            Route::get('classes', ClassesOverviewController::class)->name('classes');
        });

        Route::middleware('can:teachers.approve')->group(function () {
            Route::get('teacher-requests', [TeacherRequestController::class, 'index'])->name('teacher-requests.index');
            Route::post('teacher-requests/{user}/approve', [TeacherRequestController::class, 'approve'])->name('teacher-requests.approve');
            Route::post('teacher-requests/{user}/reject', [TeacherRequestController::class, 'reject'])->name('teacher-requests.reject');
        });

        Route::middleware('can:monetisation.manage')->group(function () {
            Route::get('billing', [BillingAdminController::class, 'index'])->name('billing');
            Route::post('billing/payments', [BillingAdminController::class, 'record'])->name('billing.record');
        });

        Route::middleware('can:content.manage')->group(function () {
            Route::get('courses', [CourseAdminController::class, 'index'])->name('courses');
            Route::post('courses', [CourseAdminController::class, 'store'])->name('courses.store');
            Route::get('courses/{course:id}', [CourseAdminController::class, 'show'])->name('courses.show');
            Route::put('courses/{course:id}', [CourseAdminController::class, 'update'])->name('courses.update');
            Route::post('courses/{course:id}/lessons', [LessonAdminController::class, 'store'])->name('courses.lessons.store');

            Route::get('lessons', [LessonAdminController::class, 'index'])->name('lessons');
            Route::get('lessons/{lesson:id}', [LessonAdminController::class, 'show'])->name('lessons.show');
            Route::put('lessons/{lesson:id}', [LessonAdminController::class, 'update'])->name('lessons.update');
        });

        Route::middleware('can:gamification.manage')->group(function () {
            Route::get('challenges', [ChallengeAdminController::class, 'index'])->name('challenges');
            Route::post('challenges/generate', [ChallengeAdminController::class, 'generate'])->name('challenges.generate');
            Route::put('challenges/{challenge:id}', [ChallengeAdminController::class, 'update'])->name('challenges.update');

            Route::get('achievements', [AchievementAdminController::class, 'index'])->name('achievements');
            Route::put('achievements/{achievement:id}', [AchievementAdminController::class, 'updateAchievement'])->name('achievements.update');
            Route::put('xp-rules/{xpRule:id}', [AchievementAdminController::class, 'updateXpRule'])->name('xp-rules.update');
            Route::put('levels/{level:id}', [AchievementAdminController::class, 'updateLevel'])->name('levels.update');
        });

        Route::get('analytics', AnalyticsController::class)->name('analytics');

        /*
        | Owner only. Changing money or secrets needs the password again
        | (asked at most every 15 minutes).
        */
        Route::middleware(['can:settings.manage', 'password.confirm:password.confirm,900'])
            ->prefix('settings')
            ->name('settings')
            ->group(function () {
                Route::get('/', [SettingsController::class, 'index'])->name('');
                Route::put('general', [SettingsController::class, 'updateGeneral'])->name('.general');

                Route::get('payments', [PaymentSettingsController::class, 'show'])->name('.payments');
                Route::put('payments', [PaymentSettingsController::class, 'update'])->name('.payments.update');
                Route::delete('payments/{gateway}', [PaymentSettingsController::class, 'destroy'])
                    ->whereIn('gateway', ['paypal', 'paynow'])
                    ->name('.payments.destroy');
                Route::post('payments/test-paypal', [PaymentSettingsController::class, 'testPayPal'])
                    ->middleware('throttle:10,1')
                    ->name('.payments.test-paypal');

                Route::get('ads', [AdsSettingsController::class, 'show'])->name('.ads');
                Route::put('ads', [AdsSettingsController::class, 'update'])->name('.ads.update');

                Route::middleware('can:plans.manage')->group(function () {
                    Route::get('plans', [PlanController::class, 'index'])->name('.plans');
                    Route::post('plans', [PlanController::class, 'store'])->name('.plans.store');
                    Route::put('plans/{plan}', [PlanController::class, 'update'])->name('.plans.update');
                });
            });
    });
