<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomStatus extends Model
{
    protected $table = 'room_statuses';
    protected $primaryKey = 'status_id';

    protected $fillable = [
        'status_name',
        'status_code',
        'color',
    ];

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class, 'status_id', 'status_id');
    }
}
