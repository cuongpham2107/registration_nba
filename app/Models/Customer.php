<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{

    /**
     * The attributes that are mass assignable.
     */
    protected $guarded = [];

    protected $attributes = [
        'type' => 'phone',
    ];
    
    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }

    public function registrationVehicle()
    {
        return $this->belongsTo(RegistrationVehicle::class);
    }

    protected $casts = [
        'areas' => 'array',
    ];
}
