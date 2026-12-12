<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StayExtension extends Model
{
    protected $table = 'stay_extensions';
    protected $primaryKey = 'extension_id';

    protected $fillable = [
        'extension_date',
        'new_check_out',
        'extra_nights',
        'booking_room_id',
    ];

    protected function casts(): array
    {
        return [
            'extension_date' => 'date',
            'new_check_out' => 'date',
            'extra_nights' => 'integer',
        ];
    }

    public function bookingRoom(): BelongsTo
    {
        return $this->belongsTo(BookingRoom::class, 'booking_room_id', 'booking_room_id');
    }
}
