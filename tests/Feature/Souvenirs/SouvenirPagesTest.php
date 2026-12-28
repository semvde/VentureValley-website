<?php

use App\Models\ShopItem;
use App\Models\Souvenir;
use App\Models\User;

test('overview only shows public souvenir shops', function () {
    $public = Souvenir::factory()->create(['name' => 'Zichtbare Naam']);
    Souvenir::factory()->hidden()->create(['name' => 'Verborgen Naam']);

    $this->get('/souvenirs')
        ->assertOk()
        ->assertSee('Zichtbare Naam')
        ->assertSee(route('souvenirs.show', $public))
        ->assertDontSee('Verborgen Naam');
});

test('detail page shows the souvenir shop and its shop items', function () {
    $souvenir = Souvenir::factory()->create(['subtitle' => 'Een subtitel', 'tagline' => 'Een tagline', 'description' => 'Een beschrijving']);
    ShopItem::factory()->for($souvenir)->create(['name' => 'Knuffel', 'description' => 'Heel zacht', 'price' => 12]);

    $this->get("/souvenirs/{$souvenir->slug}")
        ->assertOk()
        ->assertSee([$souvenir->name, 'Een subtitel', 'Een tagline', 'Een beschrijving'])
        ->assertSee(['Knuffel', 'Heel zacht', '12,00 ValleyCoins'])
        ->assertDontSee('verborgen');
});

test('hidden souvenir shops cannot be found by visitors', function () {
    $souvenir = Souvenir::factory()->hidden()->create();

    $this->get("/souvenirs/{$souvenir->slug}")->assertNotFound();
    $this->actingAs(User::factory()->create())->get("/souvenirs/{$souvenir->slug}")->assertNotFound();
});

test('admins can preview hidden souvenir shops', function () {
    $souvenir = Souvenir::factory()->hidden()->create();

    $this->actingAs(admin())
        ->get("/souvenirs/{$souvenir->slug}")
        ->assertOk()
        ->assertSee('verborgen');
});

test('unknown souvenir shops return a 404', function () {
    $this->get('/souvenirs/bestaat-niet')->assertNotFound();
});

test('detail page suggests at most three other souvenir shops', function () {
    $souvenir = Souvenir::factory()->create();
    Souvenir::factory()->count(4)->create();

    $suggestions = $this->get("/souvenirs/{$souvenir->slug}")->assertOk()->viewData('souvenirs');

    expect($suggestions)->toHaveCount(3)
        ->and($suggestions->contains($souvenir))->toBeFalse();
});

test('detail page does not suggest hidden souvenir shops', function () {
    $souvenir = Souvenir::factory()->create();
    Souvenir::factory()->hidden()->create(['name' => 'Verborgen Naam']);

    $this->get("/souvenirs/{$souvenir->slug}")->assertOk()->assertDontSee('Verborgen Naam');
});
