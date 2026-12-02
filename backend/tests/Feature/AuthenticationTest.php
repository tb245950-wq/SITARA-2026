<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('auth')]
final class AuthenticationTest extends TestCase
{
    private string $password;

    protected function setUp(): void
    {
        parent::setUp();
        if (! preg_match('/^sitara_p3_[a-f0-9]{12}$/', (string) DB::connection()->getDatabaseName())) {
            $this->markTestSkipped('Requires its explicitly named disposable Phase 3 PostgreSQL database.');
        }
        DB::beginTransaction();
        RateLimiter::clear('login:'.hash('sha256', '127.0.0.1'));
        // Enable real middleware checks; Laravel normally bypasses CSRF during tests.
        $this->app['env'] = 'csrf-testing';
        $this->password = bin2hex(random_bytes(24));
        User::create(['email' => 'dummy@example.invalid', 'password' => Hash::make($this->password)]);
        $this->withSession(['_token' => 'synthetic-csrf'])->withHeader('X-CSRF-TOKEN', 'synthetic-csrf');
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_login_regenerates_session_and_hides_sensitive_fields(): void
    {
        $old = session()->getId();
        $this->postJson('/api/auth/login', ['email' => 'dummy@example.invalid', 'password' => $this->password])
            ->assertOk()->assertExactJson(['user' => ['id' => User::first()->id, 'email' => 'dummy@example.invalid']]);
        $this->assertNotSame($old, session()->getId());
        $this->assertAuthenticated('web');
        $this->getJson('/api/auth/user')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame(1, DB::table('security_audit_events')->where('event', 'login_success')->count());
        $this->assertTrue(Hash::check($this->password, User::first()->password));
    }

    public function test_wrong_password_and_unknown_user_have_identical_errors(): void
    {
        $wrong = $this->postJson('/api/auth/login', ['email' => 'dummy@example.invalid', 'password' => 'incorrect-synthetic']);
        $unknown = $this->postJson('/api/auth/login', ['email' => 'unknown@example.invalid', 'password' => 'incorrect-synthetic']);
        $wrong->assertStatus(422);
        $unknown->assertStatus(422);
        $this->assertSame($wrong->json(), $unknown->json());
        $this->assertGuest();
        $this->assertSame(2, DB::table('security_audit_events')->where('event', 'login_failed')->count());
        $this->assertStringNotContainsString('incorrect-synthetic', json_encode(DB::table('security_audit_events')->get()));
    }

    public function test_login_is_throttled_even_when_identifiers_change(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', ['email' => "dummy{$i}@example.invalid", 'password' => 'incorrect-synthetic'])->assertStatus(422);
        }
        $this->postJson('/api/auth/login', ['email' => 'dummy@example.invalid', 'password' => $this->password])
            ->assertStatus(429)->assertHeader('Retry-After');
        $this->assertGuest();
    }

    public function test_csrf_is_required_even_with_same_origin_metadata(): void
    {
        $this->withHeader('X-CSRF-TOKEN', '')->withHeader('Sec-Fetch-Site', 'same-origin')
            ->postJson('/api/auth/login', ['email' => 'dummy@example.invalid', 'password' => $this->password])->assertStatus(419);
        $this->withHeader('X-CSRF-TOKEN', 'wrong')->postJson('/api/auth/login')->assertStatus(419);
        $this->assertGuest();
    }

    public function test_unauthenticated_and_default_deny_and_explicit_permission(): void
    {
        $this->getJson('/api/auth/user')->assertUnauthorized();
        $this->get('/api/auth/user')->assertUnauthorized()->assertJsonPath('error.status', 401);
        $user = User::first();
        $this->actingAs($user, 'web')->getJson('/api/security/audit')->assertForbidden();
        $this->assertFalse(Gate::forUser($user)->allows('unknown.permission'));
        $user->forceFill(['permissions' => ['security.audit.read']])->save();
        $this->getJson('/api/security/audit')->assertOk()->assertJsonCount(3, 'events');
    }

    public function test_logout_invalidates_session_and_rotates_csrf(): void
    {
        $this->actingAs(User::first(), 'web');
        $old = session()->getId();
        $token = session()->token();
        $this->postJson('/api/auth/logout')->assertNoContent();
        $this->assertGuest('web');
        $this->assertNotSame($old, session()->getId());
        $this->assertNotSame($token, session()->token());
        // Feature tests reuse the application; reset Sanctum's per-request guard cache.
        Auth::forgetGuards();
        $this->getJson('/api/auth/user')->assertUnauthorized();
        $this->assertSame(1, DB::table('security_audit_events')->where('event', 'logout')->count());
    }

    public function test_no_registration_or_bearer_token_authentication(): void
    {
        $this->postJson('/api/register')->assertNotFound();
        $this->withHeader('Authorization', 'Bearer synthetic-unsupported')->getJson('/api/auth/user')->assertUnauthorized();
    }

    public function test_invalid_input_is_audited_and_client_cannot_assign_permissions(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'invalid', 'password' => 'synthetic'])->assertStatus(422);
        $this->postJson('/api/auth/login', ['email' => 'dummy@example.invalid', 'password' => $this->password, 'permissions' => ['security.audit.read']])->assertOk();
        $this->getJson('/api/security/audit')->assertForbidden();
        $this->assertSame([], User::first()->permissions);
        $this->assertSame(1, DB::table('security_audit_events')->where('event', 'login_failed')->count());
    }

    public function test_draft_retention_removes_only_expired_events(): void
    {
        DB::table('security_audit_events')->insert([
            ['event' => 'login_failed', 'created_at' => now()->subDays(91)],
            ['event' => 'login_success', 'created_at' => now()->subDays(89)],
        ]);
        $this->artisan('security:prune-audit')->assertSuccessful();
        $this->assertSame(['login_success'], DB::table('security_audit_events')->pluck('event')->all());
    }

    public function test_audit_failure_does_not_leave_an_authenticated_session(): void
    {
        // Savepoint keeps PostgreSQL's failed statement from aborting the test transaction.
        DB::statement('ALTER TABLE security_audit_events RENAME TO audit_unavailable');
        DB::statement('SAVEPOINT audit_failure');
        $this->postJson('/api/auth/login', ['email' => 'dummy@example.invalid', 'password' => $this->password])->assertStatus(500);
        DB::statement('ROLLBACK TO SAVEPOINT audit_failure');
        $this->assertGuest('web');
        DB::statement('ALTER TABLE audit_unavailable RENAME TO security_audit_events');
    }

    public function test_cors_cookie_and_proxy_configuration(): void
    {
        $response = $this->get('/sanctum/csrf-cookie')->assertNoContent();
        $cookies = collect($response->headers->getCookies());
        $cookie = $cookies->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertNull($cookie->getDomain());
        $this->assertFalse($cookie->isSecure());
        $this->withHeaders(['Origin' => 'http://localhost:18080', 'Access-Control-Request-Method' => 'POST', 'Access-Control-Request-Headers' => 'X-XSRF-TOKEN'])
            ->options('/api/auth/login')->assertNoContent()->assertHeader('Access-Control-Allow-Credentials', 'true');
    }
}
