<?php

use App\Services\Ai\StubAiProvider;

return [
    /*
    |--------------------------------------------------------------------------
    | AI provider driver map
    |--------------------------------------------------------------------------
    |
    | Maps an ai_providers.driver value to the AiProviderInterface
    | implementation AiProcessingService should resolve for it — see
    | docs/AI_ARCHITECTURE.md §2-3. Only "stub" is implemented in this
    | phase (see app/Services/Ai/StubAiProvider.php); openai/gemini/claude
    | are added here the same day their package/credentials are approved
    | and a concrete *Service class is written against
    | AiProviderInterface — no other Problem-module code changes.
    |
    */
    'drivers' => [
        'stub' => StubAiProvider::class,
    ],
];
