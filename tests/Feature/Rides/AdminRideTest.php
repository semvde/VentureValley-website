<?php

use App\Models\Ride;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('visitors without the admin role cannot manage rides', function (?User $user) {
    $ride = Ride::factory()->create();

    if ($user) {
        $this->actingAs($user);
    }

    $this->get('/admin/attracties')->assertNotFound();
    $this->get('/admin/attracties/create')->assertNotFound();
    $this->post('/admin/attracties', contentFormData())->assertNotFound();
    $this->get("/admin/attracties/{$ride->slug}/edit")->assertNotFound();
    $this->put("/admin/attracties/{$ride->slug}", contentUpdateData())->assertNotFound();
    $this->delete("/admin/attracties/{$ride->slug}")->assertNotFound();

    expect(Ride::sole()->name)->toBe($ride->name);
})->with([
    'guest' => [null],
    'regular user' => [fn () => User::factory()->create()],
]);

test('admin overview shows public and hidden rides', function () {
    Ride::factory()->create(['name' => 'Zichtbare Naam']);
    Ride::factory()->hidden()->create(['name' => 'Verborgen Naam']);

    $this->actingAs(admin())
        ->get('/admin/attracties')
        ->assertOk()
        ->assertSee('Zichtbare Naam')
        ->assertSee('Verborgen Naam');
});

test('create and edit forms can be rendered', function () {
    $ride = Ride::factory()->create();

    $this->actingAs(admin());

    $this->get('/admin/attracties/create')->assertOk();
    $this->get("/admin/attracties/{$ride->slug}/edit")
        ->assertOk()
        ->assertSee($ride->name);
});

test('admin can create a ride', function () {
    $this->actingAs(admin())
        ->post('/admin/attracties', contentFormData())
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/attracties');

    $ride = Ride::sole();

    expect($ride->name)->toBe('De Vliegende Draak')
        ->and($ride->slug)->toBe('de-vliegende-draak')
        ->and((bool) $ride->public)->toBeTrue();
    Storage::disk('public')->assertExists([$ride->list_image, $ride->background_image]);
});

test('rides with the same name get a unique slug', function () {
    $this->actingAs(admin());

    foreach (range(1, 3) as $i) {
        $this->post('/admin/attracties', contentFormData())->assertSessionHasNoErrors();
    }

    expect(Ride::orderBy('id')->pluck('slug')->all())
        ->toBe(['de-vliegende-draak', 'de-vliegende-draak-1', 'de-vliegende-draak-2']);
});

test('creating a ride validates the input', function (array $overrides, string $field) {
    $this->actingAs(admin())
        ->post('/admin/attracties', contentFormData([...$overrides]))
        ->assertSessionHasErrors($field);

    expect(Ride::count())->toBe(0)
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
    'stat that is not a number' => [['stat_speed' => 'snel'], 'stat_speed'],
]);

test('admin can update a ride without changing its images or slug', function () {
    $ride = Ride::factory()->create();
    Storage::disk('public')->put($ride->list_image, 'lijst');
    Storage::disk('public')->put($ride->background_image, 'header');

    $this->actingAs(admin())
        ->put("/admin/attracties/{$ride->slug}", contentUpdateData(['name' => 'Nieuwe Naam', 'public' => '0']))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/attracties');

    $updated = $ride->fresh();

    expect($updated->name)->toBe('Nieuwe Naam')
        ->and((bool) $updated->public)->toBeFalse()
        ->and($updated->slug)->toBe($ride->slug)
        ->and($updated->list_image)->toBe($ride->list_image)
        ->and($updated->background_image)->toBe($ride->background_image);
    Storage::disk('public')->assertExists([$ride->list_image, $ride->background_image]);
});

test('replaced images are removed from storage', function () {
    $ride = Ride::factory()->create();
    Storage::disk('public')->put($ride->list_image, 'lijst');
    Storage::disk('public')->put($ride->background_image, 'header');

    $this->actingAs(admin())
        ->put("/admin/attracties/{$ride->slug}", contentFormData())
        ->assertSessionHasNoErrors();

    $updated = $ride->fresh();

    Storage::disk('public')->assertMissing([$ride->list_image, $ride->background_image]);
    Storage::disk('public')->assertExists([$updated->list_image, $updated->background_image]);
});

test('stats and properties of a ride can be saved', function () {
    $data = [
        'stat_speed' => 87,
        'stat_length' => 900,
        'stat_height' => 35,
        'stat_duration' => 125,
        'stat_capacity' => 1200,
        'property_controllable' => 1,
        'property_audio' => 0,
        'property_smoothcoasters' => 1,
    ];

    $this->actingAs(admin());

    $this->post('/admin/attracties', contentFormData($data))->assertSessionHasNoErrors();
    $this->assertDatabaseHas('rides', $data);

    // Een leeg veld in het formulier wist de statistiek weer.
    $changes = ['stat_speed' => '', 'property_audio' => 1];
    $this->put('/admin/attracties/de-vliegende-draak', contentUpdateData([...$data, ...$changes]))
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas('rides', [...$data, 'stat_speed' => null, 'property_audio' => 1]);
});

test('deleting a ride also removes its images', function () {
    $ride = Ride::factory()->create();
    Storage::disk('public')->put($ride->list_image, 'lijst');
    Storage::disk('public')->put($ride->background_image, 'header');

    $this->actingAs(admin())
        ->delete("/admin/attracties/{$ride->slug}")
        ->assertRedirect('/admin/attracties');

    $this->assertModelMissing($ride);
    Storage::disk('public')->assertMissing([$ride->list_image, $ride->background_image]);
});
