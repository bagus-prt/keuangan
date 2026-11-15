<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    // Satu proyek dapat memiliki banyak pengajuan
    public function paymentRequests(): HasMany
    {
        return $this->hasMany('App\\Models\\PaymentRequest');
    }
}
