<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $table = 'bookings';
    protected $primaryKey = 'booking_id';

    protected $fillable = [
        'booking_date',
        'booking_status',
        'special_requests',
        'discount_amount',
        'customer_id',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'discount_amount' => 'float',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'customer_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id', 'user_id');
    }

    public function companions(): HasMany
    {
        return $this->hasMany(Companion::class, 'booking_id', 'booking_id');
    }

    public function bookingRooms(): HasMany
    {
        return $this->hasMany(BookingRoom::class, 'booking_id', 'booking_id');
    }

    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class, 'booking_id', 'booking_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'booking_id', 'booking_id');
    }

    public function serviceInvoices(): HasMany
    {
        return $this->hasMany(ServiceInvoice::class, 'booking_id', 'booking_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'booking_id', 'booking_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'booking_id', 'booking_id');
    }

    public function cancellation(): HasOne
    {
        return $this->hasOne(Cancellation::class, 'booking_id', 'booking_id');
    }
}
