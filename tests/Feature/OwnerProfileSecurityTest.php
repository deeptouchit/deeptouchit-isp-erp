<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\Security\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class OwnerProfileSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createOwner(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Platform Owner',
            'email' => 'owner@example.com',
            'password' => Hash::make('StrongPass#123'),
            'role' => 'owner',
            'status' => 'active',
            'tenant_id' => null,
            'email_verified_at' => null,
        ], $overrides));
    }

    public function test_owner_can_view_profile_with_verification_and_2fa_sections(): void
    {
        $owner = $this->createOwner();

        $response = $this->actingAs($owner)->get(route('owner.profile.edit'));

        $response->assertOk();
        $response->assertSee('Email Verification');
        $response->assertSee('Send Verification Link');
        $response->assertSee('Two-Factor Authentication (TOTP)');
        $response->assertSee('Set Up 2FA');
    }

    public function test_owner_can_send_and_confirm_email_verification_link(): void
    {
        Mail::fake();
        $owner = $this->createOwner(['email_verified_at' => null]);

        $sendResponse = $this->actingAs($owner)
            ->post(route('owner.profile.email.verify.send'));

        $sendResponse->assertRedirect(route('owner.profile.edit'));
        $sendResponse->assertSessionHas('success');

        $signedUrl = URL::temporarySignedRoute(
            'owner.profile.email.verify',
            now()->addMinutes(30),
            [
                'id' => $owner->id,
                'hash' => sha1(strtolower((string) $owner->email)),
            ]
        );

        $verifyResponse = $this->actingAs($owner)->get($signedUrl);

        $verifyResponse->assertRedirect(route('owner.profile.edit'));
        $verifyResponse->assertSessionHas('success');
        $this->assertNotNull($owner->fresh()->email_verified_at);
    }

    public function test_changing_owner_email_resets_email_verified_at(): void
    {
        $owner = $this->createOwner(['email_verified_at' => now()]);

        $response = $this->actingAs($owner)->put(route('owner.profile.update'), [
            'name' => 'Platform Owner',
            'email' => 'new-owner@example.com',
            'phone' => '01700000000',
        ]);

        $response->assertRedirect(route('owner.profile.edit'));
        $owner->refresh();
        $this->assertSame('new-owner@example.com', $owner->email);
        $this->assertNull($owner->email_verified_at);
    }

    public function test_owner_can_start_confirm_and_disable_personal_totp_2fa(): void
    {
        Setting::set('enforce_2fa_admins', '0', 'security', null);
        $owner = $this->createOwner();

        // Start setup
        $start = $this->actingAs($owner)->post(route('owner.profile.2fa.start'));
        $start->assertRedirect(route('owner.profile.edit'));

        $secret = (string) session()->get(TwoFactorService::SESSION_PENDING_SECRET_KEY);
        $this->assertNotEmpty($secret);

        // Wrong code fails with inline error
        $fail = $this->actingAs($owner)->post(route('owner.profile.2fa.confirm'), [
            'code' => '000000',
        ]);
        $fail->assertSessionHasErrors(['code']);
        $this->assertFalse($owner->fresh()->hasTwoFactorEnabled());

        // Valid TOTP code confirms
        $validCode = app(TwoFactorService::class)->generateTotpCode($secret);
        $confirm = $this->actingAs($owner)->post(route('owner.profile.2fa.confirm'), [
            'code' => $validCode,
        ]);
        $confirm->assertRedirect(route('owner.profile.edit'));
        $confirm->assertSessionHas('success');
        $this->assertTrue($owner->fresh()->hasTwoFactorEnabled());

        // Disable requires current password
        $disableFail = $this->actingAs($owner)->post(route('owner.profile.2fa.disable'), [
            'two_factor_current_password' => 'wrong-password',
        ]);
        $disableFail->assertSessionHasErrors(['two_factor_current_password']);
        $this->assertTrue($owner->fresh()->hasTwoFactorEnabled());

        $disableOk = $this->actingAs($owner)->post(route('owner.profile.2fa.disable'), [
            'two_factor_current_password' => 'StrongPass#123',
        ]);
        $disableOk->assertRedirect(route('owner.profile.edit'));
        $this->assertFalse($owner->fresh()->hasTwoFactorEnabled());
    }

    public function test_personal_2fa_redirects_to_challenge_even_when_global_enforce_is_off(): void
    {
        Setting::set('enforce_2fa_admins', '0', 'security', null);
        $owner = $this->createOwner();
        $service = app(TwoFactorService::class);
        $service->storeConfirmedSecret($owner, $service->generateSecret());

        $response = $this->actingAs($owner)->get(route('owner.profile.edit'));

        $response->assertRedirect(route('security.2fa.challenge'));
    }
}
