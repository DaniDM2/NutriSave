<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Household\MemberRole;
use App\Models\BodySnapshot;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = $this->seedUsers();
        $this->seedHouseholds($users);
        $this->seedProfiles($users);
        $this->seedStaleSnapshot($users['ada.ui@example.com']['user']);
    }

    /**
     * @return array<string, array{user: User, sex: string}>
     */
    private function seedUsers(): array
    {
        $definitions = [
            'ada.ui@example.com' => ['name' => 'Ada Lovelace', 'sex' => 'female'],
            'carol.ui@example.com' => ['name' => 'Carol', 'sex' => 'female'],
            'bostezapijas@gmail.com' => ['name' => 'Boste', 'sex' => 'male'],
            'owner.mismatch@example.com' => ['name' => 'Owner Test', 'sex' => 'male'],
            'other.mail@example.com' => ['name' => 'Otra Persona', 'sex' => 'male'],
            'ada.perfil@example.com' => ['name' => 'Ada Perfil', 'sex' => 'female'],
            'test@example.com' => ['name' => 'Test User', 'sex' => 'male'],
            'aiara@aiara.com' => ['name' => 'Aiara', 'sex' => 'female'],
        ];

        $users = [];

        foreach ($definitions as $email => $definition) {
            $users[$email] = [
                'user' => User::query()->firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => $definition['name'],
                        'password' => Hash::make('password'),
                        'email_verified_at' => now(),
                    ],
                ),
                'sex' => $definition['sex'],
            ];
        }

        return $users;
    }

    /**
     * @param  array<string, array{user: User, sex: string}>  $users
     */
    private function seedHouseholds(array $users): void
    {
        $this->seedHouseholdIfOwnerFree(
            'Casa Ada',
            $users['ada.ui@example.com']['user'],
            [$users['carol.ui@example.com']['user']],
        );

        $this->seedHouseholdIfOwnerFree(
            'Casa Aiara',
            $users['aiara@aiara.com']['user'],
            [],
        );
    }

    /**
     * @param  list<User>  $members
     */
    private function seedHouseholdIfOwnerFree(string $name, User $owner, array $members): void
    {
        if (HouseholdMember::query()->where('user_id', $owner->id)->exists()) {
            return;
        }

        $household = Household::query()->create(['name' => $name]);

        HouseholdMember::query()->create([
            'household_id' => $household->id,
            'user_id' => $owner->id,
            'role' => MemberRole::Owner->value,
        ]);

        foreach ($members as $member) {
            if (HouseholdMember::query()->where('user_id', $member->id)->exists()) {
                continue;
            }

            HouseholdMember::query()->create([
                'household_id' => $household->id,
                'user_id' => $member->id,
                'role' => MemberRole::Member->value,
            ]);
        }
    }

    /**
     * @param  array<string, array{user: User, sex: string}>  $users
     */
    private function seedProfiles(array $users): void
    {
        foreach ($users as $entry) {
            Profile::query()->firstOrCreate(
                ['user_id' => $entry['user']->id],
                [
                    'sex' => $entry['sex'],
                    'birth_date' => '1990-05-15',
                    'height_cm' => 170,
                    'activity_level' => 'moderate',
                    'sports' => [],
                    'goal' => 'maintain',
                    'cadence' => 14,
                ],
            );
        }
    }

    private function seedStaleSnapshot(User $user): void
    {
        if (BodySnapshot::query()->where('user_id', $user->id)->exists()) {
            return;
        }

        $weightKg = 65.0;
        $heightM = 1.70;

        BodySnapshot::query()->create([
            'user_id' => $user->id,
            'weight_kg' => $weightKg,
            'bmi' => round($weightKg / ($heightM ** 2), 1),
            'recorded_at' => now()->subDays(21),
        ]);
    }
}
