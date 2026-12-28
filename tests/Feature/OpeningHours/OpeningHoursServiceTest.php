<?php

use App\Models\OpeningHourException;
use App\Services\OpeningHours;
use Carbon\CarbonImmutable;

beforeEach(function () {
    config(['park.opening_hours' => ['open' => 9, 'close' => 22]]);
    $this->openingHours = new OpeningHours;
});

test('a day without an exception uses the default hours', function () {
    $day = $this->openingHours->forDate(CarbonImmutable::parse('2026-10-10 15:30'));

    expect($day['date']->toDateTimeString())->toBe('2026-10-10 00:00:00')
        ->and($day)->toMatchArray([
            'is_closed' => false,
            'open' => 9,
            'close' => 22,
            'note' => null,
            'is_exception' => false,
        ]);
});

test('a day with an exception uses its own hours and note', function () {
    OpeningHourException::factory()->create([
        'date' => '2026-10-10',
        'open_hour' => 12,
        'close_hour' => 18,
        'note' => 'Halloween',
    ]);

    expect($this->openingHours->forDate(CarbonImmutable::parse('2026-10-10')))->toMatchArray([
        'is_closed' => false,
        'open' => 12,
        'close' => 18,
        'note' => 'Halloween',
        'is_exception' => true,
    ]);
});

test('a closed day has no hours', function () {
    // Ook als er nog uren in de database staan, mogen die niet getoond worden.
    OpeningHourException::factory()->create([
        'date' => '2026-10-10',
        'is_closed' => true,
        'open_hour' => 12,
        'close_hour' => 18,
    ]);

    expect($this->openingHours->forDate(CarbonImmutable::parse('2026-10-10')))->toMatchArray([
        'is_closed' => true,
        'open' => null,
        'close' => null,
        'is_exception' => true,
    ]);
});

test('a month is split into full weeks from monday to sunday', function (int $year, int $month, int $weeks, int $leading, int $days) {
    $result = $this->openingHours->forMonth($year, $month);
    $cells = $result->flatten(1);

    expect($result)->toHaveCount($weeks)
        ->and($result->every(fn ($week) => $week->count() === 7))->toBeTrue()
        ->and($cells->takeWhile(fn ($day) => $day === null))->toHaveCount($leading)
        ->and($cells->filter())->toHaveCount($days)
        ->and($cells->filter()->first()['date']->day)->toBe(1)
        ->and($cells->filter()->last()['date']->day)->toBe($days);
})->with([
    'starts on thursday' => [2026, 10, 5, 3, 31],
    'starts on sunday' => [2026, 11, 6, 6, 30],
    'exactly four weeks' => [2027, 2, 4, 0, 28],
    'leap year' => [2028, 2, 5, 1, 29],
]);

test('a month only contains its own exceptions', function () {
    OpeningHourException::factory()->closed()->create(['date' => '2026-09-30']);
    OpeningHourException::factory()->closed()->create(['date' => '2026-10-01']);
    OpeningHourException::factory()->closed()->create(['date' => '2026-10-31']);
    OpeningHourException::factory()->closed()->create(['date' => '2026-11-01']);
    OpeningHourException::factory()->closed()->create(['date' => '2025-10-15']);

    $closed = $this->openingHours->forMonth(2026, 10)
        ->flatten(1)
        ->filter()
        ->where('is_closed', true)
        ->map(fn ($day) => $day['date']->toDateString())
        ->values()
        ->all();

    expect($closed)->toBe(['2026-10-01', '2026-10-31']);
});
