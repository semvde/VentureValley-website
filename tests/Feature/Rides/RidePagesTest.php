<?php

use App\Models\Ride;
use App\Models\User;

test('overview only shows public rides', function () {
    $public = Ride::factory()->create(['name' => 'Zichtbare Naam']);
    Ride::factory()->hidden()->create(['name' => 'Verborgen Naam']);

    $this->get('/attracties')
        ->assertOk()
        ->assertSee('Zichtbare Naam')
        ->assertSee(route('attracties.show', $public))
        ->assertDontSee('Verborgen Naam');
});

test('detail page shows the ride with its stats', function () {
    $ride = Ride::factory()->create([
        'subtitle' => 'Een subtitel',
        'tagline' => 'Een tagline',
        'description' => 'Een beschrijving',
        'stat_speed' => 87,
        'stat_duration' => 125,
    ]);

    $this->get("/attracties/{$ride->slug}")
        ->assertOk()
        ->assertSee([$ride->name, 'Een subtitel', 'Een tagline', 'Een beschrijving'])
        ->assertSeeInOrder(['Snelheid', '87', 'km/u', 'Ritduur', '2:05', 'minuten'])
        ->assertDontSee(['Baanlengte', 'Hoogte', 'Capaciteit', 'verborgen']);
});

test('detail page shows at most four stats', function () {
    $ride = Ride::factory()->create([
        'stat_speed' => 87,
        'stat_length' => 900,
        'stat_height' => 35,
        'stat_duration' => 60,
        'stat_capacity' => 1200,
    ]);

    $this->get("/attracties/{$ride->slug}")
        ->assertSeeInOrder(['Snelheid', 'Baanlengte', 'Hoogte', 'Ritduur', '1:00'])
        ->assertDontSee('Capaciteit');
});

test('detail page only shows the properties of the ride', function (string $property, string $icon) {
    $ride = Ride::factory()->create([$property => true]);
    $otherIcons = array_diff(['IconControllable', 'IconAudio', 'IconSmoothcoasters'], [$icon]);

    $this->get("/attracties/{$ride->slug}")
        ->assertSee($icon)
        ->assertDontSee(array_values($otherIcons));
})->with([
    ['property_controllable', 'IconControllable'],
    ['property_audio', 'IconAudio'],
    ['property_smoothcoasters', 'IconSmoothcoasters'],
]);

test('hidden rides cannot be found by visitors', function () {
    $ride = Ride::factory()->hidden()->create();

    $this->get("/attracties/{$ride->slug}")->assertNotFound();
    $this->actingAs(User::factory()->create())->get("/attracties/{$ride->slug}")->assertNotFound();
});

test('admins can preview hidden rides', function () {
    $ride = Ride::factory()->hidden()->create();

    $this->actingAs(admin())
        ->get("/attracties/{$ride->slug}")
        ->assertOk()
        ->assertSee('verborgen');
});

test('unknown rides return a 404', function () {
    $this->get('/attracties/bestaat-niet')->assertNotFound();
});

test('detail page suggests at most three other rides', function () {
    $ride = Ride::factory()->create();
    Ride::factory()->count(4)->create();

    $suggestions = $this->get("/attracties/{$ride->slug}")->assertOk()->viewData('rides');

    expect($suggestions)->toHaveCount(3)
        ->and($suggestions->contains($ride))->toBeFalse();
});

test('detail page does not suggest hidden rides', function () {
    $ride = Ride::factory()->create();
    Ride::factory()->hidden()->create(['name' => 'Verborgen Naam']);

    $this->get("/attracties/{$ride->slug}")->assertOk()->assertDontSee('Verborgen Naam');
});
