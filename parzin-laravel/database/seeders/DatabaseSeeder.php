<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! User::query()->where('is_admin', true)->exists()) {
            User::query()->create([
                'name' => 'مدیر سایت',
                'email' => 'admin@example.com',
                'password' => 'password',
                'is_admin' => true,
                'role' => 'admin',
            ]);
        }

        $this->call(CmsSeeder::class);
        $this->call(MenuSeeder::class);
        $this->call(PageBuilderSeeder::class);
    }
}
