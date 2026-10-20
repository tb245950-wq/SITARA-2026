<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('auth')]
final class LocalStaffHelpTest extends TestCase
{
    private string $password;

    protected function setUp(): void
    {
        parent::setUp();
        if (! preg_match('/^sitara_p3_[a-f0-9]{12}$/', DB::connection()->getDatabaseName())) {
            throw new \RuntimeException('New disposable auth database required');
        }
        DB::beginTransaction();
        $this->app['env'] = 'local'; // Also enforces actual CSRF middleware, not test bypass.
        config(['local_demo.enabled' => true, 'cache.default' => 'array', 'cache.stores.local_staff.driver' => 'array']);
        foreach (['login:', 'recovery:request:', 'recovery:reset:', 'support:read:', 'support:write:'] as $prefix) {
            RateLimiter::clear($prefix.hash('sha256', '127.0.0.1'));
        }
        $this->password = bin2hex(random_bytes(24));
        foreach (array_keys(config('local_demo.accounts')) as $email) {
            User::create(['email' => $email, 'password' => $this->password]);
        }
        $this->withSession(['_token' => 'synthetic-help-csrf'])->withHeader('X-CSRF-TOKEN', 'synthetic-help-csrf');
        $this->followBrowserSession();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function followBrowserSession(): void
    {
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $this->withHeader('X-CSRF-TOKEN', session()->token());
    }

    private function resetLink(string $email): array
    {
        $this->postJson('/api/auth/forgot-password', ['email' => $email])->assertStatus(202);
        $encrypted = Cache::store('local_staff')->get('demo-mail:'.hash('sha256', $email));
        $this->assertIsString($encrypted);
        $this->assertStringNotContainsString('reset-password#', $encrypted);
        $mail = json_decode(Crypt::decryptString($encrypted), true);
        parse_str(parse_url($mail['url'], PHP_URL_FRAGMENT), $link);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $link['token']);

        return $link;
    }

    public function test_unknown_email_is_generic_and_link_is_private(): void
    {
        $known = $this->postJson('/api/auth/forgot-password', ['email' => 'admin.demo@example.invalid'])->assertStatus(202);
        $unknown = $this->postJson('/api/auth/forgot-password', ['email' => 'nobody@example.invalid'])->assertStatus(202);
        $this->assertSame($known->json(), $unknown->json());
        $this->assertStringNotContainsString('token', $known->getContent());
        $this->assertFalse(Cache::store('local_staff')->has('demo-mail:'.hash('sha256', 'nobody@example.invalid')));
    }

    public function test_reset_is_one_time_changes_hash_and_audit_contains_no_secret(): void
    {
        $link = $this->resetLink('terapis.demo@example.invalid');
        $user = User::where('email', $link['email'])->first();
        $this->assertTrue(Password::broker('local_staff')->tokenExists($user, $link['token']));
        $new = 'replacement-synthetic-password-123';
        $body = $link + ['password' => $new, 'password_confirmation' => $new];
        $this->postJson('/api/auth/reset-password', $body)->assertOk();
        $this->assertTrue(Hash::check($new, $user->fresh()->password));
        $this->assertFalse(Hash::check($this->password, $user->fresh()->password));
        $this->postJson('/api/auth/reset-password', $body)->assertStatus(422);
        $audit = json_encode(DB::table('security_audit_events')->get());
        $this->assertStringNotContainsString($new, $audit);
        $this->assertStringNotContainsString($link['token'], $audit);
        $this->assertFalse(Cache::store('local_staff')->has('demo-mail:'.hash('sha256', $link['email'])));
    }

    public function test_expired_and_wrong_email_links_cannot_reset(): void
    {
        $link = $this->resetLink('psikolog.demo@example.invalid');
        $body = $link + ['password' => 'new-synthetic-password-123', 'password_confirmation' => 'new-synthetic-password-123'];
        $this->postJson('/api/auth/reset-password', array_replace($body, ['email' => 'admin.demo@example.invalid']))->assertStatus(422);
        $this->travel(16)->minutes();
        $this->postJson('/api/auth/reset-password', $body)->assertStatus(422);
    }

    public function test_recovery_requires_csrf_and_throttles_requests(): void
    {
        $this->withHeader('X-CSRF-TOKEN', 'wrong')->postJson('/api/auth/forgot-password', ['email' => 'admin.demo@example.invalid'])->assertStatus(419);
        $this->withHeader('X-CSRF-TOKEN', 'synthetic-help-csrf');
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/forgot-password', ['email' => 'nobody@example.invalid'])->assertStatus(202);
        }
        $this->postJson('/api/auth/forgot-password', ['email' => 'admin.demo@example.invalid'])->assertStatus(429);
    }

    public function test_disabled_or_production_features_fail_closed(): void
    {
        config(['local_demo.enabled' => false]);
        $this->getJson('/api/support/status')->assertNotFound();
        $this->postJson('/api/auth/forgot-password', ['email' => 'admin.demo@example.invalid'])->assertNotFound();
        config(['local_demo.enabled' => true]);
        $this->app['env'] = 'production';
        $this->getJson('/api/support/status')->assertNotFound();
    }

    public function test_only_server_demo_identity_sets_preview_without_clinical_permissions(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'terapis.demo@example.invalid', 'password' => $this->password, 'demo_workspace' => 'admin', 'permissions' => ['security.audit.read']])
            ->assertOk()->assertJsonPath('user.demo_workspace', 'tka');
        $this->followBrowserSession();
        $this->getJson('/api/security/audit')->assertForbidden();
        $this->getJson('/api/support/inbox')->assertForbidden();
        $this->postJson('/api/support/presence', ['online' => true])->assertForbidden();
    }

    public function test_offline_presence_expiry_and_non_admin_denial(): void
    {
        $this->getJson('/api/support/status')->assertJsonPath('online', false);
        $this->postJson('/api/support/messages', ['message' => 'Synthetic help'])->assertStatus(409);
        $admin = User::where('email', 'admin.demo@example.invalid')->first();
        $this->actingAs($admin, 'web')->postJson('/api/support/presence', ['online' => true])->assertNoContent();
        $this->getJson('/api/support/status')->assertJsonPath('online', true);
        $this->travel(46)->seconds();
        $this->getJson('/api/support/status')->assertJsonPath('online', false);
    }

    public function test_guest_sessions_are_isolated_and_only_admin_can_reply(): void
    {
        $admin = User::where('email', 'admin.demo@example.invalid')->first();
        $this->actingAs($admin, 'web')->postJson('/api/support/presence', ['online' => true])->assertNoContent();
        Auth::guard('web')->logout();
        Auth::forgetGuards();
        $this->postJson('/api/support/messages', ['message' => '<script>synthetic</script>'])->assertNoContent();
        $this->getJson('/api/support/conversation')->assertJsonCount(1, 'messages');
        $this->getJson('/api/support/inbox')->assertUnauthorized();
        $thread = Cache::store('local_staff')->get('support-index')[0];
        $this->assertStringNotContainsString('synthetic', Cache::store('local_staff')->get('support-thread:'.$thread));
        $this->withCookie(config('session.cookie'), Str::random(40));
        $this->getJson('/api/support/conversation')->assertJsonCount(0, 'messages');
        $this->actingAs($admin, 'web')->getJson('/api/support/inbox')->assertJsonCount(1, 'threads');
        $this->followBrowserSession();
        $this->postJson('/api/support/inbox/'.$thread.'/reply', ['message' => 'Synthetic reply'])->assertNoContent();
        $this->assertDatabaseHas('security_audit_events', ['event' => 'support_reply']);
    }
}
