<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VnrLabs\Beehive\PlatformAuditUi\AuditController;

Route::middleware(array_values(array_unique(['web', 'auth', ...config('platform-audit-ui.routes.middleware')])))
    ->prefix(config('platform-audit-ui.routes.prefix'))
    ->name('platform-audit-ui.')
    ->group(static function (): void {
        Route::get('/', [AuditController::class, 'history'])->name('history');
        Route::get('options', [AuditController::class, 'options'])->name('options');
        Route::get('{entry}', [AuditController::class, 'entry'])->name('entry');
    });
