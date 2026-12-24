<?php

namespace App\Models\Iman;

use App\Models\User;
use App\Services\Iman\BookingFlow;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $table = 'iman_bookings';

    protected $guarded = ['id'];

    protected $casts = ['decision_due' => 'datetime', 'price' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function slot()
    {
        return $this->belongsTo(Slot::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function changes()
    {
        return $this->hasMany(ChangeRequest::class);
    }

    public function logs()
    {
        return $this->hasMany(BookingLog::class)->orderByDesc('id');
    }

    public function deposit(): int
    {
        return (int) round($this->price * 0.3);
    }

    public function balance(): int
    {
        return $this->price - $this->deposit();
    }

    public function code(): string
    {
        return 'IM-'.str_pad($this->id, 5, '0', STR_PAD_LEFT);
    }

    public function scopeFilter($query, string $q, string $status = '', bool $withUser = false)
    {
        return $query
            ->when($status !== '', fn ($s) => $s->where('state', $status))
            ->when($q !== '', fn ($s) => $s->where(function ($s) use ($q, $withUser) {
                $s->where('name', 'like', "%$q%")->orWhere('state', 'like', "%$q%");
                if ($withUser) {
                    $s->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%"));
                }
                $num = preg_replace('/^IM-/i', '', $q);
                if (ctype_digit($num) && (int) $num > 0) {
                    $s->orWhere('id', (int) $num);
                }
            }));
    }

    public function customerPhoneDigits(): ?string
    {
        return BookingFlow::normalizePhone($this->customer_phone ?: $this->user?->iman_phone);
    }

    public function customerPhoneLabel(): ?string
    {
        $digits = $this->customerPhoneDigits();

        return $digits ? BookingFlow::formatPhone($digits) : null;
    }

    public function customerWaUrl(): ?string
    {
        $digits = $this->customerPhoneDigits();
        if (! $digits) {
            return null;
        }
        $msg = 'Halo '.$this->user->name.', ini dari IMAN Studio terkait booking '.$this->code().' ('.$this->name.').';

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($msg);
    }
}
