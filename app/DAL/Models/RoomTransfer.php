<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomTransfer extends Model
{
    protected $table = 'room_transfers';
    protected $primaryKey = 'transfer_id';

    protected $fillable = [
        'transfer_date',
        'reason',
        'price_difference',
        'booking_room_id',
        'to_room_id',
    ];

    protected function casts(): array
    {
        return [
            'transfer_date' => 'date',
            'price_difference' => 'float',
        ];
    }

    public function bookingRoom(): BelongsTo
    {
        return $this->belongsTo(BookingRoom::class, 'booking_room_id', 'booking_room_id');
    }

    public function toRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'to_room_id', 'room_id');
    }
}
