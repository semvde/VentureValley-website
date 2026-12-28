<?php

use App\Models\ShopItem;
use App\Models\Souvenir;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('visitors without the admin role cannot manage souvenir shops', function (?User $user) {
    $souvenir = Souvenir::factory()->create();

    if ($user) {
        $this->actingAs($user);
    }

    $this->get('/admin/souvenirs')->assertNotFound();
    $this->get('/admin/souvenirs/create')->assertNotFound();
    $this->post('/admin/souvenirs', contentFormData())->assertNotFound();
    $this->get("/admin/souvenirs/{$souvenir->slug}/edit")->assertNotFound();
    $this->put("/admin/souvenirs/{$souvenir->slug}", contentUpdateData())->assertNotFound();
    $this->delete("/admin/souvenirs/{$souvenir->slug}")->assertNotFound();

    expect(Souvenir::sole()->name)->toBe($souvenir->name);
})->with([
    'guest' => [null],
    'regular user' => [fn () => User::factory()->create()],
]);

test('admin overview shows public and hidden souvenir shops', function () {
    Souvenir::factory()->create(['name' => 'Zichtbare Naam']);
    Souvenir::factory()->hidden()->create(['name' => 'Verborgen Naam']);

    $this->actingAs(admin())
        ->get('/admin/souvenirs')
        ->assertOk()
        ->assertSee('Zichtbare Naam')
        ->assertSee('Verborgen Naam');
});

test('create and edit forms can be rendered', function () {
    $souvenir = Souvenir::factory()->has(ShopItem::factory(), 'shopItems')->create();

    $this->actingAs(admin());

    $this->get('/admin/souvenirs/create')->assertOk();
    $this->get("/admin/souvenirs/{$souvenir->slug}/edit")
        ->assertOk()
        ->assertSee($souvenir->name)
        ->assertSee($souvenir->shopItems->first()->name);
});

test('admin can create a souvenir shop', function () {
    $this->actingAs(admin())
        ->post('/admin/souvenirs', contentFormData())
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/souvenirs');

    $souvenir = Souvenir::sole();

    expect($souvenir->name)->toBe('De Vliegende Draak')
        ->and($souvenir->slug)->toBe('de-vliegende-draak')
        ->and((bool) $souvenir->public)->toBeTrue();
    Storage::disk('public')->assertExists([$souvenir->list_image, $souvenir->background_image]);
});

test('souvenir shops with the same name get a unique slug', function () {
    $this->actingAs(admin());

    foreach (range(1, 3) as $i) {
        $this->post('/admin/souvenirs', contentFormData())->assertSessionHasNoErrors();
    }

    expect(Souvenir::orderBy('id')->pluck('slug')->all())
        ->toBe(['de-vliegende-draak', 'de-vliegende-draak-1', 'de-vliegende-draak-2']);
});

test('creating a souvenir shop validates the input', function (array $overrides, string $field) {
    $this->actingAs(admin())
        ->post('/admin/souvenirs', contentFormData([...$overrides]))
        ->assertSessionHasErrors($field);

    expect(Souvenir::count())->toBe(0)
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
    'item without name' => [['shop_items' => [['description' => 'Lekker', 'price' => 5]]], 'shop_items.0.name'],
    'item with decimal price' => [['shop_items' => [['name' => 'Friet', 'description' => 'Lekker', 'price' => '4.50']]], 'shop_items.0.price'],
]);

test('admin can update a souvenir shop without changing its images or slug', function () {
    $souvenir = Souvenir::factory()->create();
    Storage::disk('public')->put($souvenir->list_image, 'lijst');
    Storage::disk('public')->put($souvenir->background_image, 'header');

    $this->actingAs(admin())
        ->put("/admin/souvenirs/{$souvenir->slug}", contentUpdateData(['shop_items' => [['name' => 'Knuffel', 'description' => 'Zacht', 'price' => 12]], 'name' => 'Nieuwe Naam', 'public' => '0']))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/souvenirs');

    $updated = $souvenir->fresh();

    expect($updated->name)->toBe('Nieuwe Naam')
        ->and((bool) $updated->public)->toBeFalse()
        ->and($updated->slug)->toBe($souvenir->slug)
        ->and($updated->list_image)->toBe($souvenir->list_image)
        ->and($updated->background_image)->toBe($souvenir->background_image);
    Storage::disk('public')->assertExists([$souvenir->list_image, $souvenir->background_image]);
});

test('replaced images are removed from storage', function () {
    $souvenir = Souvenir::factory()->create();
    Storage::disk('public')->put($souvenir->list_image, 'lijst');
    Storage::disk('public')->put($souvenir->background_image, 'header');

    $this->actingAs(admin())
        ->put("/admin/souvenirs/{$souvenir->slug}", contentFormData(['shop_items' => [['name' => 'Knuffel', 'description' => 'Zacht', 'price' => 12]]]))
        ->assertSessionHasNoErrors();

    $updated = $souvenir->fresh();

    Storage::disk('public')->assertMissing([$souvenir->list_image, $souvenir->background_image]);
    Storage::disk('public')->assertExists([$updated->list_image, $updated->background_image]);
});

test('admin can create a souvenir shop with shop items', function () {
    $this->actingAs(admin())
        ->post('/admin/souvenirs', contentFormData(['shop_items' => [
            ['name' => 'Eerste', 'description' => 'Knuffel', 'price' => 12],
            ['name' => 'Tweede', 'description' => 'Pet', 'price' => 8],
        ]]))
        ->assertSessionHasNoErrors();

    expect(Souvenir::sole()->shopItems->pluck('name')->all())->toBe(['Eerste', 'Tweede']);
});

test('updating a souvenir shop adds, changes and removes shop items', function () {
    $souvenir = Souvenir::factory()->create();
    $kept = ShopItem::factory()->for($souvenir)->create(['name' => 'Oud']);
    $removed = ShopItem::factory()->for($souvenir)->create();
    $other = ShopItem::factory()->create();

    $this->actingAs(admin())
        ->put("/admin/souvenirs/{$souvenir->slug}", contentUpdateData(['shop_items' => [
            ['id' => $kept->id, 'name' => 'Eerste', 'description' => 'Knuffel', 'price' => 12],
            ['name' => 'Tweede', 'description' => 'Pet', 'price' => 8],
        ]]))
        ->assertSessionHasNoErrors();

    expect($souvenir->shopItems()->orderBy('id')->pluck('name')->all())->toBe(['Eerste', 'Tweede'])
        ->and($kept->fresh()->name)->toBe('Eerste');
    $this->assertModelMissing($removed);
    $this->assertModelExists($other);
});

test('admin can update a souvenir shop without shop items', function () {
    $souvenir = Souvenir::factory()->create();
    $removed = ShopItem::factory()->for($souvenir)->create();

    // Zonder shop items stuurt het formulier het veld shop_items helemaal niet mee.
    $this->actingAs(admin())
        ->put("/admin/souvenirs/{$souvenir->slug}", contentUpdateData())
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/souvenirs');

    $this->assertModelMissing($removed);
});

test('shop items of another souvenir shop cannot be changed', function () {
    $souvenir = Souvenir::factory()->create();
    $other = ShopItem::factory()->create(['name' => 'Origineel']);

    $this->actingAs(admin())
        ->put("/admin/souvenirs/{$souvenir->slug}", contentUpdateData(['name' => 'Nieuwe Naam', 'shop_items' => [
            ['id' => $other->id, 'name' => 'Knuffel', 'description' => 'Zacht', 'price' => 12],
        ]]))
        ->assertSessionHasErrors('shop_items.0.id');

    expect($other->fresh()->name)->toBe('Origineel')
        ->and($souvenir->fresh()->name)->toBe($souvenir->name);
});

test('deleting a souvenir shop also removes its images and shop items', function () {
    $souvenir = Souvenir::factory()->has(ShopItem::factory(), 'shopItems')->create();
    Storage::disk('public')->put($souvenir->list_image, 'lijst');
    Storage::disk('public')->put($souvenir->background_image, 'header');

    $this->actingAs(admin())
        ->delete("/admin/souvenirs/{$souvenir->slug}")
        ->assertRedirect('/admin/souvenirs');

    $this->assertModelMissing($souvenir);
    Storage::disk('public')->assertMissing([$souvenir->list_image, $souvenir->background_image]);
    expect(ShopItem::count())->toBe(0);
});
