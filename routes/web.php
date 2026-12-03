<?php

use Illuminate\Support\Facades\Route;
use Tekwing\Msg91Notifier\Http\Controllers\Msg91SettingsController;

Route::prefix(config('msg91-notifier.ui.prefix', 'admin/msg91'))
    ->middleware(config('msg91-notifier.ui.middleware', ['web']))
    ->name('admin.msg91.')
    ->group(function () {
        Route::get('/', [Msg91SettingsController::class, 'index'])->name('index');
        Route::put('/channels/{channel}', [Msg91SettingsController::class, 'updateChannel'])->name('channels.update');
        Route::post('/templates', [Msg91SettingsController::class, 'storeTemplate'])->name('templates.store');
        Route::patch('/templates/{template}/toggle', [Msg91SettingsController::class, 'toggleTemplate'])->name('templates.toggle');
        Route::post('/templates/{template}/test', [Msg91SettingsController::class, 'sendTest'])->name('templates.test');
        Route::delete('/templates/{template}', [Msg91SettingsController::class, 'destroyTemplate'])->name('templates.destroy');
    });