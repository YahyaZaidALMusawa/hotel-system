<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookingRoom extends Model
{
    protected $table = 'booking_rooms';
    protected $primaryKey = 'booking_room_id';

    protected $fillable = [
        'booking_id',
        'room_id',
        'check_in_date',
        'check_out_date',
        'nightly_price',
    ];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'nightly_price' => 'float',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'booking_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id', 'room_id');
    }

    public function stayExtensions(): HasMany
    {
        return $this->hasMany(StayExtension::class, 'booking_room_id', 'booking_room_id');
    }

    public function roomTransfers(): HasMany
    {
        return $this->hasMany(RoomTransfer::class, 'booking_room_id', 'booking_room_id');
    }

    public function inspection(): HasOne
    {
        return $this->hasOne(Inspection::class, 'booking_room_id', 'booking_room_id');
    }
}
