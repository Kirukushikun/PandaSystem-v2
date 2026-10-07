<?php

use App\Http\Controllers\Api\EmployeeSyncController;
use Illuminate\Support\Facades\Route;

// Machine-to-machine only — no session, no CSRF, bearer-token auth per route.
// See App\Http\Controllers\Api\EmployeeSyncController for the auth check.
Route::get('/v1/employees', EmployeeSyncController::class)->name('api.v1.employees');
