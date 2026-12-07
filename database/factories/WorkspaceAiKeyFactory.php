<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Ai\AiKeyStatus;
use App\Enums\Ai\AiProvider;
use App\Models\Workspace;
use App\Models\WorkspaceAiKey;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkspaceAiKey>
 */
class WorkspaceAiKeyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $apiKey = 'sk-test-'.fake()->bothify('????????????####');

        return [
            'workspace_id' => Workspace::factory(),
            'provider' => AiProvider::OpenAi,
            'api_key' => $apiKey,
            'key_hint' => fn (array $attributes): string => WorkspaceAiKey::hintFor((string) $attributes['api_key']),
            'model' => 'gpt-6-luna',
            'available_models' => ['gpt-5-mini', 'gpt-6-luna'],
            'is_active' => true,
        ];
    }

    public function provider(AiProvider $provider, string $model): static
    {
        return $this->state(fn (): array => ['provider' => $provider, 'model' => $model, 'available_models' => [$model]]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    public function status(AiKeyStatus $status): static
    {
        return $this->afterCreating(function (WorkspaceAiKey $key) use ($status): void {
            $key->forceFill(['status' => $status, 'status_changed_at' => now()])->save();
        });
    }
}
