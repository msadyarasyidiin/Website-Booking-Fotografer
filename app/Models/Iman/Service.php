<?php

namespace App\Models\Iman;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes;

    protected $table = 'iman_services';

    protected $guarded = ['id'];
}
