<?php

use App\Models\OpeningHourException;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-10-05 12:00:00');
});

test('calendar shows default opening hours for the current month', function () {
    $this->get('/openingstijden')
        ->assertOk()
        ->assertSee('Oktober 2026')
        ->assertSee('7u – 24u');
});

test('calendar shows exceptions', function () {
    OpeningHourException::create(['date' => '2026-10-10', 'open_hour' => 7, 'close_hour' => 20]);
    OpeningHourException::create(['date' => '2026-10-11', 'is_closed' => true, 'note' => 'Testnotitie']);

    $this->get('/openingstijden')
        ->assertOk()
        ->assertSee('7u – 20u')
        ->assertSee('Gesloten')
        ->assertSee('Testnotitie');
});

test('details panel shows today by default, also when viewing another month', function () {
    OpeningHourException::create(['date' => '2026-10-05', 'open_hour' => 9, 'close_hour' => 18, 'note' => 'Notitie van vandaag']);

    foreach (['/openingstijden', '/openingstijden?maand=2026-11'] as $url) {
        $response = $this->get($url)
            ->assertOk()
            ->assertSee("selected: '2026-10-05'", false)
            ->assertSee('Maandag 5 oktober 2026')
            ->assertSee('Geopend van 9:00 tot 18:00')
            ->assertSee('Notitie van vandaag')
            ->assertSee('welke attracties op maandag 5 oktober');

        expect(substr_count($response->getContent(), 'Maandag 5 oktober 2026'))->toBe(1);
    }
});

test('calendar month is limited to the current month and three months ahead', function () {
    $this->get('/openingstijden?maand=2027-01')->assertOk()->assertSee('Januari 2027');
    $this->get('/openingstijden?maand=2027-05')->assertOk()->assertSee('Januari 2027');
    $this->get('/openingstijden?maand=2025-01')->assertOk()->assertSee('Oktober 2026');
    $this->get('/openingstijden?maand=onzin')->assertOk()->assertSee('Oktober 2026');
});

test('calendar only links to months that can be visited', function () {
    $this->get('/openingstijden')
        ->assertDontSee('aria-label="Vorige maand"', false)
        ->assertSee('maand=2026-11');

    $this->get('/openingstijden?maand=2026-11')
        ->assertSee('maand=2026-10')
        ->assertSee('maand=2026-12');

    $this->get('/openingstijden?maand=2027-01')
        ->assertSee('maand=2026-12')
        ->assertDontSee('aria-label="Volgende maand"', false);
});

test('calendar survives month values that do not exist', function (string $query) {
    $this->get("/openingstijden?{$query}")->assertOk();
})->with(['maand=2026-13', 'maand=2026-00']);

test('calendar survives an array as month value', function () {
    $this->get('/openingstijden?maand[]=2026-11')->assertOk();
});
