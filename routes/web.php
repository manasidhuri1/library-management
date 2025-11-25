<?php

use Illuminate\Support\Facades\Route;

Route::get('/register', function () {
    return view('register');
})->name('register');

Route::get('/login', function () {
    return view('login');
})->name('login');

Route::get('/dashboard', function () {
    return view('dashboard');
})->name('dashboard')->middleware('auth');


Route::get('/dashboard', function () {
    return view('dashboard');
})->name('dashboard');

Route::get('/borrowed-books', function () {
    return view('borrowed-books');
})->name('borrowed-books');//->middleware('auth')