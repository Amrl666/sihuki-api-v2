<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ConsultationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\V1\ForumController;
use App\Http\Controllers\Api\V1\ContentController;
use App\Http\Controllers\Api\V1\LegalCaseController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\Admin\AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\AdminContentController;
use App\Http\Controllers\Api\V1\Admin\AdminProviderController;
use App\Http\Controllers\Api\V1\Admin\AdminUserController;
use App\Http\Controllers\Api\V1\Admin\AdminForumController;
use App\Http\Controllers\Api\V1\Admin\AdminLegalCaseController;
use App\Http\Controllers\Api\V1\Mitra\MitraProfileController;
use App\Http\Controllers\Api\V1\Mitra\MitraScheduleController;
use App\Http\Controllers\Api\V1\Mitra\MitraConsultationController;
use App\Http\Controllers\Api\V1\Mitra\MitraFinanceController;
use App\Http\Controllers\Api\V1\Mitra\MitraLegalCaseController;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
        Route::post('google', [AuthController::class, 'loginWithGoogle']);
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
        });
    });

    Route::get('categories', [ConsultationController::class, 'categories']);
    Route::get('providers', [ConsultationController::class, 'providers']);
    Route::middleware('auth:sanctum')->group(function () {
        // Consultations
        Route::get('consultations', [ConsultationController::class, 'index']);
        Route::get('consultations/active', [ConsultationController::class, 'active']);
        Route::post('consultations', [ConsultationController::class, 'store']);
        // Payments
        Route::get('payment/methods', [PaymentController::class, 'methods']);
        Route::post('payment/transactions', [PaymentController::class, 'create']);
        // Chat
        Route::get('consultations/{consultation}/messages', [ChatController::class, 'history']);
        Route::post('consultations/{consultation}/messages', [ChatController::class, 'send']);
        // Forum
        Route::get('forum/hot', [ForumController::class, 'hot']);
        Route::get('forum', [ForumController::class, 'index']);
        Route::get('forum/search', [ForumController::class, 'search']);
        Route::post('forum', [ForumController::class, 'store']);
        Route::post('forum/{thread}/like', [ForumController::class, 'like']);
        Route::post('forum/{thread}/comment', [ForumController::class, 'comment']);
        // Content
        Route::get('articles', [ContentController::class, 'articles']);
        Route::get('articles/search', [ContentController::class, 'search']);
        Route::post('articles/{article}/save', [ContentController::class, 'save']);
        Route::get('templates', [ContentController::class, 'templates']);
        Route::get('templates/{template}/download', [ContentController::class, 'download']);
        // Legal cases
        Route::get('cases/categories', [LegalCaseController::class, 'categories']);
        Route::get('cases', [LegalCaseController::class, 'index']);
        Route::post('cases', [LegalCaseController::class, 'store']);
        Route::get('cases/search', [LegalCaseController::class, 'search']);
        Route::get('cases/{case}', [LegalCaseController::class, 'show']);
        // Profile and Dashboard
        Route::get('profile', [ProfileController::class, 'me']);
        Route::patch('profile', [ProfileController::class, 'update']);
        Route::get('profile/stats', [ProfileController::class, 'stats']);
        Route::get('profile/downloaded-templates', [ProfileController::class, 'downloadedTemplates']);
        Route::get('dashboard', [ProfileController::class, 'dashboard']);

        // Admin routes
        Route::prefix('admin')->middleware(['is_admin'])->group(function () {
            Route::get('dashboard/stats', [AdminDashboardController::class, 'stats']);
            // Content management
            Route::get('content/articles', [AdminContentController::class, 'listArticles']);
            Route::post('content/articles', [AdminContentController::class, 'createArticle']);
            Route::get('content/articles/{article}', [AdminContentController::class, 'showArticle']);
            Route::patch('content/articles/{article}', [AdminContentController::class, 'updateArticle']);
            Route::delete('content/articles/{article}', [AdminContentController::class, 'deleteArticle']);

            Route::get('content/templates', [AdminContentController::class, 'listTemplates']);
            Route::post('content/templates', [AdminContentController::class, 'createTemplate']);
            Route::get('content/templates/{template}', [AdminContentController::class, 'showTemplate']);
            Route::patch('content/templates/{template}', [AdminContentController::class, 'updateTemplate']);
            Route::delete('content/templates/{template}', [AdminContentController::class, 'deleteTemplate']);

            // Provider verification workflow
            Route::get('providers/pending', [AdminProviderController::class, 'pending']);
            Route::get('providers/{provider}', [AdminProviderController::class, 'show']);
            Route::post('providers/{provider}/approve', [AdminProviderController::class, 'approve']);
            Route::post('providers/{provider}/reject', [AdminProviderController::class, 'reject']);

            // User management
            Route::patch('users/{user}/disable', [AdminUserController::class, 'disable']);
            Route::patch('users/{user}/enable', [AdminUserController::class, 'enable']);

            // Forum moderation
            Route::delete('forum/threads/{thread}', [AdminForumController::class, 'deleteThread']);
            Route::delete('forum/posts/{post}', [AdminForumController::class, 'deletePost']);

            // Legal case management
            Route::get('legal-cases', [AdminLegalCaseController::class, 'index']);
            Route::get('legal-cases/dashboard', [AdminLegalCaseController::class, 'dashboard']);
            Route::get('legal-cases/providers/available', [AdminLegalCaseController::class, 'getAvailableProviders']);
            Route::get('legal-cases/{case}', [AdminLegalCaseController::class, 'show']);
            Route::post('legal-cases/{case}/escalate', [AdminLegalCaseController::class, 'escalate']);
            Route::post('legal-cases/{case}/assign', [AdminLegalCaseController::class, 'assign']);
            Route::post('legal-cases/{case}/reject', [AdminLegalCaseController::class, 'reject']);
        });

        // Mitra routes
        Route::prefix('mitra')->middleware(['is_provider'])->group(function () {
            // Profile & availability
            Route::get('profile', [MitraProfileController::class, 'show']);
            Route::patch('profile', [MitraProfileController::class, 'update']);
            Route::post('availability/online', [MitraProfileController::class, 'goOnline']);
            Route::post('availability/offline', [MitraProfileController::class, 'goOffline']);

            // Schedule
            Route::get('schedule', [MitraScheduleController::class, 'index']);
            Route::post('schedule', [MitraScheduleController::class, 'store']);
            Route::patch('schedule/{schedule}', [MitraScheduleController::class, 'update']);
            Route::delete('schedule/{schedule}', [MitraScheduleController::class, 'destroy']);

            // Consultations
            Route::get('consultations/new', [MitraConsultationController::class, 'newRequests']);
            Route::get('consultations/active', [MitraConsultationController::class, 'active']);
            Route::get('consultations/history', [MitraConsultationController::class, 'history']);
            Route::post('consultations/{consultation}/accept', [MitraConsultationController::class, 'accept']);
            Route::post('consultations/{consultation}/decline', [MitraConsultationController::class, 'decline']);
            Route::post('consultations/{consultation}/complete', [MitraConsultationController::class, 'complete']);

            // Legal case management
            Route::get('cases', [MitraLegalCaseController::class, 'index']);
            Route::get('cases/dashboard', [MitraLegalCaseController::class, 'dashboard']);
            Route::get('cases/{case}', [MitraLegalCaseController::class, 'show']);
            Route::patch('cases/{case}/progress', [MitraLegalCaseController::class, 'updateProgress']);

            // Finance
            Route::get('finance/summary', [MitraFinanceController::class, 'summary']);
        });
    });
    // Payment webhook (public from gateway)
    Route::post('payment/webhook', [PaymentController::class, 'webhook']);
});


