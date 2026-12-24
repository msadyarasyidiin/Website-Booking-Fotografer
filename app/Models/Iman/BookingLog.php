<?php

namespace App\Models\Iman;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class BookingLog extends Model
{
    public $timestamps = false;

    protected $table = 'iman_booking_logs';

    protected $guarded = ['id'];

    protected $casts = ['created_at' => 'datetime'];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
