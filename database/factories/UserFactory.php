<?php

namespace Database\Factories;

use App\Models\BuyerProfile;
use App\Models\FarmerProfile;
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
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Factory buyers and farmers are already approved.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            $profile = match ($user->role) {
                'farmer' => FarmerProfile::class,
                'buyer' => BuyerProfile::class,
                default => null,
            };
            $profile && $profile::firstOrCreate(['user_id' => $user->id], ['verification_status' => 'verified', 'verified_at' => now()]);
        });
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
