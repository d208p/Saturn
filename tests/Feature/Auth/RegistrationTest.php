<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // Web
    // ------------------------------------------------------------------

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', $this->validPayload());

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_password_is_stored_hashed(): void
    {
        $this->post('/register', $this->validPayload());

        $user = User::where('email', 'test@example.com')->firstOrFail();

        $this->assertNotSame('password', $user->password);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_registered_event_is_dispatched(): void
    {
        Event::fake([Registered::class]);

        $this->post('/register', $this->validPayload());

        Event::assertDispatched(
            Registered::class,
            fn (Registered $event) => $event->user->email === 'test@example.com'
        );
    }

    // ------------------------------------------------------------------
    // JSON / API
    // ------------------------------------------------------------------

    public function test_new_users_can_register_via_json_and_receive_a_token(): void
    {
        $response = $this->postJson('/register', $this->validPayload());

        $response
            ->assertCreated()
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token'])
            ->assertJsonPath('user.email', 'test@example.com');

        $this->assertGuest('web');
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'auth_token']);
    }

    // ------------------------------------------------------------------
    // Validation
    // ------------------------------------------------------------------

    public function test_all_fields_are_required(): void
    {
        $response = $this->postJson('/register', []);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_must_be_valid(): void
    {
        $this->postJson('/register', $this->validPayload(['email' => 'not-an-email']))
            ->assertJsonValidationErrors('email');
    }

    public function test_email_must_be_lowercase(): void
    {
        $this->postJson('/register', $this->validPayload(['email' => 'Test@Example.com']))
            ->assertJsonValidationErrors('email');
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'test@example.com']);

        $this->postJson('/register', $this->validPayload())
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_name_may_not_exceed_255_characters(): void
    {
        $this->postJson('/register', $this->validPayload(['name' => str_repeat('a', 256)]))
            ->assertJsonValidationErrors('name');
    }

    public function test_password_must_be_confirmed(): void
    {
        $this->postJson('/register', $this->validPayload(['password_confirmation' => 'different']))
            ->assertJsonValidationErrors('password');
    }

    public function test_password_must_meet_the_default_rules(): void
    {
        $this->postJson('/register', $this->validPayload([
            'password' => 'short',
            'password_confirmation' => 'short',
        ]))->assertJsonValidationErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    // ------------------------------------------------------------------

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $overrides);
    }
}