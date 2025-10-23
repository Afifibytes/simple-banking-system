<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Helpers\BankingTestHelper;
use Tests\TestCase;

class UserAuthenticationFeatureTest extends TestCase
{
    use RefreshDatabase, BankingTestHelper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBankingServices();
    }

    /**
     * Test successful user registration (happy path).
     */
    public function test_user_can_register_successfully(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'John Doe',
            'email' => 'john.doe@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!'
        ]);

        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john.doe@example.com'
        ]);

        $this->assertAuthenticated();

        $user = User::where('email', 'john.doe@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('SecurePassword123!', $user->password));
    }

    /**
     * Test successful user login (happy path).
     */
    public function test_user_can_login_successfully(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123')
        ]);

        $response = $this->post(route('login'), [
            'email' => 'test@example.com',
            'password' => 'password123'
        ]);

        $response->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Test successful logout (happy path).
     */
    public function test_user_can_logout_successfully(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->assertAuthenticated();

        $response = $this->post(route('logout'));

        $response->assertRedirect('/');

        $this->assertGuest();
    }

    /**
     * Test complete user journey from registration to banking operations.
     */
    public function test_complete_user_journey_registration_to_banking(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Jane Smith',
            'email' => 'jane.smith@example.com',
            'password' => 'BankingPassword123!',
            'password_confirmation' => 'BankingPassword123!'
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $dashboardResponse = $this->get(route('dashboard'));
        $dashboardResponse->assertRedirect(route('account.create'));

        $accountResponse = $this->post(route('account.store'));
        $accountResponse->assertRedirect(route('dashboard'));
        $accountResponse->assertSessionHas('success');

        $user = User::where('email', 'jane.smith@example.com')->first();
        $this->assertNotNull($user);

        $this->assertDatabaseHas('accounts', [
            'user_id' => $user->id,
            'balance' => 0.00,
            'status' => 'active'
        ]);

        $finalDashboardResponse = $this->followingRedirects()->get(route('dashboard'));
        $finalDashboardResponse->assertStatus(200);
        $finalDashboardResponse->assertSee('0'); // Initial balance
    }

    /**
     * Test login failure with invalid credentials.
     */
    public function test_login_fails_with_invalid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('correct_password')
        ]);

        $response = $this->post(route('login'), [
            'email' => 'test@example.com',
            'password' => 'wrong_password'
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    /**
     * Test login failure with non-existent email.
     */
    public function test_login_fails_with_non_existent_email(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'nonexistent@example.com',
            'password' => 'any_password'
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    /**
     * Test registration failure with invalid email format.
     */
    public function test_registration_fails_with_invalid_email(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Test User',
            'email' => 'invalid-email-format',
            'password' => 'ValidPassword123!',
            'password_confirmation' => 'ValidPassword123!'
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();

        $this->assertDatabaseMissing('users', [
            'email' => 'invalid-email-format'
        ]);
    }

    /**
     * Test registration failure with password mismatch.
     */
    public function test_registration_fails_with_password_mismatch(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'DifferentPassword123!'
        ]);

        $response->assertSessionHasErrors(['password']);
        $this->assertGuest();

        $this->assertDatabaseMissing('users', [
            'email' => 'test@example.com'
        ]);
    }

    /**
     * Test registration failure with weak password.
     */
    public function test_registration_fails_with_weak_password(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => '123',
            'password_confirmation' => '123'
        ]);

        $response->assertSessionHasErrors(['password']);
        $this->assertGuest();

        $this->assertDatabaseMissing('users', [
            'email' => 'test@example.com'
        ]);
    }

    /**
     * Test registration failure with duplicate email.
     */
    public function test_registration_fails_with_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com'
        ]);

        $response = $this->post(route('register'), [
            'name' => 'New User',
            'email' => 'existing@example.com',
            'password' => 'ValidPassword123!',
            'password_confirmation' => 'ValidPassword123!'
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();

        $this->assertEquals(1, User::where('email', 'existing@example.com')->count());
    }

    /**
     * Test protected routes require authentication.
     */
    public function test_protected_routes_require_authentication(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('deposit.create'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('transfer.create'));
        $response->assertRedirect(route('login'));

        $apiResponse = $this->getJson('/api/account');
        $apiResponse->assertStatus(401);
    }

    /**
     * Test session persistence across requests.
     */
    public function test_session_persistence_across_requests(): void
    {
        $user = User::factory()->create();
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password' // Default factory password
        ]);

        $this->assertAuthenticated();

        $response1 = $this->get(route('dashboard'));
        $this->assertAuthenticated();

        $response2 = $this->get('/api/user');
        $this->assertAuthenticated();
        $response2->assertStatus(200);

        $userData = $response2->json();
        $this->assertEquals($user->id, $userData['id']);
        $this->assertEquals($user->email, $userData['email']);
    }
}
