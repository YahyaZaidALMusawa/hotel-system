<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceType extends Model
{
    protected $table = 'service_types';
    protected $primaryKey = 'service_type_id';

    protected $fillable = [
        'service_name',
    ];

    public function serviceInvoices(): HasMany
    {
        return $this->hasMany(ServiceInvoice::class, 'service_type_id', 'service_type_id');
    }
}
