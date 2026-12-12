<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class RoomSeasonPrice extends Pivot
{
    protected $table = 'room_season_prices';
    public $incrementing = false;

    protected $fillable = [
        'room_id',
        'season_id',
        'seasonal_price',
    ];

    protected function casts(): array
    {
        return [
            'seasonal_price' => 'float',
        ];
    }
}
