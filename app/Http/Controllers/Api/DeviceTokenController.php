<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeviceTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $recipient = $this->resolveRecipient();
        if (! $recipient) {
            return response()->json(['success' => false, 'message' => __('Unauthenticated.')], 401);
        }

        $validated = $request->validate([
            'fcm_token' => ['required', 'string', 'min:20', 'max:1024'],
            'platform' => ['nullable', Rule::in(['android', 'ios', 'web'])],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $token = trim($validated['fcm_token']);
        $tenantId = $recipient->tenant_id ?? $request->attributes->get('resolved_tenant')?->id;

        $record = DeviceToken::query()->updateOrCreate(
            ['token_hash' => DeviceToken::hashToken($token)],
            [
                'tenant_id' => $tenantId ? (int) $tenantId : null,
                'authenticatable_type' => $recipient->getMorphClass(),
                'authenticatable_id' => $recipient->getKey(),
                'platform' => $validated['platform'] ?? 'android',
                'device_name' => isset($validated['device_name']) ? trim($validated['device_name']) : null,
                'fcm_token' => $token,
                'last_seen_at' => now(),
                'revoked_at' => null,
            ]
        );

        return response()->json([
            'success' => true,
            'id' => $record->id,
            'platform' => $record->platform,
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $recipient = $this->resolveRecipient();
        if (! $recipient) {
            return response()->json(['success' => false, 'message' => __('Unauthenticated.')], 401);
        }

        $validated = $request->validate([
            'fcm_token' => ['required', 'string', 'min:20', 'max:1024'],
        ]);

        $updated = DeviceToken::query()
            ->where('token_hash', DeviceToken::hashToken($validated['fcm_token']))
            ->where('authenticatable_type', $recipient->getMorphClass())
            ->where('authenticatable_id', $recipient->getKey())
            ->update(['revoked_at' => now()]);

        return response()->json([
            'success' => true,
            'revoked' => $updated > 0,
        ]);
    }

    private function resolveRecipient(): ?Model
    {
        $customer = auth('customer')->user();
        if ($customer instanceof Model) {
            return $customer;
        }

        $user = auth('web')->user();
        if ($user instanceof Model) {
            return $user;
        }

        return null;
    }
}
