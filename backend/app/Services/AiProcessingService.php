<?php

namespace App\Services;

use App\Models\AiJob;
use App\Models\AiLog;
use App\Models\AiProvider;
use App\Models\Problem;
use App\Services\Ai\AiProviderInterface;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Orchestrates AI processing for Problems against the already-approved
 * ai_jobs/ai_logs design (docs/AI_ARCHITECTURE.md, docs/DATABASE_DESIGN.md
 * §7) — never redesigns those tables, never writes AI output directly into
 * a `problems` column (hard rule, AI_ARCHITECTURE.md §1). Only an explicit
 * acceptSuggestion() call, made by an admin, promotes a suggested value
 * into the authoritative Problem record.
 */
class AiProcessingService
{
    public function __construct(
        protected ProblemService $problemService,
    ) {}

    public function runStructuring(Problem $problem): AiJob
    {
        $provider = AiProvider::query()->active()->default()->first()
            ?? AiProvider::query()->active()->first();

        $job = AiJob::create([
            'problem_id' => $problem->id,
            'ai_provider_id' => $provider?->id,
            'request_type' => AiJob::REQUEST_TYPE_STRUCTURING,
            'status' => AiJob::STATUS_QUEUED,
            'input_payload' => ['raw_submission' => $problem->raw_submission],
        ]);

        if (! $provider) {
            return $this->fail($job, null, 'No active AI provider is configured.');
        }

        $driverClass = config("ai.drivers.{$provider->driver}");

        if (! $driverClass || ! is_a($driverClass, AiProviderInterface::class, true)) {
            return $this->fail($job, $provider, "No AiProviderInterface implementation registered for driver \"{$provider->driver}\".");
        }

        $job->update(['status' => AiJob::STATUS_PROCESSING]);

        $startedAt = microtime(true);

        try {
            /** @var AiProviderInterface $implementation */
            $implementation = app()->make($driverClass);
            $result = $implementation->structureProblem($problem->raw_submission);
            $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);

            $job->update([
                'status' => AiJob::STATUS_COMPLETED,
                'output_payload' => $result->data,
                'processing_time_ms' => $elapsedMs,
            ]);

            AiLog::create([
                'ai_job_id' => $job->id,
                'provider' => $provider->driver,
                'model' => $result->model ?? $provider->model,
                'request_type' => AiJob::REQUEST_TYPE_STRUCTURING,
                'prompt_tokens' => $result->tokensUsed['prompt'] ?? null,
                'completion_tokens' => $result->tokensUsed['completion'] ?? null,
                'total_tokens' => $result->tokensUsed['total'] ?? null,
                'status' => AiLog::STATUS_SUCCESS,
                'processing_time_ms' => $elapsedMs,
            ]);

            return $job->fresh();
        } catch (Throwable $e) {
            $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);

            return $this->fail($job, $provider, $e->getMessage(), $elapsedMs);
        }
    }

    protected function fail(AiJob $job, ?AiProvider $provider, string $message, ?int $elapsedMs = null): AiJob
    {
        $job->update([
            'status' => AiJob::STATUS_FAILED,
            'error_message' => $message,
            'processing_time_ms' => $elapsedMs,
        ]);

        AiLog::create([
            'ai_job_id' => $job->id,
            'provider' => $provider?->driver ?? 'none',
            'model' => $provider?->model ?? 'none',
            'request_type' => AiJob::REQUEST_TYPE_STRUCTURING,
            'status' => AiLog::STATUS_ERROR,
            'error' => $message,
            'processing_time_ms' => $elapsedMs,
        ]);

        return $job->fresh();
    }

    /**
     * The latest completed AI job per request_type, for the admin review
     * screen — see docs/AI_ARCHITECTURE.md §5. Only "structuring" exists
     * today; the array shape (keyed by request_type) is what lets more
     * types be added later without changing the response shape.
     *
     * @return array<string, AiJob|null>
     */
    public function latestSuggestions(Problem $problem): array
    {
        return [
            AiJob::REQUEST_TYPE_STRUCTURING => $problem->aiJobs()
                ->where('request_type', AiJob::REQUEST_TYPE_STRUCTURING)
                ->where('status', AiJob::STATUS_COMPLETED)
                ->latest()
                ->first(),
        ];
    }

    /**
     * Operationalizes AI_ARCHITECTURE.md §5's "one-click accept": copies a
     * single whitelisted field from the latest completed structuring
     * job's suggestions into the authoritative Problem record. Never
     * touches raw_submission; never touches status.
     */
    public function acceptSuggestion(Problem $problem, string $field): Problem
    {
        if (! in_array($field, Problem::STRUCTURED_FIELDS, true)) {
            throw ValidationException::withMessages([
                'field' => ["\"{$field}\" is not an acceptable AI suggestion field."],
            ]);
        }

        $job = $this->latestSuggestions($problem)[AiJob::REQUEST_TYPE_STRUCTURING] ?? null;

        if (! $job) {
            throw ValidationException::withMessages([
                'field' => ['No completed AI suggestion is available for this problem.'],
            ]);
        }

        $suggestions = $job->output_payload['suggestions'] ?? [];

        if (! array_key_exists($field, $suggestions)) {
            throw ValidationException::withMessages([
                'field' => ["The AI suggestion has no value for \"{$field}\"."],
            ]);
        }

        $problem->update([$field => $suggestions[$field]]);

        return $this->problemService->ensureSlug($problem->fresh());
    }
}
