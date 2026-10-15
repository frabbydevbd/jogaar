<?php

namespace Tests\Feature\Mail;

use Tests\TestCase;

/**
 * `php artisan mail:test {to}` — see routes/console.php and
 * docs/DEPLOYMENT.md §5.
 */
class MailTestCommandTest extends TestCase
{
    public function test_it_succeeds_with_a_working_mailer(): void
    {
        config(['mail.default' => 'array']);

        $this->artisan('mail:test', ['to' => 'someone@example.com'])
            ->expectsOutputToContain('Sent.')
            ->assertExitCode(0);

        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertSame('someone@example.com', $sent->first()->getEnvelope()->getRecipients()[0]->getAddress());
    }

    public function test_it_reports_the_transport_error_and_fails(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
        ]);

        $this->artisan('mail:test', ['to' => 'someone@example.com'])
            ->expectsOutputToContain('Failed:')
            ->assertExitCode(1);
    }
}
