<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Test-only Routes
|--------------------------------------------------------------------------
|
| Loaded by RouteServiceProvider in the testing environment only. They let
| feature tests prove that Permission keys work with `can:` middleware.
| Deliberately outside `verified` and `approved`, so the Gate itself is
| what refuses a User who isn't Approved.
|
*/
Route::middleware(['auth', 'can:payroll.edit'])
    ->get('/_test/can/payroll.edit', fn () => 'allowed');
