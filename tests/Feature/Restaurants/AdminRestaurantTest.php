<?php

use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('visitors without the admin role cannot manage restaurants', function (?User $user) {
    $restaurant = Restaurant::factory()->create();

    if ($user) {
        $this->actingAs($user);
    }

    $this->get('/admin/restaurants')->assertNotFound();
    $this->get('/admin/restaurants/create')->assertNotFound();
    $this->post('/admin/restaurants', contentFormData())->assertNotFound();
    $this->get("/admin/restaurants/{$restaurant->slug}/edit")->assertNotFound();
    $this->put("/admin/restaurants/{$restaurant->slug}", contentUpdateData())->assertNotFound();
    $this->delete("/admin/restaurants/{$restaurant->slug}")->assertNotFound();

    expect(Restaurant::sole()->name)->toBe($restaurant->name);
})->with([
    'guest' => [null],
    'regular user' => [fn () => User::factory()->create()],
]);

test('admin overview shows public and hidden restaurants', function () {
    Restaurant::factory()->create(['name' => 'Zichtbare Naam']);
    Restaurant::factory()->hidden()->create(['name' => 'Verborgen Naam']);

    $this->actingAs(admin())
        ->get('/admin/restaurants')
        ->assertOk()
        ->assertSee('Zichtbare Naam')
        ->assertSee('Verborgen Naam');
});

test('create and edit forms can be rendered', function () {
    $restaurant = Restaurant::factory()->has(MenuItem::factory(), 'menuItems')->create();

    $this->actingAs(admin());

    $this->get('/admin/restaurants/create')->assertOk();
    $this->get("/admin/restaurants/{$restaurant->slug}/edit")
        ->assertOk()
        ->assertSee($restaurant->name)
        ->assertSee($restaurant->menuItems->first()->name);
});

test('admin can create a restaurant', function () {
    $this->actingAs(admin())
        ->post('/admin/restaurants', contentFormData())
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/restaurants');

    $restaurant = Restaurant::sole();

    expect($restaurant->name)->toBe('De Vliegende Draak')
        ->and($restaurant->slug)->toBe('de-vliegende-draak')
        ->and((bool) $restaurant->public)->toBeTrue();
    Storage::disk('public')->assertExists([$restaurant->list_image, $restaurant->background_image]);
});

test('restaurants with the same name get a unique slug', function () {
    $this->actingAs(admin());

    foreach (range(1, 3) as $i) {
        $this->post('/admin/restaurants', contentFormData())->assertSessionHasNoErrors();
    }

    expect(Restaurant::orderBy('id')->pluck('slug')->all())
        ->toBe(['de-vliegende-draak', 'de-vliegende-draak-1', 'de-vliegende-draak-2']);
});

test('creating a restaurant validates the input', function (array $overrides, string $field) {
    $this->actingAs(admin())
        ->post('/admin/restaurants', contentFormData([...$overrides]))
        ->assertSessionHasErrors($field);

    expect(Restaurant::count())->toBe(0)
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
    'item without name' => [['menu_items' => [['description' => 'Lekker', 'price' => 5]]], 'menu_items.0.name'],
    'item with decimal price' => [['menu_items' => [['name' => 'Friet', 'description' => 'Lekker', 'price' => '4.50']]], 'menu_items.0.price'],
]);

test('admin can update a restaurant without changing its images or slug', function () {
    $restaurant = Restaurant::factory()->create();
    Storage::disk('public')->put($restaurant->list_image, 'lijst');
    Storage::disk('public')->put($restaurant->background_image, 'header');

    $this->actingAs(admin())
        ->put("/admin/restaurants/{$restaurant->slug}", contentUpdateData(['menu_items' => [['name' => 'Friet', 'description' => 'Lekker', 'price' => 4]], 'name' => 'Nieuwe Naam', 'public' => '0']))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/restaurants');

    $updated = $restaurant->fresh();

    expect($updated->name)->toBe('Nieuwe Naam')
        ->and((bool) $updated->public)->toBeFalse()
        ->and($updated->slug)->toBe($restaurant->slug)
        ->and($updated->list_image)->toBe($restaurant->list_image)
        ->and($updated->background_image)->toBe($restaurant->background_image);
    Storage::disk('public')->assertExists([$restaurant->list_image, $restaurant->background_image]);
});

test('replaced images are removed from storage', function () {
    $restaurant = Restaurant::factory()->create();
    Storage::disk('public')->put($restaurant->list_image, 'lijst');
    Storage::disk('public')->put($restaurant->background_image, 'header');

    $this->actingAs(admin())
        ->put("/admin/restaurants/{$restaurant->slug}", contentFormData(['menu_items' => [['name' => 'Friet', 'description' => 'Lekker', 'price' => 4]]]))
        ->assertSessionHasNoErrors();

    $updated = $restaurant->fresh();

    Storage::disk('public')->assertMissing([$restaurant->list_image, $restaurant->background_image]);
    Storage::disk('public')->assertExists([$updated->list_image, $updated->background_image]);
});

test('admin can create a restaurant with menu items', function () {
    $this->actingAs(admin())
        ->post('/admin/restaurants', contentFormData(['menu_items' => [
            ['name' => 'Eerste', 'description' => 'Friet', 'price' => 4],
            ['name' => 'Tweede', 'description' => 'Cola', 'price' => 2],
        ]]))
        ->assertSessionHasNoErrors();

    expect(Restaurant::sole()->menuItems->pluck('name')->all())->toBe(['Eerste', 'Tweede']);
});

test('updating a restaurant adds, changes and removes menu items', function () {
    $restaurant = Restaurant::factory()->create();
    $kept = MenuItem::factory()->for($restaurant)->create(['name' => 'Oud']);
    $removed = MenuItem::factory()->for($restaurant)->create();
    $other = MenuItem::factory()->create();

    $this->actingAs(admin())
        ->put("/admin/restaurants/{$restaurant->slug}", contentUpdateData(['menu_items' => [
            ['id' => $kept->id, 'name' => 'Eerste', 'description' => 'Friet', 'price' => 4],
            ['name' => 'Tweede', 'description' => 'Cola', 'price' => 2],
        ]]))
        ->assertSessionHasNoErrors();

    expect($restaurant->menuItems()->orderBy('id')->pluck('name')->all())->toBe(['Eerste', 'Tweede'])
        ->and($kept->fresh()->name)->toBe('Eerste');
    $this->assertModelMissing($removed);
    $this->assertModelExists($other);
});

test('admin can update a restaurant without menu items', function () {
    $restaurant = Restaurant::factory()->create();
    $removed = MenuItem::factory()->for($restaurant)->create();

    // Zonder menu items stuurt het formulier het veld menu_items helemaal niet mee.
    $this->actingAs(admin())
        ->put("/admin/restaurants/{$restaurant->slug}", contentUpdateData())
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/restaurants');

    $this->assertModelMissing($removed);
});

test('menu items of another restaurant cannot be changed', function () {
    $restaurant = Restaurant::factory()->create();
    $other = MenuItem::factory()->create(['name' => 'Origineel']);

    $this->actingAs(admin())
        ->put("/admin/restaurants/{$restaurant->slug}", contentUpdateData(['name' => 'Nieuwe Naam', 'menu_items' => [
            ['id' => $other->id, 'name' => 'Friet', 'description' => 'Lekker', 'price' => 4],
        ]]))
        ->assertSessionHasErrors('menu_items.0.id');

    expect($other->fresh()->name)->toBe('Origineel')
        ->and($restaurant->fresh()->name)->toBe($restaurant->name);
});

test('deleting a restaurant also removes its images and menu items', function () {
    $restaurant = Restaurant::factory()->has(MenuItem::factory(), 'menuItems')->create();
    Storage::disk('public')->put($restaurant->list_image, 'lijst');
    Storage::disk('public')->put($restaurant->background_image, 'header');

    $this->actingAs(admin())
        ->delete("/admin/restaurants/{$restaurant->slug}")
        ->assertRedirect('/admin/restaurants');

    $this->assertModelMissing($restaurant);
    Storage::disk('public')->assertMissing([$restaurant->list_image, $restaurant->background_image]);
    expect(MenuItem::count())->toBe(0);
});
