<?php

namespace App\Jobs;

use App\Models\Problem;
use App\Services\AiProcessingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Dispatched after a Problem is created — see docs/AI_ARCHITECTURE.md §4.
 * Always queued, never run synchronously inside the request/response
 * cycle (QUEUE_CONNECTION=sync in local/testing runs it inline, which is a
 * deployment choice, not this job pretending to be synchronous).
 */
class ProcessProblemWithAi implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly int $problemId,
    ) {}

    public function handle(AiProcessingService $aiProcessingService): void
    {
        $problem = Problem::find($this->problemId);

        if (! $problem) {
            return;
        }

        $aiProcessingService->runStructuring($problem);
    }
}
