<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RegisterUserController;
use App\Http\Controllers\Books\BookController;
use App\Http\Controllers\Books\BookBorrowingDetailsController;


// Public routes (5 requests per minute)
Route::middleware('throttle:login')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register-user', [RegisterUserController::class, 'store']);
});

// Authenticated users - can view books and borrow/return
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::get('/books', [BookController::class, 'index']);
    Route::get('/books/{id}', [BookController::class, 'show']);

        Route::get('/borrowed-books', [BookBorrowingDetailsController::class, 'myBorrowedBooks']);

    
    // Borrowing/Returning
    Route::post('/borrow', [BookBorrowingDetailsController::class, 'borrow']);
    Route::post('/return', [BookBorrowingDetailsController::class, 'return']);
    
    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);
});

// Librarian only - can manage books
Route::middleware(['auth:sanctum', 'role:librarian'])->group(function () {
    Route::post('/books', [BookController::class, 'store']);
    Route::put('/books/{id}', [BookController::class, 'update']);
    Route::delete('/books/{id}', [BookController::class, 'destroy']);
});

