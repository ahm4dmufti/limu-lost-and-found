<?php

namespace Database\Seeders;

use App\Enums\MemberType;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Test data so the API can be tried right away: the 9 categories and three
 * verified accounts (2 members, 1 officer), all with the password "password".
 */
class TestAccountsSeeder extends Seeder
{
    /** @var list<string> */
    private const CATEGORIES = [
        'Wallet', 'Phone', 'Keys', 'ID / Cards', 'Bag', 'Electronics', 'Books', 'Clothing', 'Other',
    ];

    /**
     * Seed the categories and test accounts (safe to run twice).
     */
    public function run(): void
    {
        foreach (self::CATEGORIES as $name) {
            Category::firstOrCreate(['name' => $name]);
        }

        $domain = config('liu.email_domain');

        $accounts = [
            ['Member One', "member1@{$domain}", false, MemberType::Student],
            ['Member Two', "member2@{$domain}", false, MemberType::Teacher],
            ['Officer One', "officer@{$domain}", true, null],
        ];

        $rows = [];

        foreach ($accounts as [$name, $email, $isOfficer, $memberType]) {
            $user = User::where('email', $email)->first()
                ?? ($isOfficer
                    ? User::factory()->officer()->create(['name' => $name, 'email' => $email])
                    : User::factory()->create(['name' => $name, 'email' => $email, 'member_type' => $memberType]));

            $rows[] = [$user->name, $user->email, $user->role->value, 'password'];
        }

        $this->command?->info('Test accounts created:');
        $this->command?->table(['Name', 'Email', 'Role', 'Password'], $rows);
    }
}
