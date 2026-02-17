<?php

use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\DownloadController;
use App\Http\Controllers\ClientAgentController;
use Illuminate\Support\Facades\Route;

// Client management routes
Route::prefix('clients')->group(function () {
    Route::post('/register', [ClientController::class, 'register']);
    Route::get('/', [ClientController::class, 'index']);
    Route::get('/{clientId}', [ClientController::class, 'show']);
});

// Download management routes
Route::prefix('downloads')->group(function () {
    Route::post('/trigger', [DownloadController::class, 'trigger']);
    Route::get('/', [DownloadController::class, 'index']);
    Route::get('/{jobId}', [DownloadController::class, 'show']);
    Route::post('/{jobId}/cancel', [DownloadController::class, 'cancel']);
});

// Client agent endpoints (HTTP polling, not WebSocket)
Route::prefix('agent')->group(function () {
    Route::post('/register', [ClientAgentController::class, 'handleClientRegister']);
    Route::post('/heartbeat', [ClientAgentController::class, 'handleHeartbeat']);
    Route::post('/disconnect', [ClientAgentController::class, 'handleClientDisconnect']);
    Route::post('/download/start', [ClientAgentController::class, 'handleDownloadStart']);
    Route::post('/download/chunk', [ClientAgentController::class, 'handleDownloadChunk']);
    Route::post('/download/complete', [ClientAgentController::class, 'handleDownloadComplete']);
    Route::post('/download/error', [ClientAgentController::class, 'handleDownloadError']);
});
