<?php

namespace Tests\Feature\Monitoring;

use App\Mail\ErrorAlertMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The alert throttle uses the file store; keep it off the real dev cache.

        config(['cache.stores.file.path' => storage_path('framework/testing/alert-cache')]);

        Cache::store('file')->flush();

        Route::get('/api/v1/_test/boom', fn () => throw new RuntimeException('Database exploded'));
        Route::get('/api/v1/_test/boom-elsewhere', fn () => throw new \LogicException('Another bug'));
    }

    public function test_an_unhandled_error_emails_the_configured_address_once_per_window(): void
    {
        Mail::fake();
        config(['app.error_alert_to' => ['ops@example.test']]);

        $this->getJson('/api/v1/_test/boom')->assertStatus(500);
        $this->getJson('/api/v1/_test/boom')->assertStatus(500); // same error again: throttled

        Mail::assertSent(ErrorAlertMail::class, 1);
        Mail::assertSent(ErrorAlertMail::class, function (ErrorAlertMail $mail) {
            return $mail->hasTo('ops@example.test')
                && str_contains($mail->subjectLine, 'RuntimeException: Database exploded')
                && str_contains($mail->body, 'GET ')
                && str_contains($mail->body, '/api/v1/_test/boom');
        });

        $this->getJson('/api/v1/_test/boom-elsewhere')->assertStatus(500); // a different error is sent
        Mail::assertSent(ErrorAlertMail::class, 2);
    }

    public function test_nothing_is_sent_when_no_address_is_configured(): void
    {
        Mail::fake();
        config(['app.error_alert_to' => []]);

        $this->getJson('/api/v1/_test/boom')->assertStatus(500);

        Mail::assertNothingSent();
    }

    public function test_not_found_and_validation_errors_never_alert(): void
    {
        Mail::fake();
        config(['app.error_alert_to' => ['ops@example.test']]);

        $this->getJson('/api/v1/problems/no-such-problem')->assertNotFound();
        $this->postJson('/api/v1/auth/login', [])->assertStatus(422);

        Mail::assertNothingSent();
    }
}
