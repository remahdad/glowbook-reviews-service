<?php

// ألصقيها في routes/web.php

use App\Http\Controllers\ReviewPageController;
use Illuminate\Support\Facades\Route;

// تبديل اللغة (عربي/إنجليزي)
Route::get('/lang/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['ar', 'en']), 404);
    session(['locale' => $locale]);
    return back();
});

Route::middleware('users.auth')->group(function () {
    // العميلة
    Route::get('/reviews/my', [ReviewPageController::class, 'my']);
    Route::get('/reviews/create', [ReviewPageController::class, 'create']);
    Route::post('/reviews', [ReviewPageController::class, 'store']);
    Route::get('/reviews/{review}/edit', [ReviewPageController::class, 'edit']);
    Route::patch('/reviews/{review}', [ReviewPageController::class, 'update']);
    Route::delete('/reviews/{review}', [ReviewPageController::class, 'destroy']);

    // الأدمن
    Route::get('/admin/reviews', [ReviewPageController::class, 'admin']);
    Route::patch('/reviews/{review}/toggle-hidden', [ReviewPageController::class, 'toggleHidden']);
});