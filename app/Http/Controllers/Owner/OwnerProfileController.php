<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\Security\SecurityLogService;
use App\Services\Security\SecurityPolicyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OwnerProfileController extends Controller
{
    public function __construct(
        protected SecurityLogService $securityLogService,
        protected SecurityPolicyService $securityPolicyService
    ) {}

    public function edit(Request $request)
    {
        $user = $request->user();
        $minLength = max(8, (int) $this->securityPolicyService->getSetting('min_password_length', '8'));
        $requireMixedCase = $this->securityPolicyService->getSetting('require_mixed_case', '0') === '1';
        $requireNumbersSymbols = $this->securityPolicyService->getSetting('require_numbers_symbols', '0') === '1';

        return view('owner.profile.index', compact(
            'user',
            'minLength',
            'requireMixedCase',
            'requireNumbersSymbols'
        ));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $user->name = trim($validated['name']);
        $user->email = strtolower(trim($validated['email']));
        $user->phone = filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null;

        $avatarChanged = false;
        if ($request->boolean('remove_avatar') && ! empty($user->avatar)) {
            $this->deleteOldAvatar($user->avatar);
            $user->avatar = null;
            $avatarChanged = true;
        }

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'png';
            }
            $filename = Str::uuid()->toString() . '.' . $ext;
            $storedPath = $file->storeAs('avatars/owners', $filename, 'public');

            if (! empty($user->avatar)) {
                $this->deleteOldAvatar($user->avatar);
            }
            $user->avatar = $storedPath;
            $avatarChanged = true;
        }

        $user->save();

        $this->securityLogService->log(
            eventType: 'owner_profile_updated',
            description: 'Platform Owner updated their account profile' . ($avatarChanged ? ' (including photo)' : '') . '.',
            severity: 'info',
            details: [
                'user_id' => $user->id,
                'avatar_changed' => $avatarChanged,
            ],
            status: 'resolved'
        );

        return redirect()->route('owner.profile.edit')->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', $this->securityPolicyService->passwordRule()],
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'password_changed_at' => now(),
        ])->save();

        $this->securityLogService->log(
            eventType: 'owner_password_changed',
            description: 'Platform Owner changed their account password.',
            severity: 'info',
            details: ['user_id' => $user->id],
            status: 'resolved'
        );

        return redirect()->route('owner.profile.edit')->with('success', 'Password changed successfully.');
    }

    private function deleteOldAvatar(string $path): void
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }
        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($normalized, 'avatars/owners/') && Storage::disk('public')->exists($normalized)) {
            Storage::disk('public')->delete($normalized);
        }
    }
}
