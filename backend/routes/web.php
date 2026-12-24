<?php

use Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess;
use Dedoc\Scramble\Scramble;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return ['Laravel' => app()->version()];
});
 
Route::prefix('api/v1')->group(function () {
    require __DIR__ . '/auth.php';
});

Route::prefix('admin')
    ->middleware(['web', Authenticate::class, RestrictedDocsAccess::class])
    ->group(function () {
        Scramble::registerUiRoute(path: 'docs/v1', api: 'v1');
        Scramble::registerJsonSpecificationRoute(path: 'docs/v1.json', api: 'v1');

        // Для будущей v2:
        // Scramble::registerUiRoute(path: 'docs/v2', api: 'v2');
        // Scramble::registerJsonSpecificationRoute(path: 'docs/v2.json', api: 'v2');
    });