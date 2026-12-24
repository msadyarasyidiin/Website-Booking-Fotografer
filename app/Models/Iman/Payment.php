<?php

namespace App\Models\Iman;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'iman_payments';

    protected $guarded = ['id'];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}
