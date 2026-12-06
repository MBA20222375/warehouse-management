<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The seeder used to create every demo login on the literal password "password",
 * and those rows are still in any database seeded before the fix. Rotate them to
 * a random password, drop live sessions and revoke every API token minted so far,
 * so a credential that is published in the repo stops working.
 */
return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('users')->where('email', 'like', '%@example.com')->pluck('id');

        foreach ($ids as $id) {
            DB::table('users')->where('id', $id)->update([
                'password' => Hash::make(Str::random(48)),
                'remember_token' => null,
                'updated_at' => now(),
            ]);
        }

        // Keep one way in for the owner: the admin login follows DEMO_SEED_PASSWORD when it is set.
        $demoPassword = (string) env('DEMO_SEED_PASSWORD', '');
        if (strlen($demoPassword) >= 12) {
            DB::table('users')->where('email', 'admin@example.com')->update([
                'password' => Hash::make($demoPassword),
                'updated_at' => now(),
            ]);
        }

        // Sessions and tokens outlive a password change, so clear them too.
        DB::table('sessions')->delete();
        DB::table('personal_access_tokens')->delete();
    }

    public function down(): void
    {
        // Irreversible on purpose: the old passwords must not come back.
    }
};
