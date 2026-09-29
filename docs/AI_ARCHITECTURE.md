# Jogaar Bangladesh — AI Architecture

## 1. Principle

AI structures and suggests; it never silently becomes fact. Every AI output is stored, attributable, editable, and gated behind admin/community review before it affects a published problem.

**Hard rule:** AI-generated values are never written directly to a verified/published `problems` row. They are persisted only in `ai_jobs.output_payload` as suggestions. A field only becomes authoritative data after an admin explicitly accepts it in the review screen (§5) — there is no automatic promotion path, scheduled or otherwise, in Phase 1. All AI processing is dispatched through Laravel Queue and is never performed synchronously within a request/response cycle.

## 2. Provider Abstraction

```php
interface AiProviderInterface
{
    public function structureProblem(string $rawSubmission, array $context = []): AiResult;
    public function suggestCategory(string $text, array $categories): AiResult;
    public function suggestIndustry(string $text, array $industries): AiResult;
    public function suggestLocation(string $text, array $locations): AiResult;
    public function suggestTags(string $text, array $existingTags): AiResult;
    public function detectDuplicates(string $text, array $candidateProblems): AiResult;
    public function summarize(string $text): AiResult;
    public function generateTitle(string $text): AiResult;
    public function generateDescription(string $text): AiResult;
    public function findRelated(string $text, array $candidateProblems): AiResult;
    public function analyzeOpportunity(array $problemData): AiResult;
}
```

Implementations: `OpenAiService`, `GeminiService`, `ClaudeService` — each translates the interface call into that provider's API shape and normalizes the response into a common `AiResult` value object (`{data, raw, tokensUsed, model}`).

Business logic (`AiProcessingService`, Jobs) depends only on `AiProviderInterface`, resolved from the container based on `ai_providers` config (which provider is `is_default` for a given `request_type`) — never on a concrete provider class.

## 3. Configuration & Credentials

- API keys stored encrypted (`ai_providers.api_key_encrypted`, Laravel encrypted cast) — set via admin UI or `.env` seed, never exposed through any API response or frontend bundle.
- `config/ai.php` maps `request_type` → default driver/model, overridable per-row in `ai_providers` from the admin panel without a deploy.
- Admins can add/disable providers and switch the active one per use case from `/ai/providers` (ADMIN_MODULES.md §1).

## 4. Processing Pipeline (problem submission)

```
User submits raw text
  → ProblemService::create() saves problem (status=draft) + raw_submission
  → ProcessProblemWithAi job dispatched (queued, async)
      → creates ai_jobs row (request_type=structuring, status=queued)
      → resolves active AiProviderInterface
      → calls structureProblem()
      → on success: writes output_payload, status=completed, logs to ai_logs
                     updates problem's suggested fields (kept separate from
                     admin-accepted fields until reviewed — see §5)
                     dispatches follow-up jobs: category/industry/location/tag
                     suggestion, duplicate detection
      → on failure: status=failed, error_message stored, job retried per
                     Laravel's queue retry/backoff config
  → problem status moves draft → pending_review once structuring completes
```

Each AI use case (structuring, category suggestion, duplicate detection, etc.) is its own queued job and its own `ai_jobs` row — independently retryable, independently observable in the admin AI Jobs screen.

## 5. AI Suggestions vs Accepted Fields

AI output is written to `ai_jobs.output_payload`, not directly overwriting a reviewed `problems` column. The admin Problem Review screen (ADMIN_MODULES.md §3) reads the latest completed `ai_jobs` per `request_type` and presents each suggested value next to the current field value with an "accept" action. Only an explicit admin accept (or, for low-risk fields like tag suggestions, a configurable auto-accept threshold in `settings`) writes into the authoritative `problems` row.

## 6. Duplicate Detection

`detectDuplicates()` receives the new problem's text plus a candidate set (same category/industry pre-filtered via MySQL full-text/keyword match, capped at ~20 candidates to keep prompt size sane) and returns similarity-scored matches. Results surface in the admin review screen as "Possible duplicates" with a one-click "Merge" action (sets `duplicate_of_id`, archives the duplicate).

## 7. Opportunity Analysis

`analyzeOpportunity()` is advisory only — it proposes values for `frequency_score`, `severity_score`, `demand_score`, `willingness_to_pay_score`, `competition_gap_score`, `growth_score`. Final `opportunity_score` is always computed by `OpportunityScoreService` from the *accepted* component values using admin-configurable weights (`settings` group `scoring`), so the formula stays transparent and is never a black-box AI number (matches DATABASE_DESIGN.md §6).

## 8. Logging & Observability

Every provider call produces one `ai_logs` row: provider, model, request type, token counts (when the provider returns them), status, error, processing time, non-sensitive response metadata. This powers the admin AI Jobs screen and lets cost/usage be audited per provider/model over time. Prompts themselves are not persisted verbatim in any user-facing or public location — only in `ai_jobs.input_payload`, which is admin-only.

## 9. Status Lifecycle Tie-In

`draft` → (AI structuring completes) → `pending_review` → (admin approves) → `published`, or → `rejected`. `archived` is a terminal state reachable from `published` (e.g. after a merge). AI never moves a problem to `published` directly.

## 10. Future Extensions (not built now, architecture allows for it)

- Trend analysis / clustering as scheduled batch jobs over already-published problems (separate from per-problem request types above).
- A configurable auto-accept confidence threshold per request type, once enough real usage data exists to trust it.
