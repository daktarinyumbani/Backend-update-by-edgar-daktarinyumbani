<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    use HasFactory;


    protected $fillable = [
        'id',
        'firstname',
        'middlename',
        'sirname',
        'phone',
        'address',
        'package',
        'payment',
        'verify',
    ];

    protected $casts = [
        'payment' => 'boolean',
        'verify' => 'boolean',
    ];
}
