<?php

namespace App\Models\Iman;

use App\Services\Iman\BookingFlow;
use Illuminate\Database\Eloquent\Model;

class Studio extends Model
{
    public $timestamps = false;

    protected $table = 'iman_settings';

    protected $guarded = [];

    protected $casts = ['demo' => 'boolean'];

    public static function current(): self
    {
        return static::findOrFail(1);
    }

    public function formattedWhatsapp(): string
    {
        return BookingFlow::formatPhone($this->whatsapp ?: config('iman.whatsapp', '6282146663459'));
    }

    public function waUrl(string $text = ''): string
    {
        $digits = BookingFlow::normalizePhone($this->whatsapp ?: config('iman.whatsapp', '6282146663459'));

        return 'https://wa.me/'.$digits.($text !== '' ? '?text='.rawurlencode($text) : '');
    }
}
