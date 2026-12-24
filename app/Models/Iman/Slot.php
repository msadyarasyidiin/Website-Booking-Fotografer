<?php

namespace App\Models\Iman;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Slot extends Model
{
    protected $table = 'iman_slots';

    protected $guarded = ['id'];

    // Slot disimpan sebagai jam dinding WIB, terlepas dari timezone aplikasi induk.
    public function time(): Carbon
    {
        return Carbon::parse($this->starts_at, config('iman.timezone'));
    }

    public function label(): string
    {
        return $this->time()->format('d/m/Y · H:i').' WIB';
    }

    public function scopeFree($query)
    {
        return $query->whereNotIn('id', Booking::whereNotNull('active_slot_id')->select('active_slot_id'));
    }
}
