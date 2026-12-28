<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShowTime extends Model
{
    /** @use HasFactory<\Database\Factories\ShowTimeFactory> */
    use HasFactory;

    protected $fillable = ['show_id', 'start_time', 'end_time', 'edition', 'location'];
    protected $touches = ['show'];

    public function show(): BelongsTo
    {
        return $this->belongsTo(Show::class);
    }
}
