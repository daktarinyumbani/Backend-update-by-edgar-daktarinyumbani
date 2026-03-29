<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserInsuranceApplication extends Model
{
    use HasFactory;

    protected $fillable = [

        'user_id',
        'business_id',
        'membership_no',
        'first_name',
        'middle_name',
        'last_name',
        'nida',
        'img_url',
        'application_type',
        'status',
    ];

    public function insurance_status()

    {
        return $this->hasMany(InsuranceApplicationStatus::class);
    }

    public function business()
    {
        return $this->belongsTo(Business::class); 
    }

    public function user()
    {
        return $this->belongsTo(User::class); 
    }
}
