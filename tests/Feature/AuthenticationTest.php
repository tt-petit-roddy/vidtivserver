<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $migration = require database_path('migrations/vtv/2026_12_30_000000_create_vtv_store_tables.php');
        $migration->up();
    }

    protected function tearDown(): void
    {
        $migration = require database_path('migrations/vtv/2026_12_30_000000_create_vtv_store_tables.php');
        $migration->down();

        parent::tearDown();
    }

    public function test_a_user_can_sign_in_and_is_redirected_to_the_dashboard()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => bcrypt('secret-password'),
        ]);

        $response = $this->post(route('login.submit'), [
            'email' => 'user@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_do_not_sign_in()
    {
        User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => bcrypt('secret-password'),
        ]);

        $response = $this->from(route('login'))->post(route('login.submit'), [
            'email' => 'user@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_an_authenticated_user_can_sign_out()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => bcrypt('secret-password'),
        ]);

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_dashboard_header_displays_the_logged_in_users_avatar_and_details()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'profil' => 'Administrateur',
            'avatar' => 'avatars/061m.jpeg',
            'password' => bcrypt('secret-password'),
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('user@example.com')
            ->assertSee('Administrateur')
            ->assertSee('storage/avatars/061m.jpeg')
            ->assertSee('alt="Test User"', false);
    }

    public function test_user_emails_are_unique()
    {
        User::create([
            'name' => 'First User',
            'email' => 'user@example.com',
            'password' => bcrypt('secret-password'),
        ]);

        $this->expectException(QueryException::class);

        User::create([
            'name' => 'Second User',
            'email' => 'user@example.com',
            'password' => bcrypt('another-password'),
        ]);
    }

    public function test_default_user_is_seeded_with_a_hashed_password_without_overwriting_existing_credentials()
    {
        config([
            'app.vidtiv_default_user.email' => 'default@example.com',
            'app.vidtiv_default_user.password' => 'test-default-password',
        ]);

        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'default@example.com')->firstOrFail();
        $passwordHash = $user->password;

        $this->assertSame('Hamadou Awal', $user->name);
        $this->assertSame('Administrateur', $user->profil);
        $this->assertSame('avatars/061m.jpeg', $user->avatar);
        $this->assertTrue(Hash::check('test-default-password', $passwordHash));

        config(['app.vidtiv_default_user.password' => 'replacement-password']);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($passwordHash, $user->fresh()->password);
    }
}
