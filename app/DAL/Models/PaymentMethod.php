<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model
{
    protected $table = 'payment_methods';
    protected $primaryKey = 'method_id';

    protected $fillable = [
        'method_name',
        'provider_name',
    ];

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'method_id', 'method_id');
    }
}
