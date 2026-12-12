<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inspection extends Model
{
    protected $table = 'inspections';
    protected $primaryKey = 'inspection_id';

    protected $fillable = [
        'inspection_date',
        'has_damage',
        'damage_cost',
        'booking_room_id',
    ];

    protected function casts(): array
    {
        return [
            'inspection_date' => 'datetime',
            'has_damage' => 'boolean',
            'damage_cost' => 'float',
        ];
    }

    public function bookingRoom(): BelongsTo
    {
        return $this->belongsTo(BookingRoom::class, 'booking_room_id', 'booking_room_id');
    }
}
