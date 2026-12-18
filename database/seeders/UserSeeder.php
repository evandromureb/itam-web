<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public const int TOTAL_USERS = 300;

    public const string ADMIN_NAME = 'Usuário Administrativo do Sistema';

    public const string ADMIN_EMAIL = 'adm@adm.com';

    public const string ADMIN_PASSWORD = 'Pa$$w0rd!@123@!';

    /**
     * @var list<array{name: string, email: string, states: list<string>}>
     */
    public const array SCENARIO_ACCOUNTS = [
        ['name' => 'Test User', 'email' => 'test@example.com', 'states' => ['recentlyActive']],
        ['name' => 'Usuário Bloqueado', 'email' => 'bloqueado@example.com', 'states' => ['locked']],
        ['name' => 'Usuário Troca Senha', 'email' => 'troca-senha@example.com', 'states' => ['mustChangePassword']],
        ['name' => 'Usuário Dois Fatores', 'email' => 'dois-fatores@example.com', 'states' => ['withTwoFactor']],
        ['name' => 'Usuário Não Verificado', 'email' => 'nao-verificado@example.com', 'states' => ['unverified', 'neverLoggedIn']],
        ['name' => 'Usuário Removido', 'email' => 'removido@example.com', 'states' => ['trashed']],
        ['name' => 'Usuário Inativo', 'email' => 'inativo@example.com', 'states' => ['inactive']],
        ['name' => 'Usuário Senha Antiga', 'email' => 'senha-antiga@example.com', 'states' => ['withStalePassword', 'withPasswordHistory']],
        ['name' => 'Usuário Preferências', 'email' => 'preferencias@example.com', 'states' => ['withCustomSettings', 'withPhoto', 'withIpv6Login']],
        ['name' => 'Usuário OTP Pendente', 'email' => 'otp-pendente@example.com', 'states' => ['withPendingOtp']],
        ['name' => 'Usuário OTP Expirado', 'email' => 'otp-expirado@example.com', 'states' => ['withExpiredOtp']],
    ];

    /**
     * @var array<string, int>
     */
    public const array INDEPENDENT_STATES = [
        'unverified' => 8,
        'locked' => 5,
        'mustChangePassword' => 6,
        'withTwoFactor' => 15,
        'withPhoto' => 35,
        'withPasswordHistory' => 25,
        'withStalePassword' => 10,
        'withIpv6Login' => 20,
        'trashed' => 7,
    ];

    /**
     * @var array<string, array<string, int>>
     */
    public const array EXCLUSIVE_STATES = [
        'settings' => ['withCustomSettings' => 40, 'withPartialSettings' => 25],
        'access' => ['neverLoggedIn' => 10, 'recentlyActive' => 15, 'inactive' => 10],
        'otp' => ['withPendingOtp' => 3, 'withExpiredOtp' => 2],
    ];

    public function run(): void
    {
        if (! User::withTrashed()->where('email', self::ADMIN_EMAIL)->exists()) {
            User::factory()->create([
                'name' => self::ADMIN_NAME,
                'email' => self::ADMIN_EMAIL,
                'password' => self::ADMIN_PASSWORD,
                'created_at' => UserFactory::REGISTRATION_START,
            ]);
        }

        foreach (self::SCENARIO_ACCOUNTS as $account) {
            if (User::withTrashed()->where('email', $account['email'])->exists()) {
                continue;
            }

            $this->applyStates(User::factory(), $account['states'])->create([
                'name' => $account['name'],
                'email' => $account['email'],
            ]);
        }

        foreach (range(1, self::TOTAL_USERS) as $index) {
            $this->applyStates(User::factory(), $this->randomStates())->create();
        }
    }

    /**
     * @return list<string>
     */
    private function randomStates(): array
    {
        $states = array_keys(array_filter(
            self::INDEPENDENT_STATES,
            fn (int $chance): bool => fake()->boolean($chance),
        ));

        foreach (self::EXCLUSIVE_STATES as $group) {
            $roll = fake()->numberBetween(1, 100);
            $threshold = 0;

            foreach ($group as $state => $chance) {
                $threshold += $chance;

                if ($roll <= $threshold) {
                    $states[] = $state;

                    break;
                }
            }
        }

        return $states;
    }

    /**
     * @param  list<string>  $states
     */
    private function applyStates(UserFactory $factory, array $states): UserFactory
    {
        foreach ($states as $state) {
            $factory = $factory->{$state}();
        }

        return $factory;
    }
}
