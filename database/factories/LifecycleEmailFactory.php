<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Lifecycle\LifecycleEmailType;
use App\Models\LifecycleEmail;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LifecycleEmail>
 */
class LifecycleEmailFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => LifecycleEmailType::Welcome,
        ];
    }
}
