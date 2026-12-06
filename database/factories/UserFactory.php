<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('09#########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::NonMember,
            'account_status' => AccountStatus::Active,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::SuperAdmin,
            'account_status' => AccountStatus::Active,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Admin,
            'account_status' => AccountStatus::Active,
        ]);
    }

    public function member(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Member,
            'account_status' => AccountStatus::Active,
        ]);
    }

    public function nonMember(AccountStatus $status = AccountStatus::Pending): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::NonMember,
            'account_status' => $status,
        ]);
    }

    public function machineOperator(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::MachineOperator,
            'account_status' => AccountStatus::Active,
        ]);
    }
}
