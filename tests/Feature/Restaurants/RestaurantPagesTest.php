<?php

use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\User;

test('overview only shows public restaurants', function () {
    $public = Restaurant::factory()->create(['name' => 'Zichtbare Naam']);
    Restaurant::factory()->hidden()->create(['name' => 'Verborgen Naam']);

    $this->get('/restaurants')
        ->assertOk()
        ->assertSee('Zichtbare Naam')
        ->assertSee(route('restaurants.show', $public))
        ->assertDontSee('Verborgen Naam');
});

test('detail page shows the restaurant and its menu items', function () {
    $restaurant = Restaurant::factory()->create(['subtitle' => 'Een subtitel', 'tagline' => 'Een tagline', 'description' => 'Een beschrijving']);
    MenuItem::factory()->for($restaurant)->create(['name' => 'Friet', 'description' => 'Met mayonaise', 'price' => 4]);

    $this->get("/restaurants/{$restaurant->slug}")
        ->assertOk()
        ->assertSee([$restaurant->name, 'Een subtitel', 'Een tagline', 'Een beschrijving'])
        ->assertSee(['Friet', 'Met mayonaise', '4,00 ValleyCoins'])
        ->assertDontSee('verborgen');
});

test('hidden restaurants cannot be found by visitors', function () {
    $restaurant = Restaurant::factory()->hidden()->create();

    $this->get("/restaurants/{$restaurant->slug}")->assertNotFound();
    $this->actingAs(User::factory()->create())->get("/restaurants/{$restaurant->slug}")->assertNotFound();
});

test('admins can preview hidden restaurants', function () {
    $restaurant = Restaurant::factory()->hidden()->create();

    $this->actingAs(admin())
        ->get("/restaurants/{$restaurant->slug}")
        ->assertOk()
        ->assertSee('verborgen');
});

test('unknown restaurants return a 404', function () {
    $this->get('/restaurants/bestaat-niet')->assertNotFound();
});

test('detail page suggests at most three other restaurants', function () {
    $restaurant = Restaurant::factory()->create();
    Restaurant::factory()->count(4)->create();

    $suggestions = $this->get("/restaurants/{$restaurant->slug}")->assertOk()->viewData('restaurants');

    expect($suggestions)->toHaveCount(3)
        ->and($suggestions->contains($restaurant))->toBeFalse();
});

test('detail page does not suggest hidden restaurants', function () {
    $restaurant = Restaurant::factory()->create();
    Restaurant::factory()->hidden()->create(['name' => 'Verborgen Naam']);

    $this->get("/restaurants/{$restaurant->slug}")->assertOk()->assertDontSee('Verborgen Naam');
});
