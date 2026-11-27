<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'company',
        'avatar',
        'city',
        'address',
        'notes',
        'status',
    ];

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }
}
