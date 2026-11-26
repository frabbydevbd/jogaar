<?php

namespace Tests\Feature\Notification;

use App\Models\Problem;
use App\Models\Solution;
use App\Models\User;
use App\Notifications\NewSubmissionForReview;
use App\Notifications\ProblemStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailPreferencesAndAdminAlertsTest extends TestCase
{
    use RefreshDatabase;

    protected function submit(User $user): void
    {
        $this->actingAs($user)->postJson('/api/v1/problems', [
            'title' => 'Bazar prices change daily',
            'raw_submission' => 'Nobody knows the fair price at the bazar on a given day.',
        ])->assertCreated();
    }

    public function test_opted_out_users_get_in_app_notifications_but_no_email(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email_notifications' => false]);

        $this->submit($user);

        Notification::assertSentTo($user, ProblemStatusChanged::class, fn ($n, array $channels) => $channels === ['database']);
        Notification::assertNotSentTo($user, ProblemStatusChanged::class, fn ($n, array $channels) => in_array('mail', $channels, true));
    }

    public function test_user_can_toggle_notification_emails_from_their_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->putJson('/api/v1/user/notification-preferences', ['email_notifications' => false])
            ->assertOk()->assertJsonPath('data.email_notifications', false);
        $this->assertFalse($user->fresh()->email_notifications);

        $this->actingAs($user)->getJson('/api/v1/auth/me')->assertJsonPath('data.email_notifications', false);
    }

    public function test_every_notification_mail_carries_a_working_signed_unsubscribe_link(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->pendingReview()->create();

        $mail = (new ProblemStatusChanged($problem))->toMail($user);
        $line = collect($mail->outroLines)->merge($mail->introLines)->first(fn ($l) => str_contains((string) $l, 'Unsubscribe'));
        $this->assertNotNull($line);
        preg_match('/\((http[^)]+)\)/', (string) $line, $m);

        $this->get($m[1])->assertRedirect(config('app.frontend_url').'/email-unsubscribed');
        $this->assertFalse($user->fresh()->email_notifications);
    }

    public function test_an_unsigned_or_tampered_unsubscribe_link_is_rejected(): void
    {
        $attacker = User::factory()->create();
        $victim = User::factory()->create();

        $this->get("/api/v1/email/unsubscribe/{$victim->id}")->assertForbidden();
        // Re-using the attacker's own valid signature for someone else's id.
        $tampered = str_replace("/unsubscribe/{$attacker->id}", "/unsubscribe/{$victim->id}", URL::signedRoute('email.unsubscribe', ['user' => $attacker->id]));
        $this->get($tampered)->assertForbidden();

        $this->assertTrue($victim->fresh()->email_notifications);
    }

    public function test_admins_are_emailed_about_new_problems_and_solutions_even_if_opted_out(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create(['email_notifications' => false]);
        $inactiveAdmin = User::factory()->admin()->create(['status' => User::STATUS_INACTIVE]);
        $regular = User::factory()->create();

        $this->submit($regular);
        Notification::assertSentTo($admin, NewSubmissionForReview::class, fn ($n, array $channels) => $channels === ['mail']);

        $solution = Solution::factory()->for($regular)->create(['problem_id' => Problem::factory()->published()->create()->id]);
        $this->actingAs($regular)->postJson("/api/v1/my/solutions/{$solution->id}/submit")->assertOk();
        Notification::assertSentToTimes($admin, NewSubmissionForReview::class, 2);

        Notification::assertNotSentTo($inactiveAdmin, NewSubmissionForReview::class);
        Notification::assertNotSentTo($regular, NewSubmissionForReview::class);
    }

    public function test_admin_alert_links_to_the_admin_panel(): void
    {
        config(['app.admin_url' => 'https://admin.jogaar.example']);
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->pendingReview()->create(['title' => 'Stock runs out']);

        $mail = (new NewSubmissionForReview($problem))->toMail($admin);

        $this->assertSame("https://admin.jogaar.example/problems/{$problem->id}", $mail->actionUrl);
        $this->assertStringContainsString('New problem to review', $mail->subject);
    }
}
