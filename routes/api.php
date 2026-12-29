<?php

use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Controllers\Webhook\GitHubDeployWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes & Gateway Webhook Endpoints
|--------------------------------------------------------------------------
*/

// GitHub Auto-Deployment Webhook Endpoint
Route::post('/webhook/github-deploy', [GitHubDeployWebhookController::class, 'handle']);
Route::post('/github/webhook', [GitHubDeployWebhookController::class, 'handle']);

Route::prefix('webhooks/payment')->group(function () {
    Route::post('bkash', [PaymentWebhookController::class, 'handleBkashWebhook'])->name('api.webhook.bkash');
    Route::post('nagad', [PaymentWebhookController::class, 'handleNagadWebhook'])->name('api.webhook.nagad');
    Route::post('{gateway}', [PaymentWebhookController::class, 'handleGenericWebhook'])->name('api.webhook.generic');
});

// HMAC-signed domain ownership check for Cloudflare-proxied DNS verification
Route::get('/domain-verify-check', function (Request $request, \App\Services\Domain\DomainVerificationService $domainService) {
    $host = strtolower(trim((string) $request->getHost()));
    if (! $domainService->findTenantByHost($host)) {
        return response()->json(['ok' => false, 'host' => $host], 404);
    }

    $token = hash_hmac('sha256', $host, (string) config('app.key'));

    return response()->json(['ok' => true, 'host' => $host, 'token' => $token]);
})->middleware('throttle:30,1')->name('api.domain-verify-check');
