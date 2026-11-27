<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_registration_creates_client_user_and_hashes_password(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => '  Ana ',
            'last_name' => ' Costa ',
            'email' => 'Ana.Costa@Example.com',
            'phone' => ' 912 345 678 ',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_name' => 'salon-web',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role', 'client')
            ->assertJsonPath('user.email', 'ana.costa@example.com')
            ->assertJsonPath('user.first_name', 'Ana')
            ->assertJsonPath('user.last_name', 'Costa');

        $user = User::query()->where('email', 'ana.costa@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertNotSame('password123', $user->password);
        $this->assertSame(UserRole::Client, $user->role);
        $this->assertSame('912 345 678', $user->phone);

        $this->assertDatabaseHas('clients', [
            'user_id' => $user->id,
            'name' => 'Ana Costa',
            'email' => 'ana.costa@example.com',
            'phone' => '912 345 678',
        ]);
    }

    public function test_duplicate_email_is_rejected_without_creating_another_user(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload())->assertCreated();

        $this->postJson('/api/v1/auth/register', $this->payload([
            'email' => 'ANA.NOVA@EXAMPLE.COM',
        ]))->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Este email já está registado.');

        $this->assertSame(1, User::query()->where('email', 'ana.nova@example.com')->count());
        $this->assertSame(1, Client::query()->where('email', 'ana.nova@example.com')->count());
    }

    public function test_required_fields_are_rejected(): void
    {
        $this->postJson('/api/v1/auth/register', [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.first_name.0', 'Este campo é obrigatório.')
            ->assertJsonPath('errors.last_name.0', 'Este campo é obrigatório.')
            ->assertJsonPath('errors.email.0', 'Este campo é obrigatório.')
            ->assertJsonPath('errors.password.0', 'Este campo é obrigatório.');

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('clients', 0);
    }

    public function test_short_password_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload([
            'password' => 'curta',
            'password_confirmation' => 'curta',
        ]))->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'A password não cumpre os requisitos mínimos.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_confirmation_mismatch_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload([
            'password_confirmation' => 'password456',
        ]))->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'As passwords não coincidem.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_phone_longer_than_twenty_characters_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload([
            'phone' => str_repeat('9', 21),
        ]))->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', 'Introduza um número de telefone válido.');

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('clients', 0);
    }

    public function test_requested_role_is_ignored_and_account_stays_client(): void
    {
        foreach (['admin', 'professional'] as $role) {
            $email = $role.'.papel@example.com';

            $this->postJson('/api/v1/auth/register', $this->payload([
                'email' => $email,
                'role' => $role,
            ]))->assertCreated()
                ->assertJsonPath('user.role', 'client');

            $this->assertDatabaseHas('users', [
                'email' => $email,
                'role' => UserRole::Client->value,
            ]);
            $this->assertDatabaseHas('clients', [
                'email' => $email,
            ]);
        }
    }

    public function test_failed_client_profile_does_not_leave_a_user(): void
    {
        Client::creating(function () {
            throw new RuntimeException('falha ao criar cliente');
        });

        $this->postJson('/api/v1/auth/register', $this->payload())
            ->assertServerError();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('clients', 0);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Ana',
            'last_name' => 'Nova',
            'email' => 'ana.nova@example.com',
            'phone' => '912345678',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }
}
