<?php

declare(strict_types=1);

use App\Http\Controllers\SwitchLocaleController;
use Illuminate\Support\Facades\Route;

// La app no tiene sitio público: la raíz lleva al panel de administración.
Route::redirect('/', '/admin');

Route::get('/locale/{locale}', SwitchLocaleController::class)
    ->middleware('throttle:30,1')
    ->name('locale.switch');
