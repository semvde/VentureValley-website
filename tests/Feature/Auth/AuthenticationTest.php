<?php

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;

test('login screen can be rendered', function () {
    $this->get('/inlogpagina')->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/inlogpagina', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users return to the page they tried to visit after logging in', function () {
    $user = User::factory()->create();

    $this->get('/profile')->assertRedirect(route('login'));

    $this->post('/inlogpagina', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/profile');
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/inlogpagina', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('login is blocked after five failed attempts', function () {
    Event::fake([Lockout::class]);
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/inlogpagina', ['email' => $user->email, 'password' => 'wrong-password']);
    }

    Event::assertNotDispatched(Lockout::class);

    // Zelfs met het juiste wachtwoord blijft de gebruiker nu buitengesloten.
    $this->post('/inlogpagina', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    Event::assertDispatched(Lockout::class);
    $this->assertGuest();
});

test('authenticated users are redirected away from the login screen', function () {
    $this->actingAs(User::factory()->create())
        ->get('/inlogpagina')
        ->assertRedirect(route('dashboard'));
});

test('dashboard redirects to the homepage', function () {
    $this->get('/dashboard')->assertMovedPermanently()->assertRedirect('/');
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
