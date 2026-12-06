<?php

namespace Database\Factories;

use App\Enums\Companion;
use App\Enums\StudentLevel;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => 'hs.'.fake()->unique()->userName(),
            'email' => null,
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Student,
            'companion' => Companion::Miu,
            'level' => StudentLevel::Average,
            'remember_token' => Str::random(10),
        ];
    }

    public function student(): static
    {
        return $this->state(fn () => ['role' => UserRole::Student]);
    }

    /**
     * A student on their first visit, before choosing a companion and a level.
     */
    public function withoutCompanion(): static
    {
        return $this->state(fn () => ['companion' => null, 'level' => null]);
    }

    public function teacher(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Teacher,
            'username' => 'gv.'.fake()->unique()->userName(),
        ]);
    }

    /**
     * A teacher who teaches English to one class, so they may author lesson content (AM-043).
     */
    public function englishTeacher(): static
    {
        return $this->teacher()->afterCreating(function (User $teacher) {
            Classroom::factory()->taughtBy($teacher)->create();
        });
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Admin,
            'username' => 'admin.'.fake()->unique()->userName(),
        ]);
    }
}
