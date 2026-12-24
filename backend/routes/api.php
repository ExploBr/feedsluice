<?php

use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Resources\UserMainResource;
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
            Route::post('/project/create', [DashboardController::class, 'createProject']);
        });
    });
});