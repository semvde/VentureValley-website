<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('admin user can be created with options', function () {
    $this->artisan('make:admin', ['--name' => 'Beheerder', '--email' => 'admin@example.com'])
        ->expectsQuestion('Wachtwoord', 'geheim-wachtwoord')
        ->expectsOutput('Admin user admin@example.com is aangemaakt.')
        ->assertSuccessful();

    $user = User::sole();

    expect($user->name)->toBe('Beheerder')
        ->and($user->role)->toBe('admin')
        ->and(Hash::check('geheim-wachtwoord', $user->password))->toBeTrue();
});

test('missing options are asked for', function () {
    $this->artisan('make:admin')
        ->expectsQuestion('Naam', 'Beheerder')
        ->expectsQuestion('E-mailadres', 'admin@example.com')
        ->expectsQuestion('Wachtwoord', 'geheim-wachtwoord')
        ->assertSuccessful();

    $this->assertDatabaseHas('users', ['name' => 'Beheerder', 'email' => 'admin@example.com', 'role' => 'admin']);
});

test('no admin user is created with invalid input', function (string $email, string $password) {
    User::factory()->create(['email' => 'bezet@example.com']);

    $this->artisan('make:admin', ['--name' => 'Beheerder', '--email' => $email])
        ->expectsQuestion('Wachtwoord', $password)
        ->assertFailed();

    expect(User::count())->toBe(1);
})->with([
    'invalid email' => ['geen-email', 'geheim-wachtwoord'],
    'email already taken' => ['bezet@example.com', 'geheim-wachtwoord'],
    'password too short' => ['admin@example.com', 'kort'],
]);
