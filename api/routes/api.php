<?php

use App\Http\Controllers\ExpenseController;
use Illuminate\Support\Facades\Route;

Route::post('/receipts', [ExpenseController::class, 'scan'])->middleware('throttle:20,1');
Route::get('/summary', [ExpenseController::class, 'summary']);

Route::get('/expenses', [ExpenseController::class, 'index']);
Route::get('/expenses/{expense}', [ExpenseController::class, 'show']);
Route::patch('/expenses/{expense}', [ExpenseController::class, 'update']);
Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy']);
Route::get('/expenses/{expense}/receipt', [ExpenseController::class, 'receipt']);
