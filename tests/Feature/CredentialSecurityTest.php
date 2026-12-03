<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ClaveFirmaPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CredentialSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_change_rejects_an_active_password_from_another_user(): void
    {
        $user = User::factory()->create(['password' => Hash::make('current-password')]);
        User::factory()->create(['password' => Hash::make('another-active-password')]);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/user/password', [
                'current_password' => 'current-password',
                'password' => 'another-active-password',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_password_change_rejects_a_password_from_its_history(): void
    {
        $user = User::factory()->create(['password' => Hash::make('first-password')]);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/user/password', [
                'current_password' => 'first-password',
                'password' => 'second-password',
            ])
            ->assertOk();

        $this->putJson('/api/user/password', [
            'current_password' => 'second-password',
            'password' => 'first-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertDatabaseHas('password_histories', [
            'user_id' => $user->id,
        ]);
    }

    public function test_signature_key_rejects_personal_identifiers_and_birth_date_fragments(): void
    {
        $policy = app(ClaveFirmaPolicy::class);
        $birthDate = new \DateTimeImmutable('1985-04-23');

        foreach (['230485', '123456', '678901'] as $clave) {
            try {
                $policy->assertDoesNotContainPersonalData(
                    $clave,
                    $birthDate,
                    '30123456',
                    '678901',
                );
                $this->fail('Se esperaba el rechazo de una clave con datos personales.');
            } catch (ValidationException) {
                $this->assertTrue(true);
            }

            $policy->assertDoesNotContainPersonalData(
                '555222',
                $birthDate,
                '30123456',
                '678901',
            );
        }
    }
}
