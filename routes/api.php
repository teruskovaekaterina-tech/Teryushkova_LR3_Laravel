<?php

use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\LaureateController;
use App\Http\Middleware\LoadApiFriendIds;
use Illuminate\Support\Facades\Route;

// All endpoints require a Passport OAuth2 Bearer token.
Route::middleware(['auth:api', LoadApiFriendIds::class])->group(function () {
    Route::get('/laureates', [LaureateController::class, 'index'])->name('api.laureates.index');
    Route::get('/laureates/{laureate}', [LaureateController::class, 'show'])->name('api.laureates.show');
    Route::post('/laureates', [LaureateController::class, 'store'])->name('api.laureates.store');
    Route::put('/laureates/{laureate}', [LaureateController::class, 'update'])->name('api.laureates.update');

    Route::get('/comments', [CommentController::class, 'index'])->name('api.comments.index');
    Route::get('/comments/{comment}', [CommentController::class, 'show'])->name('api.comments.show');
    Route::post('/comments', [CommentController::class, 'store'])->name('api.comments.store');
    Route::put('/comments/{comment}', [CommentController::class, 'update'])->name('api.comments.update');
});
