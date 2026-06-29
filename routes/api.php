<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EventApplicationController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\GroupTaskController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\StudyGroupController;
use App\Http\Controllers\Api\UploadController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'service' => 'genctek-atlas-api',
    'status' => 'ok',
    'endpoints' => [
        'health' => '/api/health',
        'events' => '/api/events',
        'projects' => '/api/projects',
        'login' => '/api/auth/login',
    ],
]));

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'service' => 'genctek-atlas-api',
    'timestamp' => now()->toISOString(),
]));

Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:20,1');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{event}', [EventController::class, 'show']);
Route::get('/projects', [ProjectController::class, 'index']);
Route::get('/projects/{project}', [ProjectController::class, 'show']);
Route::get('/locations/districts', [LocationController::class, 'districts']);
Route::get('/locations/schools', [LocationController::class, 'schools']);
Route::post('/event-applications', [EventApplicationController::class, 'store'])->middleware('throttle:20,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::patch('/auth/me', [AuthController::class, 'updateMe']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::post('/events', [EventController::class, 'store']);
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::post('/uploads', [UploadController::class, 'store']);
    Route::get('/dashboard', [DashboardController::class, 'show']);
    Route::get('/chat/websocket', function () {
        $configuredUrl = env('CHAT_WEBSOCKET_URL');
        $host = env('CHAT_WEBSOCKET_PUBLIC_HOST', env('CHAT_WEBSOCKET_HOST', '127.0.0.1'));
        $port = env('CHAT_WEBSOCKET_PORT', 6001);

        return response()->json([
            'data' => [
                'url' => $configuredUrl ?: "ws://{$host}:{$port}",
                'protocol' => 'genctek-chat-v1',
            ],
        ]);
    });

    Route::get('/groups', [StudyGroupController::class, 'index']);
    Route::post('/groups', [StudyGroupController::class, 'store']);
    Route::post('/groups/join', [StudyGroupController::class, 'join']);
    Route::get('/groups/{group}', [StudyGroupController::class, 'show']);
    Route::post('/groups/{group}/conversation', [ConversationController::class, 'group']);
    Route::post('/groups/{group}/announcements', [StudyGroupController::class, 'createAnnouncement']);
    Route::post('/groups/{group}/tasks', [StudyGroupController::class, 'createTask']);
    Route::patch('/tasks/{task}', [GroupTaskController::class, 'update']);

    Route::get('/conversations', [ConversationController::class, 'index']);
    Route::post('/conversations', [ConversationController::class, 'store']);
    Route::get('/conversations/{conversation}/messages', [ConversationController::class, 'messages']);
    Route::post('/conversations/{conversation}/messages', [ConversationController::class, 'sendMessage']);
    Route::patch('/messages/{message}/read', [MessageController::class, 'markRead']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead']);

    Route::prefix('/admin')->middleware('role:admin,coordinator,commission')->group(function (): void {
        Route::get('/pending', [AdminController::class, 'pending']);
        Route::get('/events', [AdminController::class, 'events']);
        Route::get('/projects', [AdminController::class, 'projects']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::patch('/users/{target}', [AdminController::class, 'updateUser']);
        Route::delete('/users/{target}', [AdminController::class, 'deleteUser'])->middleware('role:admin');
        Route::patch('/users/{target}/approve', [AdminController::class, 'approveUser']);
        Route::patch('/users/{target}/reject', [AdminController::class, 'rejectUser']);
        Route::patch('/users/{target}/representative', [AdminController::class, 'schoolRepresentative']);
        Route::patch('/users/{target}/role', [AdminController::class, 'updateUserRole'])->middleware('role:admin');

        Route::patch('/events/{event}/approve', [AdminController::class, 'approveEvent']);
        Route::patch('/events/{event}/reject', [AdminController::class, 'rejectEvent']);
        Route::patch('/events/{event}', [AdminController::class, 'updateEvent']);
        Route::delete('/events/{event}', [AdminController::class, 'deleteEvent'])->middleware('role:admin');
        Route::patch('/events/{event}/feature', [AdminController::class, 'featureEvent'])->middleware('role:admin');

        Route::patch('/projects/{project}/approve', [AdminController::class, 'approveProject']);
        Route::patch('/projects/{project}/reject', [AdminController::class, 'rejectProject']);
        Route::patch('/projects/{project}', [AdminController::class, 'updateProject']);
        Route::delete('/projects/{project}', [AdminController::class, 'deleteProject'])->middleware('role:admin');
        Route::patch('/projects/{project}/feature', [AdminController::class, 'featureProject'])->middleware('role:admin');

        Route::patch('/applications/{application}/approve', [AdminController::class, 'approveApplication']);
        Route::patch('/applications/{application}/reject', [AdminController::class, 'rejectApplication']);
    });
});
