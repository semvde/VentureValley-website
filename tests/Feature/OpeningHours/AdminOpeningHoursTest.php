<?php

use App\Models\OpeningHourException;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-10-05 12:00:00');
});

test('visitors without the admin role cannot manage exceptions', function (?User $user) {
    $exception = OpeningHourException::factory()->create();

    if ($user) {
        $this->actingAs($user);
    }

    $this->get('/admin/openingstijden')->assertNotFound();
    $this->get('/admin/openingstijden/create')->assertNotFound();
    $this->post('/admin/openingstijden', ['date' => '2026-10-10', 'is_closed' => '1'])->assertNotFound();
    $this->get("/admin/openingstijden/{$exception->id}/edit")->assertNotFound();
    $this->put("/admin/openingstijden/{$exception->id}", ['date' => '2026-10-10', 'is_closed' => '1'])->assertNotFound();
    $this->delete("/admin/openingstijden/{$exception->id}")->assertNotFound();

    expect(OpeningHourException::sole()->is_closed)->toBeFalse();
})->with([
    'guest' => [null],
    'regular user' => [fn () => User::factory()->create()],
]);

test('overview only shows upcoming exceptions unless the past is requested', function () {
    OpeningHourException::factory()->create(['date' => '2026-10-04', 'note' => 'Notitie van gisteren']);
    OpeningHourException::factory()->create(['date' => '2026-10-05', 'note' => 'Notitie van vandaag']);
    OpeningHourException::factory()->closed()->create(['date' => '2026-10-06', 'note' => 'Notitie van morgen']);

    $this->actingAs(admin());

    $this->get('/admin/openingstijden')
        ->assertOk()
        ->assertSeeInOrder(['10 – 20 uur', 'Notitie van vandaag', 'Gesloten', 'Notitie van morgen'])
        ->assertDontSee('Notitie van gisteren');

    $this->get('/admin/openingstijden?verleden=1')
        ->assertOk()
        ->assertSeeInOrder(['Notitie van gisteren', 'Notitie van vandaag', 'Notitie van morgen']);
});

test('create and edit forms can be rendered', function () {
    $exception = OpeningHourException::factory()->create(['date' => '2026-10-10', 'note' => 'Halloween']);

    $this->actingAs(admin());

    $this->get('/admin/openingstijden/create')->assertOk()->assertSee('name="end_date"', false);
    $this->get("/admin/openingstijden/{$exception->id}/edit")
        ->assertOk()
        ->assertSee('value="2026-10-10"', false)
        ->assertSee('value="Halloween"', false)
        ->assertDontSee('name="end_date"', false);
});

test('admin can create a single exception', function () {
    $this->actingAs(admin())
        ->post('/admin/openingstijden', [
            'date' => '2026-10-10',
            'is_closed' => '0',
            'open_hour' => 7,
            'close_hour' => 20,
            'note' => 'Halloween',
        ])
        ->assertRedirect('/admin/openingstijden')
        ->assertSessionHasNoErrors();

    $exception = OpeningHourException::sole();
    expect($exception->date->toDateString())->toBe('2026-10-10')
        ->and($exception->is_closed)->toBeFalse()
        ->and($exception->open_hour)->toBe(7)
        ->and($exception->close_hour)->toBe(20)
        ->and($exception->note)->toBe('Halloween');
});

test('admin can create an exception for a period', function () {
    $this->actingAs(admin())
        ->post('/admin/openingstijden', [
            'date' => '2026-11-01',
            'end_date' => '2026-11-07',
            'is_closed' => '1',
        ])
        ->assertSessionHasNoErrors();

    expect(OpeningHourException::count())->toBe(7)
        ->and(OpeningHourException::where('is_closed', true)->whereNull('open_hour')->count())->toBe(7);
});

test('creating a period fails when a day already has an exception', function () {
    OpeningHourException::create(['date' => '2026-11-03', 'is_closed' => true]);

    $this->actingAs(admin())
        ->post('/admin/openingstijden', [
            'date' => '2026-11-01',
            'end_date' => '2026-11-07',
            'is_closed' => '1',
        ])
        ->assertSessionHasErrors('date');

    expect(OpeningHourException::count())->toBe(1);
});

test('closing time must be after opening time', function () {
    $this->actingAs(admin())
        ->post('/admin/openingstijden', [
            'date' => '2026-10-10',
            'open_hour' => 20,
            'close_hour' => 7,
        ])
        ->assertSessionHasErrors('close_hour');
});

test('only whole hours from 0 to 24 are allowed', function () {
    $this->actingAs(admin())
        ->post('/admin/openingstijden', [
            'date' => '2026-10-10',
            'open_hour' => '7:01',
            'close_hour' => 25,
        ])
        ->assertSessionHasErrors(['open_hour', 'close_hour']);

    expect(OpeningHourException::count())->toBe(0);
});

test('a period must end after it starts and last at most one year', function (string $endDate) {
    $this->actingAs(admin())
        ->post('/admin/openingstijden', [
            'date' => '2026-11-01',
            'end_date' => $endDate,
            'is_closed' => '1',
        ])
        ->assertSessionHasErrors('end_date');

    expect(OpeningHourException::count())->toBe(0);
})->with([
    'ends before it starts' => '2026-10-31',
    'longer than a year' => '2027-11-02',
]);

test('a note can be at most 100 characters', function () {
    $this->actingAs(admin())
        ->post('/admin/openingstijden', [
            'date' => '2026-10-10',
            'is_closed' => '1',
            'note' => str_repeat('a', 101),
        ])
        ->assertSessionHasErrors('note');
});

test('admin can update an exception', function () {
    $exception = OpeningHourException::factory()->create(['date' => '2026-10-10']);

    $this->actingAs(admin())
        ->put("/admin/openingstijden/{$exception->id}", [
            'date' => '2026-10-10',
            'is_closed' => '1',
        ])
        ->assertRedirect('/admin/openingstijden')
        ->assertSessionHasNoErrors();

    expect($exception->fresh()->is_closed)->toBeTrue()
        ->and($exception->fresh()->open_hour)->toBeNull()
        ->and($exception->fresh()->close_hour)->toBeNull();
});

test('an exception cannot be moved to a date that already has one', function () {
    OpeningHourException::factory()->create(['date' => '2026-10-11']);
    $exception = OpeningHourException::factory()->create(['date' => '2026-10-10']);

    $this->actingAs(admin())
        ->put("/admin/openingstijden/{$exception->id}", [
            'date' => '2026-10-11',
            'is_closed' => '1',
        ])
        ->assertSessionHasErrors('date');

    expect($exception->fresh()->date->toDateString())->toBe('2026-10-10');
});

test('admin can delete an exception', function () {
    $exception = OpeningHourException::factory()->create();

    $this->actingAs(admin())
        ->delete("/admin/openingstijden/{$exception->id}")
        ->assertRedirect('/admin/openingstijden');

    $this->assertModelMissing($exception);
});
