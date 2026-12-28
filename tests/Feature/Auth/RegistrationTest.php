<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

function registrationData(array $overrides = []): array
{
    return [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
        ...$overrides,
    ];
}

test('guests cannot register', function () {
    $this->get('/register')->assertForbidden();
    $this->post('/register', registrationData())->assertForbidden();

    expect(User::count())->toBe(0);
});

test('regular users cannot register new users', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/register')->assertForbidden();
    $this->post('/register', registrationData())->assertForbidden();

    expect(User::count())->toBe(1);
});

test('admins can render the registration screen', function () {
    $this->actingAs(admin())->get('/register')->assertOk();
});

test('admins can register a new user and stay logged in themselves', function () {
    $admin = admin();

    $this->actingAs($admin)
        ->post('/register', registrationData())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $user = User::firstWhere('email', 'test@example.com');

    expect($user->name)->toBe('Test User')
        ->and(Hash::check('new-password', $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($admin);
});

test('a registered user never gets the admin role', function () {
    $this->actingAs(admin())->post('/register', registrationData(['role' => 'admin']));

    expect(User::firstWhere('email', 'test@example.com')->role)->toBe('user');
});

test('registration validates the input', function (array $overrides, string $field) {
    User::factory()->create(['email' => 'bezet@example.com']);

    $this->actingAs(admin())
        ->post('/register', registrationData($overrides))
        ->assertSessionHasErrors($field);

    expect(User::count())->toBe(2);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'invalid email' => [['email' => 'geen-email'], 'email'],
    'email already taken' => [['email' => 'bezet@example.com'], 'email'],
    'password not confirmed' => [['password_confirmation' => 'anders'], 'password'],
    'password too short' => [['password' => 'kort', 'password_confirmation' => 'kort'], 'password'],
]);
