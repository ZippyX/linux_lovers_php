<?php

use App\Http\Controllers\VoteController;
use Illuminate\Support\Facades\Route;

// Определяем маршруты с правильными именами
Route::get('/', [VoteController::class, 'index'])->name('home');
Route::get('/results', [VoteController::class, 'results'])->name('results');
Route::post('/vote', [VoteController::class, 'vote'])->name('vote');

// Если нужно, можно добавить маршрут для отладки
Route::get('/debug-routes', function() {
    return array_keys(Route::getRoutes()->getRoutesByName());
});