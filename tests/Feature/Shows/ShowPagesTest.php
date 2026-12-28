<?php

use App\Models\Show;
use App\Models\ShowTime;
use App\Models\User;

test('overview only shows public shows', function () {
    $public = Show::factory()->create(['name' => 'Zichtbare Naam']);
    Show::factory()->hidden()->create(['name' => 'Verborgen Naam']);

    $this->get('/parkshows')
        ->assertOk()
        ->assertSee('Zichtbare Naam')
        ->assertSee(route('parkshows.show', $public))
        ->assertDontSee('Verborgen Naam');
});

test('detail page shows the show and its show times', function () {
    $show = Show::factory()->create(['subtitle' => 'Een subtitel', 'tagline' => 'Een tagline', 'description' => 'Een beschrijving']);
    ShowTime::factory()->for($show)->create(['start_time' => '20:15', 'end_time' => '20:45', 'edition' => 'Avondshow', 'location' => 'Het Meer']);

    $this->get("/parkshows/{$show->slug}")
        ->assertOk()
        ->assertSee([$show->name, 'Een subtitel', 'Een tagline', 'Een beschrijving'])
        ->assertSee(['20:15 - 20:45', 'Avondshow', 'Het Meer'])
        ->assertDontSee('verborgen');
});

test('hidden shows cannot be found by visitors', function () {
    $show = Show::factory()->hidden()->create();

    $this->get("/parkshows/{$show->slug}")->assertNotFound();
    $this->actingAs(User::factory()->create())->get("/parkshows/{$show->slug}")->assertNotFound();
});

test('admins can preview hidden shows', function () {
    $show = Show::factory()->hidden()->create();

    $this->actingAs(admin())
        ->get("/parkshows/{$show->slug}")
        ->assertOk()
        ->assertSee('verborgen');
});

test('unknown shows return a 404', function () {
    $this->get('/parkshows/bestaat-niet')->assertNotFound();
});

test('detail page suggests at most three other shows', function () {
    $show = Show::factory()->create();
    Show::factory()->count(4)->create();

    $suggestions = $this->get("/parkshows/{$show->slug}")->assertOk()->viewData('shows');

    expect($suggestions)->toHaveCount(3)
        ->and($suggestions->contains($show))->toBeFalse();
});

test('detail page does not suggest hidden shows', function () {
    $show = Show::factory()->create();
    Show::factory()->hidden()->create(['name' => 'Verborgen Naam']);

    $this->get("/parkshows/{$show->slug}")->assertOk()->assertDontSee('Verborgen Naam');
});
