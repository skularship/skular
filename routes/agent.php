<?php

use App\Http\Controllers\SupportAgentController;
use App\Http\Middleware\AuthenticateSupportAgent;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

// Feedback T3 (2026-12-08): the nightly repair agent reads verified Tanya / lapor tickets (redacted) and reports back
// what it fixed on staging. Bearer token only (config support.agent.token), loaded outside the web group, see
// bootstrap/app.php. It can never resolve a ticket: a person checks staging and marks it fixed in Filament.
Route::middleware([AuthenticateSupportAgent::class, SubstituteBindings::class])->prefix('agent/support')->name('agent.support.')->group(function (): void {
    Route::get('tickets', [SupportAgentController::class, 'index'])->name('index');
    Route::post('tickets/{ticket}', [SupportAgentController::class, 'update'])->whereNumber('ticket')->name('update');
    // Objektif 3 (keputusan Farhan 2026-12-08): the same "5 hal yang perlu diperbaiki hari ini" the dashboard shows.
    Route::get('digest', [SupportAgentController::class, 'digest'])->name('digest');
});
