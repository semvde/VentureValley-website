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
    ShowTime::factory()->for($show)->create(['days' => [5, 6], 'start_time' => '20:15', 'end_time' => '20:45', 'edition' => 'Avondshow', 'location' => 'Het Meer']);

    $this->get("/parkshows/{$show->slug}")
        ->assertOk()
        ->assertSee([$show->name, 'Een subtitel', 'Een tagline', 'Een beschrijving'])
        ->assertSee(['Vr, za', '20:15 - 20:45', 'Avondshow', 'Het Meer'])
        ->assertDontSee('verborgen');
});

test('days of a show time are summarised', function (array $days, string $label) {
    expect(ShowTime::factory()->create(['days' => $days])->fresh()->days_label)->toBe($label);
})->with([
    'every day' => [[1, 2, 3, 4, 5, 6, 7], 'Elke dag'],
    'single day' => [[3], 'Wo'],
    'range' => [[1, 2, 3, 4, 5], 'Ma t/m vr'],
    'separate days' => [[1, 3, 5], 'Ma, wo, vr'],
    'two consecutive days' => [[6, 7], 'Za, zo'],
    'mix in random order' => [[5, 1, 4, 3, 3], 'Ma, wo t/m vr'],
]);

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
