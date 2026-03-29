<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackageInfo extends Model
{

      /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'package_infos';

    use HasFactory;

    protected $fillable = [
        'id',
        'name',
        'benefits',
        'others',
        'provider',
        'price'
    ];
}
