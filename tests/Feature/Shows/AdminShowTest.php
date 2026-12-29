<?php

use App\Models\Show;
use App\Models\ShowTime;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

/**
 * Een parkshow heeft altijd minimaal één showtijd nodig.
 */
function showTimesData(): array
{
    return ['show_times' => [
        ['days' => ['1', '3'], 'start_time' => '14:00', 'end_time' => '14:30', 'edition' => 'Middagshow', 'location' => 'Theater'],
    ]];
}

test('visitors without the admin role cannot manage shows', function (?User $user) {
    $show = Show::factory()->create();

    if ($user) {
        $this->actingAs($user);
    }

    $this->get('/admin/parkshows')->assertNotFound();
    $this->get('/admin/parkshows/create')->assertNotFound();
    $this->post('/admin/parkshows', contentFormData(showTimesData()))->assertNotFound();
    $this->get("/admin/parkshows/{$show->slug}/edit")->assertNotFound();
    $this->put("/admin/parkshows/{$show->slug}", contentUpdateData(showTimesData()))->assertNotFound();
    $this->delete("/admin/parkshows/{$show->slug}")->assertNotFound();

    expect(Show::sole()->name)->toBe($show->name);
})->with([
    'guest' => [null],
    'regular user' => [fn () => User::factory()->create()],
]);

test('admin overview shows public and hidden shows', function () {
    Show::factory()->create(['name' => 'Zichtbare Naam']);
    Show::factory()->hidden()->create(['name' => 'Verborgen Naam']);

    $this->actingAs(admin())
        ->get('/admin/parkshows')
        ->assertOk()
        ->assertSee('Zichtbare Naam')
        ->assertSee('Verborgen Naam');
});

test('create and edit forms can be rendered', function () {
    $show = Show::factory()->has(ShowTime::factory(), 'showTimes')->create();

    $this->actingAs(admin());

    $this->get('/admin/parkshows/create')->assertOk();
    $this->get("/admin/parkshows/{$show->slug}/edit")
        ->assertOk()
        ->assertSee($show->name)
        ->assertSee($show->showTimes->first()->edition);
});

test('admin can create a show', function () {
    $this->actingAs(admin())
        ->post('/admin/parkshows', contentFormData(showTimesData()))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/parkshows');

    $show = Show::sole();

    expect($show->name)->toBe('De Vliegende Draak')
        ->and($show->slug)->toBe('de-vliegende-draak')
        ->and((bool) $show->public)->toBeTrue();
    Storage::disk('public')->assertExists([$show->list_image, $show->background_image]);
});

test('shows with the same name get a unique slug', function () {
    $this->actingAs(admin());

    foreach (range(1, 3) as $i) {
        $this->post('/admin/parkshows', contentFormData(showTimesData()))->assertSessionHasNoErrors();
    }

    expect(Show::orderBy('id')->pluck('slug')->all())
        ->toBe(['de-vliegende-draak', 'de-vliegende-draak-1', 'de-vliegende-draak-2']);
});

test('creating a show validates the input', function (array $overrides, string $field) {
    $this->actingAs(admin())
        ->post('/admin/parkshows', contentFormData([...showTimesData(), ...$overrides]))
        ->assertSessionHasErrors($field);

    expect(Show::count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
})->with([
    'missing name' => [['name' => ''], 'name'],
    'name too long' => [['name' => str_repeat('a', 101)], 'name'],
    'missing description' => [['description' => ''], 'description'],
    'missing list image' => [['list_image' => null], 'list_image'],
    'missing background image' => [['background_image' => null], 'background_image'],
    'list image with wrong dimensions' => [fn () => ['list_image' => UploadedFile::fake()->image('lijst.webp', 800, 600)], 'list_image'],
    'list image that is not webp' => [fn () => ['list_image' => UploadedFile::fake()->image('lijst.png', 600, 800)], 'list_image'],
    'background image that is not webp' => [fn () => ['background_image' => UploadedFile::fake()->image('header.png')], 'background_image'],
    'no show times' => [['show_times' => []], 'show_times'],
    'show time without location' => [['show_times' => [['days' => ['1', '3'], 'start_time' => '14:00', 'end_time' => '14:30', 'edition' => 'Middagshow']]], 'show_times.0.location'],
    'show time without days' => [['show_times' => [['start_time' => '14:00', 'end_time' => '14:30', 'edition' => 'Middagshow', 'location' => 'Theater']]], 'show_times.0.days'],
    'show time with an unknown day' => [['show_times' => [['days' => ['8'], 'start_time' => '14:00', 'end_time' => '14:30', 'edition' => 'Middagshow', 'location' => 'Theater']]], 'show_times.0.days.0'],
]);

test('admin can update a show without changing its images or slug', function () {
    $show = Show::factory()->create();
    Storage::disk('public')->put($show->list_image, 'lijst');
    Storage::disk('public')->put($show->background_image, 'header');

    $this->actingAs(admin())
        ->put("/admin/parkshows/{$show->slug}", contentUpdateData([...showTimesData(), 'name' => 'Nieuwe Naam', 'public' => '0']))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/parkshows');

    $updated = $show->fresh();

    expect($updated->name)->toBe('Nieuwe Naam')
        ->and((bool) $updated->public)->toBeFalse()
        ->and($updated->slug)->toBe($show->slug)
        ->and($updated->list_image)->toBe($show->list_image)
        ->and($updated->background_image)->toBe($show->background_image);
    Storage::disk('public')->assertExists([$show->list_image, $show->background_image]);
});

test('replaced images are removed from storage', function () {
    $show = Show::factory()->create();
    Storage::disk('public')->put($show->list_image, 'lijst');
    Storage::disk('public')->put($show->background_image, 'header');

    $this->actingAs(admin())
        ->put("/admin/parkshows/{$show->slug}", contentFormData(showTimesData()))
        ->assertSessionHasNoErrors();

    $updated = $show->fresh();

    Storage::disk('public')->assertMissing([$show->list_image, $show->background_image]);
    Storage::disk('public')->assertExists([$updated->list_image, $updated->background_image]);
});

test('admin can create a show with show times', function () {
    $this->actingAs(admin())
        ->post('/admin/parkshows', contentFormData(['show_times' => [
            ['days' => ['1', '3'], 'start_time' => '14:00', 'end_time' => '14:30', 'edition' => 'Eerste', 'location' => 'Theater'],
            ['days' => ['1', '3'], 'start_time' => '16:00', 'end_time' => '16:30', 'edition' => 'Tweede', 'location' => 'Theater'],
        ]]))
        ->assertSessionHasNoErrors();

    expect(Show::sole()->showTimes->pluck('edition')->all())->toBe(['Eerste', 'Tweede'])
        ->and(Show::sole()->showTimes->pluck('days')->all())->toBe([[1, 3], [1, 3]]);
});

test('updating a show adds, changes and removes show times', function () {
    $show = Show::factory()->create();
    $kept = ShowTime::factory()->for($show)->create(['edition' => 'Oud']);
    $removed = ShowTime::factory()->for($show)->create();
    $other = ShowTime::factory()->create();

    $this->actingAs(admin())
        ->put("/admin/parkshows/{$show->slug}", contentUpdateData(['show_times' => [
            ['id' => $kept->id, 'days' => ['6', '7'], 'start_time' => '14:00', 'end_time' => '14:30', 'edition' => 'Eerste', 'location' => 'Theater'],
            ['days' => ['1', '3'], 'start_time' => '16:00', 'end_time' => '16:30', 'edition' => 'Tweede', 'location' => 'Theater'],
        ]]))
        ->assertSessionHasNoErrors();

    expect($show->showTimes()->orderBy('id')->pluck('edition')->all())->toBe(['Eerste', 'Tweede'])
        ->and($kept->fresh()->edition)->toBe('Eerste')
        ->and($kept->fresh()->days)->toBe([6, 7]);
    $this->assertModelMissing($removed);
    $this->assertModelExists($other);
});

test('submitted show times are kept after a validation error', function () {
    $this->actingAs(admin())
        ->from('/admin/parkshows/create')
        ->followingRedirects()
        ->post('/admin/parkshows', [...contentUpdateData(), 'show_times' => [
            ['start_time' => '14:00', 'end_time' => '14:30', 'edition' => 'Eerste', 'location' => 'Theater'],
            ['days' => ['2'], 'start_time' => '16:00', 'end_time' => '16:30', 'edition' => 'Tweede', 'location' => 'Theater'],
        ]])
        ->assertOk()
        ->assertSee(['Kies minimaal één dag.', 'Eerste', 'Tweede']);
});

test('show times of another show cannot be changed', function () {
    $show = Show::factory()->create();
    $other = ShowTime::factory()->create(['edition' => 'Origineel']);

    $this->actingAs(admin())
        ->put("/admin/parkshows/{$show->slug}", contentUpdateData(['name' => 'Nieuwe Naam', 'show_times' => [
            ['id' => $other->id, 'days' => ['1'], 'start_time' => '14:00', 'end_time' => '14:30', 'edition' => 'Middagshow', 'location' => 'Theater'],
        ]]))
        ->assertSessionHasErrors('show_times.0.id');

    expect($other->fresh()->edition)->toBe('Origineel')
        ->and($show->fresh()->name)->toBe($show->name);
});

test('deleting a show also removes its images and show times', function () {
    $show = Show::factory()->has(ShowTime::factory(), 'showTimes')->create();
    Storage::disk('public')->put($show->list_image, 'lijst');
    Storage::disk('public')->put($show->background_image, 'header');

    $this->actingAs(admin())
        ->delete("/admin/parkshows/{$show->slug}")
        ->assertRedirect('/admin/parkshows');

    $this->assertModelMissing($show);
    Storage::disk('public')->assertMissing([$show->list_image, $show->background_image]);
    expect(ShowTime::count())->toBe(0);
});
