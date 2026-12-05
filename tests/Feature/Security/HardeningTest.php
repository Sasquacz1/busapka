<?php

namespace Tests\Feature\Security;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_present(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'same-origin')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("'nonce-", $csp);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_self_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Intruz',
            'email' => 'intruz@example.com',
            'password' => 'bardzo-dlugie-haslo-2026',
            'password_confirmation' => 'bardzo-dlugie-haslo-2026',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'intruz@example.com']);
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_unknown_email_gets_the_same_error_as_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'zle-haslo-123'])
            ->assertSessionHasErrors('email');
        $wrongPasswordMessage = session('errors')->first('email');

        $this->flushSession();

        $this->post(route('login.store'), ['email' => 'nikt@example.com', 'password' => 'zle-haslo-123'])
            ->assertSessionHasErrors('email');
        $unknownEmailMessage = session('errors')->first('email');

        $this->assertSame($wrongPasswordMessage, $unknownEmailMessage);
        $this->assertGuest();
    }

    public function test_session_of_a_deactivated_user_is_terminated(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->actingAs($user);
        $this->get(route('dashboard'))->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_recorded_in_the_audit_log_without_the_password(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'zle-haslo-123']);

        $entry = AuditLog::query()->where('event', 'auth.failed')->latest('id')->first();
        $this->assertNotNull($entry);
        $this->assertStringNotContainsString('zle-haslo-123', json_encode($entry->context) ?: '');
    }

    public function test_audit_log_entries_cannot_be_changed_or_deleted(): void
    {
        $entry = AuditLog::create(['occurred_at' => now(), 'event' => 'test.event']);

        try {
            $entry->update(['event' => 'tampered']);
            $this->fail('Audit entry was updated.');
        } catch (LogicException) {
            // oczekiwane
        }

        $this->expectException(LogicException::class);
        $entry->delete();
    }

    public function test_csp_report_endpoint_accepts_reports_without_csrf_token(): void
    {
        $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'],
            json_encode(['csp-report' => ['document-uri' => 'https://busapka.test/', 'violated-directive' => 'script-src']]),
        )->assertNoContent();
    }
}
