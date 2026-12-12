<?php

// ألصقيها في routes/api.php

use App\Http\Controllers\Api\ReviewController;
use Illuminate\Support\Facades\Route;

Route::middleware('users.auth')->group(function () {
    Route::get('/reviews', [ReviewController::class, 'index']);
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::patch('/reviews/{review}', [ReviewController::class, 'update']);
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy']);
    Route::patch('/reviews/{review}/toggle-hidden', [ReviewController::class, 'toggleHidden']);
    Route::post('/reviews/{review}/reports', [ReviewController::class, 'report']);
});
