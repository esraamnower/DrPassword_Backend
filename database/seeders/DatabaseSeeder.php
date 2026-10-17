<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // مستخدم تجريبي بكلمة سر معروفة: للبيئة المحلية فقط
        if (! app()->environment('local')) {
            return;
        }

        User::updateOrCreate(
            ['email' => 'test@test.com'],
            ['name' => 'مستخدم تجريبي', 'password' => 'password123'] // يُشفَّر عبر cast
        );
    }
}
