<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Season extends Model
{
    protected $table = 'seasons';
    protected $primaryKey = 'season_id';

    protected $fillable = [
        'season_name',
        'start_date',
        'end_date',
        'price_type',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'room_season_prices', 'season_id', 'room_id')
            ->withPivot('seasonal_price')
            ->withTimestamps();
    }
}
