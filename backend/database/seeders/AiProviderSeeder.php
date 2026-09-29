<?php

namespace Database\Seeders;

use App\Models\AiProvider;
use Illuminate\Database\Seeder;

/**
 * Exactly one active/default provider row — the StubAiProvider heuristic
 * implementation (see app/Services/Ai/StubAiProvider.php and the Phase 4B
 * final report §H/§M). Swap this row's driver/model (or add a new default
 * row) once a real provider package + API key is approved; no other code
 * changes.
 */
class AiProviderSeeder extends Seeder
{
    public function run(): void
    {
        AiProvider::firstOrCreate(
            ['driver' => AiProvider::DRIVER_STUB],
            [
                'name' => 'Heuristic Stub',
                'model' => 'heuristic-stub-v1',
                'is_active' => true,
                'is_default' => true,
            ],
        );
    }
}
