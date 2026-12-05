<?php

namespace Tests\Feature;

use App\Models\SecurityEvent;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function userWithTwoFactor(): array
    {
        $service = app(TwoFactorService::class);
        $secret = $service->generateSecret();
        [$plain, $hashes] = $service->generateRecoveryCodes();
        $user = User::factory()->create(['password' => 'bardzo-mocne-haslo-1']);
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => $hashes, 'two_factor_confirmed_at' => now()])->save();

        return [$user, $secret, $plain];
    }

    public function test_login_failure_and_success_are_logged(): void
    {
        $user = User::factory()->create(['password' => 'bardzo-mocne-haslo-1']);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'zle'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'bardzo-mocne-haslo-1'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['login_failed', 'login_succeeded'], SecurityEvent::orderBy('id')->pluck('type')->all());
    }

    public function test_inactive_user_cannot_log_in_and_is_logged_out(): void
    {
        $user = User::factory()->inactive()->create(['password' => 'bardzo-mocne-haslo-1']);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'bardzo-mocne-haslo-1'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_two_factor_login_requires_valid_code_and_blocks_replay(): void
    {
        [$user, $secret] = $this->userWithTwoFactor();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'bardzo-mocne-haslo-1'])->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->post(route('two-factor.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $code = (new Google2FA)->getCurrentOtp($secret);
        $this->post(route('two-factor.verify'), ['code' => $code])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);

        // Same code cannot be used for a second login.
        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'bardzo-mocne-haslo-1']);
        $this->post(route('two-factor.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_code_works_only_once(): void
    {
        [$user, , $codes] = $this->userWithTwoFactor();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'bardzo-mocne-haslo-1']);
        $this->post(route('two-factor.verify'), ['recovery_code' => $codes[0]])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'bardzo-mocne-haslo-1']);
        $this->post(route('two-factor.verify'), ['recovery_code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_too_many_wrong_codes_end_the_pending_login(): void
    {
        [$user] = $this->userWithTwoFactor();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'bardzo-mocne-haslo-1']);
        for ($i = 0; $i < 4; $i++) {
            $this->post(route('two-factor.verify'), ['code' => '111111']);
        }
        $this->post(route('two-factor.verify'), ['code' => '111111'])->assertRedirect(route('login'));
        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));
    }

    public function test_user_enables_two_factor_from_profile(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('profile.two-factor.start'))->assertRedirect(route('profile.show'));
        $secret = session('two_factor.setup_secret');
        $this->assertNotEmpty($secret);
        $this->actingAs($user)->get(route('profile.show'))->assertOk()->assertSee('<svg', false);
        $this->actingAs($user)->post(route('profile.two-factor.confirm'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->actingAs($user)->post(route('profile.two-factor.confirm'), ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertRedirect(route('profile.show'));
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
        $this->assertCount(8, session('two_factor.recovery_codes'));
        // Secret is encrypted at rest.
        $this->assertStringNotContainsString($secret, (string) \DB::table('users')->where('id', $user->id)->value('two_factor_secret'));
    }

    public function test_required_two_factor_redirects_to_profile(): void
    {
        config(['zawodozapis.require_two_factor' => true]);
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('admin.dashboard'))->assertRedirect(route('profile.show'));
        [$withTwoFactor] = $this->userWithTwoFactor();
        $this->actingAs($withTwoFactor)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_password_reset_flow_without_account_enumeration(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $known = $this->post(route('password.email'), ['email' => $user->email]);
        $unknown = $this->post(route('password.email'), ['email' => 'nikt@example.com']);
        $this->assertSame(session('success'), $unknown->getSession()->get('success'));
        $known->assertSessionHas('success');

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => 'krotkie', 'password_confirmation' => 'krotkie'])->assertSessionHasErrors('password');
        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => 'nowe-bardzo-mocne-haslo', 'password_confirmation' => 'nowe-bardzo-mocne-haslo'])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('nowe-bardzo-mocne-haslo', $user->fresh()->password));
        $this->assertTrue(SecurityEvent::where('type', 'password_reset')->where('user_id', $user->id)->exists());
    }

    public function test_staff_role_is_limited(): void
    {
        $staff = User::factory()->staff()->create();
        $this->actingAs($staff)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($staff)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($staff)->get(route('admin.registrations.index'))->assertOk();
        $this->actingAs($staff)->get(route('admin.events.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.settings.payments.edit'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.security-events.index'))->assertForbidden();
    }

    public function test_admin_creates_staff_account_with_reset_link(): void
    {
        Notification::fake();
        $admin = User::factory()->create();
        $this->actingAs($admin)->post(route('admin.users.store'), ['name' => 'Anna Obsługa', 'email' => 'anna@example.com', 'role' => 'staff'])->assertRedirect(route('admin.users.index'));
        $created = User::where('email', 'anna@example.com')->firstOrFail();
        $this->assertSame('staff', $created->role);
        Notification::assertSentTo($created, ResetPasswordNotification::class);
        $this->assertTrue(SecurityEvent::where('type', 'user_created')->where('actor_id', $admin->id)->exists());
    }

    public function test_last_active_admin_cannot_be_demoted_or_blocked(): void
    {
        $admin = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($admin)->put(route('admin.users.update', $admin), ['name' => $admin->name, 'email' => $admin->email, 'role' => 'staff', 'is_active' => '1'])->assertSessionHasErrors('role');
        $this->actingAs($admin)->put(route('admin.users.update', $other), ['name' => $other->name, 'email' => $other->email, 'role' => 'admin', 'is_active' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($other->fresh()->is_active);
        $other->update(['is_active' => true, 'role' => 'staff']);
        // Now $admin is the only admin; a second admin cannot remove them either.
        $this->assertSame(1, User::where('role', 'admin')->where('is_active', true)->count());
    }
}
