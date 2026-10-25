<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A frontend-friendly shape over the raw `notifications.data` JSON blob —
 * see docs/NOTIFICATIONS_DESIGN.md. `type` is the notification's own
 * stable `event` key (`problem_status_changed`/`solution_status_changed`),
 * never the raw `App\Notifications\*` class-name column Laravel stores in
 * `type` — that FQCN is an internal implementation detail, not something
 * the frontend should parse. No pre-rendered title/message string: this
 * project's own convention is "backend returns raw data, frontend renders
 * via t()" (e.g. `solutions.statuses.*`), so `type`+`status`+the attached
 * problem/solution object are exactly what the frontend's own i18n needs
 * to build the message — see modules/notifications in the Nuxt app.
 */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = $this->data;

        return [
            'id' => $this->id,
            'type' => $data['event'] ?? null,
            'status' => $data['status'] ?? null,
            'problem' => isset($data['problem_id']) ? [
                'id' => $data['problem_id'],
                'slug' => $data['problem_slug'],
                'title' => $data['problem_title'],
                'title_bn' => $data['problem_title_bn'],
            ] : null,
            'solution' => isset($data['solution_id']) ? [
                'id' => $data['solution_id'],
                'slug' => $data['solution_slug'],
                'title' => $data['solution_title'],
                'title_bn' => $data['solution_title_bn'],
            ] : null,
            'link' => $this->resolveLink($data),
            'read_at' => $this->read_at,
            'created_at' => $this->created_at,
        ];
    }

    /**
     * A Problem's slug is only assigned once it's published (deferred
     * until AI/admin structuring, see ProblemService::ensureSlug()) and a
     * Solution's public `/solutions/{slug}` page is published-gated too
     * (SolutionController::show()) — so a non-published status here would
     * otherwise point at a slug that's empty or a page that 404s. Link to
     * the owner's own account page instead in every other case; it's
     * always reachable regardless of status.
     *
     * @param  array<string, mixed>  $data
     */
    protected function resolveLink(array $data): ?string
    {
        // "A solution to your problem was published" opens the solution.
        if (($data['event'] ?? null) === 'solution_for_problem' && filled($data['solution_slug'] ?? null)) {
            return "/solutions/{$data['solution_slug']}";
        }

        // "Someone is building your problem" — the problem is published
        // (commitments only exist on published problems).
        if (($data['event'] ?? null) === 'builder_joined' && filled($data['problem_slug'] ?? null)) {
            return "/problems/{$data['problem_slug']}";
        }

        if (isset($data['problem_id'])) {
            return $data['status'] === 'published' && filled($data['problem_slug'] ?? null)
                ? "/problems/{$data['problem_slug']}"
                : "/account/problems/{$data['problem_id']}";
        }

        if (isset($data['solution_id'])) {
            return $data['status'] === 'published' && filled($data['solution_slug'] ?? null)
                ? "/solutions/{$data['solution_slug']}"
                : "/account/solutions/{$data['solution_id']}";
        }

        return null;
    }
}
