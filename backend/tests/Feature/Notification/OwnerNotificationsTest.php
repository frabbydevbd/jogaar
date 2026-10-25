<?php

namespace Tests\Feature\Notification;

use App\Models\Problem;
use App\Models\Solution;
use App\Models\User;
use App\Notifications\BuilderJoinedProblem;
use App\Notifications\ProblemStatusChanged;
use App\Notifications\SolutionPublishedForProblem;
use App\Support\SafeNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use RuntimeException;
use Tests\TestCase;

class OwnerNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_publishing_a_problem_emails_the_owner_but_submitting_does_not(): void
    {
        NotificationFacade::fake();
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($owner)->postJson('/api/v1/problems', [
            'title' => 'Bazar prices change daily',
            'raw_submission' => 'Nobody knows the fair price at the bazar on a given day.',
        ])->assertCreated();

        NotificationFacade::assertSentTo($owner, ProblemStatusChanged::class, fn ($n, array $channels) => $channels === ['database']);
        NotificationFacade::assertNotSentTo($owner, ProblemStatusChanged::class, fn ($n, array $channels) => in_array('mail', $channels, true));

        $problem = Problem::where('user_id', $owner->id)->firstOrFail();
        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/status", ['status' => 'published'])->assertOk();

        NotificationFacade::assertSentTo($owner, ProblemStatusChanged::class, function ($n, array $channels) use ($owner, $problem) {
            if ($channels !== ['mail']) {
                return false;
            }
            $mail = $n->toMail($owner);

            return str_contains($mail->subject, 'আপনার সমস্যাটি প্রকাশিত হয়েছে')
                && str_contains($mail->subject, 'Your problem is now live')
                && str_ends_with($mail->actionUrl, '/problems/'.$problem->fresh()->slug);
        });
    }

    public function test_a_builder_committing_notifies_the_problem_owner_but_not_themselves(): void
    {
        NotificationFacade::fake();
        $owner = User::factory()->create();
        $builder = User::factory()->create();
        $problem = Problem::factory()->for($owner)->published()->create();

        $this->actingAs($builder)->postJson("/api/v1/problems/{$problem->id}/builders")->assertCreated();
        NotificationFacade::assertSentTo($owner, BuilderJoinedProblem::class, fn ($n, array $channels) => $channels === ['database']);
        NotificationFacade::assertSentTo($owner, BuilderJoinedProblem::class, fn ($n, array $channels) => $channels === ['mail']);

        // The owner building their own problem notifies nobody.
        $this->actingAs($owner)->postJson("/api/v1/problems/{$problem->id}/builders")->assertCreated();
        NotificationFacade::assertSentToTimes($owner, BuilderJoinedProblem::class, 2); // still only the two from above
    }

    public function test_publishing_a_solution_notifies_the_problem_owner_with_a_link_to_it(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->for($owner)->published()->create();
        $solution = Solution::factory()->pendingReview()->create(['problem_id' => $problem->id]);

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/publish")->assertOk();

        $response = $this->actingAs($owner)->getJson('/api/v1/my/notifications');
        $response->assertOk();
        $item = collect($response->json('data'))->firstWhere('type', 'solution_for_problem');
        $this->assertNotNull($item);
        $this->assertSame('published', $item['status']);
        $this->assertSame("/solutions/{$solution->fresh()->slug}", $item['link']);
        $this->assertSame($problem->id, $item['problem']['id']);
    }

    public function test_no_solution_notification_when_the_owner_solves_their_own_problem(): void
    {
        NotificationFacade::fake();
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->for($owner)->published()->create();
        $solution = Solution::factory()->for($owner)->pendingReview()->create(['problem_id' => $problem->id]);

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/publish")->assertOk();

        NotificationFacade::assertNotSentTo($owner, SolutionPublishedForProblem::class);
    }

    public function test_builder_joined_notification_links_to_the_problem(): void
    {
        $owner = User::factory()->create();
        $problem = Problem::factory()->for($owner)->published()->create();

        $this->actingAs(User::factory()->create())->postJson("/api/v1/problems/{$problem->id}/builders")->assertCreated();

        $item = collect($this->actingAs($owner)->getJson('/api/v1/my/notifications')->json('data'))->firstWhere('type', 'builder_joined');
        $this->assertSame("/problems/{$problem->slug}", $item['link']);
    }

    public function test_a_failing_mail_never_breaks_the_action_and_the_in_app_notification_is_still_stored(): void
    {
        $user = User::factory()->create();

        $notification = new class extends Notification
        {
            public function via(object $notifiable): array
            {
                return ['database', 'mail'];
            }

            public function toDatabase(object $notifiable): array
            {
                return ['event' => 'test', 'status' => 'new'];
            }

            public function toMail(object $notifiable): MailMessage
            {
                throw new RuntimeException('SMTP is down');
            }
        };

        SafeNotifier::send($user, $notification); // must not throw

        $this->assertSame(1, $user->notifications()->count());
    }
}
