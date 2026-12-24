<?php

use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\ProjectsController;
use App\Http\Resources\UserMainResource;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
 

Route::prefix('v1')->group(function () {
    //require __DIR__ . '/api/public.php';

    Route::middleware(['auth:sanctum'])->group(function () {
        // require __DIR__ . '/api/profile.php';

        Route::get('/user', function (Request $request) {
            $user = $request->user();
            return UserMainResource::make($user);
            $user->loadCount(['bookmarks'])->load(['profile.curator']);
            $user->unread_notifications_count = $user->unreadMessagesCount();
        });

        Route::prefix('dashboard')->group(function () {
            Route::get('/project/{project}', [ProjectsController::class, 'getProject'])->can('view', 'project');
            Route::post('/project/create', [ProjectsController::class, 'createProject']);
            Route::post('/project/{project}/feeds', [ProjectsController::class, 'createProjectFeed'])->can('update', 'project');
        });
    });
});