<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $table = 'rooms';
    protected $primaryKey = 'room_id';

    protected $fillable = [
        'room_number',
        'floor',
        'base_price',
        'room_type_id',
        'status_id',
        'managed_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'floor' => 'integer',
            'base_price' => 'float',
        ];
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class, 'room_type_id', 'room_type_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(RoomStatus::class, 'status_id', 'status_id');
    }

    public function managedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'managed_by_user_id', 'user_id');
    }

    public function seasons(): BelongsToMany
    {
        return $this->belongsToMany(Season::class, 'room_season_prices', 'room_id', 'season_id')
            ->withPivot('seasonal_price')
            ->withTimestamps();
    }

    public function bookingRooms(): HasMany
    {
        return $this->hasMany(BookingRoom::class, 'room_id', 'room_id');
    }
}
