<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $email = config('app.vidtiv_default_user.email');
        $password = config('app.vidtiv_default_user.password');

        if (! $password) {
            throw new RuntimeException('Set VIDTIV_DEFAULT_USER_PASSWORD before running the database seeder.');
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Hamadou Awal',
                'profil' => 'Administrateur',
                'avatar' => 'avatars/061m.jpeg',
                'password' => Hash::make($password),
            ]
        );

        $user->forceFill([
            'name' => 'Hamadou Awal',
            'profil' => 'Administrateur',
            'avatar' => 'avatars/061m.jpeg',
        ])->save();
    }
}
