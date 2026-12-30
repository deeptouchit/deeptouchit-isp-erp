<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Email\PlatformMailService;
use App\Services\Security\SecurityLogService;
use App\Services\Security\SecurityPolicyService;
use App\Services\Security\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OwnerProfileController extends Controller
{
    public function __construct(
        protected SecurityLogService $securityLogService,
        protected SecurityPolicyService $securityPolicyService,
        protected TwoFactorService $twoFactorService
    ) {}

    public function edit(Request $request)
    {
        $user = $request->user();
        $minLength = $this->securityPolicyService->minPasswordLength();
        $requireMixedCase = Setting::get('require_mixed_case', '0', null) === '1';
        $requireNumbersSymbols = Setting::get('require_numbers_symbols', '0', null) === '1';

        $is2faEnforced = $this->twoFactorService->isEnforcedForAdmins();
        $primary2faMethod = $this->twoFactorService->primaryMethod();
        $has2faEnabled = $user->hasTwoFactorEnabled();
        $pending2faSecret = (! $has2faEnabled)
            ? (string) session()->get(TwoFactorService::SESSION_PENDING_SECRET_KEY, '')
            : '';
        $pending2faUri = $pending2faSecret !== ''
            ? $this->twoFactorService->getOtpAuthUri($user, $pending2faSecret)
            : null;

        return view('owner.profile.index', compact(
            'user',
            'minLength',
            'requireMixedCase',
            'requireNumbersSymbols',
            'is2faEnforced',
            'primary2faMethod',
            'has2faEnabled',
            'pending2faSecret',
            'pending2faUri'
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

        $newEmail = strtolower(trim($validated['email']));
        $emailChanged = strtolower((string) $user->email) !== $newEmail;

        $user->name = trim($validated['name']);
        $user->email = $newEmail;
        $user->phone = filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null;

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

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
            description: 'Platform Owner updated their account profile'
                . ($avatarChanged ? ' (including photo)' : '')
                . ($emailChanged ? ' (email changed, verification reset)' : '') . '.',
            severity: 'info',
            details: [
                'user_id' => $user->id,
                'avatar_changed' => $avatarChanged,
                'email_changed' => $emailChanged,
            ],
            status: 'resolved'
        );

        $message = $emailChanged
            ? __('Profile updated. Please verify your new email address.')
            : __('Profile updated successfully.');

        return redirect()->route('owner.profile.edit')->with('success', $message);
    }

    public function sendEmailVerification(Request $request)
    {
        $user = $request->user();

        if ($user->email_verified_at !== null) {
            return redirect()->route('owner.profile.edit')->with('success', __('Your email address is already verified.'));
        }

        if (empty($user->email)) {
            return redirect()->route('owner.profile.edit')->with('error', __('Please add an email address before requesting verification.'));
        }

        $verifyUrl = URL::temporarySignedRoute(
            'owner.profile.email.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1(strtolower((string) $user->email)),
            ]
        );

        $brand = trim((string) Setting::get('app_name', config('app.name', 'ISP Management'), null)) ?: 'ISP Management';
        $body = "Hello {$user->name},\n\nPlease verify your email address for {$brand} by opening the link below (valid for 60 minutes):\n\n{$verifyUrl}\n\nIf you did not request this, you can safely ignore this email.";

        try {
            app(PlatformMailService::class)->sendRaw(
                (string) $user->email,
                "{$brand} — Verify Your Email Address",
                $body
            );
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('owner.profile.edit')->with('error', __('Unable to send verification email. Please check mail settings.'));
        }

        $this->securityLogService->log(
            eventType: 'owner_email_verification_sent',
            description: 'Platform Owner requested an email verification link.',
            severity: 'info',
            details: ['user_id' => $user->id, 'email' => $user->email],
            status: 'resolved'
        );

        return redirect()->route('owner.profile.edit')->with('success', __('Verification link sent to your email address.'));
    }

    public function verifyEmail(Request $request, string $id, string $hash)
    {
        $user = $request->user();

        if ((string) $user->id !== (string) $id || ! hash_equals(sha1(strtolower((string) $user->email)), $hash)) {
            abort(403, __('This verification link does not match your account.'));
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();

            $this->securityLogService->log(
                eventType: 'owner_email_verified',
                description: 'Platform Owner verified their email address.',
                severity: 'info',
                details: ['user_id' => $user->id, 'email' => $user->email],
                status: 'resolved'
            );
        }

        return redirect()->route('owner.profile.edit')->with('success', __('Your email address has been verified successfully.'));
    }

    public function startTwoFactorSetup(Request $request)
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('owner.profile.edit')->with('success', __('Two-factor authentication is already enabled.'));
        }

        $secret = (string) session()->get(TwoFactorService::SESSION_PENDING_SECRET_KEY, '');
        if ($secret === '') {
            $secret = $this->twoFactorService->generateSecret();
            session()->put(TwoFactorService::SESSION_PENDING_SECRET_KEY, $secret);
        }

        return redirect()->route('owner.profile.edit')->with('success', __('Enter the secret key in your Authenticator app and confirm with a 6-digit code.'));
    }

    public function confirmTwoFactorSetup(Request $request)
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('owner.profile.edit')->with('success', __('Two-factor authentication is already enabled.'));
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $pendingSecret = (string) session()->get(TwoFactorService::SESSION_PENDING_SECRET_KEY, '');
        if ($pendingSecret === '') {
            return redirect()->route('owner.profile.edit')->with('error', __('Setup session expired. Please start 2FA setup again.'));
        }

        if (! $this->twoFactorService->verifyTotp($pendingSecret, $validated['code'])) {
            return back()->withErrors(['code' => __('The verification code is invalid or expired.')]);
        }

        $this->twoFactorService->storeConfirmedSecret($user, $pendingSecret);
        $this->twoFactorService->markSessionVerified($user);

        $this->securityLogService->log(
            eventType: 'owner_two_factor_enabled',
            description: 'Platform Owner enabled personal TOTP two-factor authentication.',
            severity: 'info',
            details: ['user_id' => $user->id, 'method' => 'totp'],
            status: 'resolved'
        );

        return redirect()->route('owner.profile.edit')->with('success', __('Two-factor authentication enabled successfully.'));
    }

    public function cancelTwoFactorSetup()
    {
        session()->forget(TwoFactorService::SESSION_PENDING_SECRET_KEY);

        return redirect()->route('owner.profile.edit');
    }

    public function disableTwoFactor(Request $request)
    {
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('owner.profile.edit');
        }

        $request->validate([
            'two_factor_current_password' => ['required', 'string', 'current_password'],
        ]);

        $this->twoFactorService->disableFor($user);

        $this->securityLogService->log(
            eventType: 'owner_two_factor_disabled',
            description: 'Platform Owner disabled/reset their personal TOTP two-factor authentication.',
            severity: 'warning',
            details: ['user_id' => $user->id],
            status: 'resolved'
        );

        $message = $this->twoFactorService->isEnforcedForAdmins()
            ? __('Authenticator reset. Global 2FA policy is active, so you will be asked to verify again.')
            : __('Two-factor authentication has been disabled.');

        return redirect()->route('owner.profile.edit')->with('success', $message);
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
