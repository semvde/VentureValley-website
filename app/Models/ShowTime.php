<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShowTime extends Model
{
    /** @use HasFactory<\Database\Factories\ShowTimeFactory> */
    use HasFactory;

    /**
     * De dagen van de week, genummerd volgens ISO 8601 (maandag = 1).
     */
    public const DAYS = [1 => 'ma', 2 => 'di', 3 => 'wo', 4 => 'do', 5 => 'vr', 6 => 'za', 7 => 'zo'];

    protected $fillable = ['show_id', 'days', 'start_time', 'end_time', 'edition', 'location'];
    protected $touches = ['show'];

    public function show(): BelongsTo
    {
        return $this->belongsTo(Show::class);
    }

    /**
     * De dagnummers waarop deze showtijd geldt, altijd uniek en op volgorde.
     */
    protected function days(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => json_decode($value ?? '[]', true),
            set: fn (array $days) => json_encode(
                collect($days)->map(fn ($day) => (int) $day)->unique()->sort()->values()->all()
            ),
        );
    }

    /**
     * Leesbare weergave van de dagen, zoals "Elke dag", "Ma t/m vr" of "Ma, wo t/m vr".
     */
    protected function daysLabel(): Attribute
    {
        return Attribute::get(function () {
            if (count($this->days) === count(self::DAYS)) {
                return 'Elke dag';
            }

            // Vanaf drie opeenvolgende dagen wordt een reeks ingekort
            $label = collect($this->days)
                ->chunkWhile(fn (int $day, int $key, $chunk) => $day === $chunk->last() + 1)
                ->flatMap(fn ($chunk) => $chunk->count() >= 3
                    ? [self::DAYS[$chunk->first()] . ' t/m ' . self::DAYS[$chunk->last()]]
                    : $chunk->map(fn (int $day) => self::DAYS[$day])->all())
                ->implode(', ');

            return ucfirst($label);
        });
    }
}
