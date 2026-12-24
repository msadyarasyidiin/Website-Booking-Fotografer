<?php

namespace App\Services\Iman;

use App\Models\Iman\Booking;
use App\Models\Iman\ChangeRequest;
use App\Models\Iman\Payment;
use App\Models\Iman\Service;
use App\Models\Iman\Slot;
use App\Models\Iman\Studio;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingFlow
{
    public const WAIT = 'Menunggu DP';

    public const REVIEW = 'Menunggu persetujuan';

    public const CONFIRMED = 'Dikonfirmasi';

    public const SHOOT = 'Sesi berlangsung';

    public const BILL = 'Menunggu pelunasan';

    public const PAID = 'Lunas';

    public const DONE = 'Selesai';

    public const CANCEL = 'Dibatalkan';

    public const REJECT = 'Ditolak';

    public const ALL_STATES = [
        self::WAIT,
        self::REVIEW,
        self::CONFIRMED,
        self::SHOOT,
        self::BILL,
        self::PAID,
        self::DONE,
        self::CANCEL,
        self::REJECT,
    ];

    public static function check(bool $ok, string $message): void
    {
        if (! $ok) {
            throw ValidationException::withMessages(['booking' => $message]);
        }
    }

    public static function normalizePhone(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    public static function formatPhone(?string $raw): string
    {
        $digits = self::normalizePhone($raw);
        if (! $digits) {
            return '-';
        }
        if (str_starts_with($digits, '62')) {
            return '+62 '.substr($digits, 2);
        }

        return '+'.$digits;
    }

    public static function openSlots(bool $demo, bool $first = true)
    {
        $q = Slot::free()->orderBy('starts_at');
        $now = now(config('iman.timezone'));
        if (! $demo) {
            $first ? $q->whereBetween('starts_at', [$now->copy()->addDays(3)->startOfDay()->toDateTimeString(),
                $now->copy()->addDays(14)->endOfDay()->toDateTimeString()]) : $q->where('starts_at', '>', $now->toDateTimeString());
        }

        return $q;
    }

    public static function studioBadgeCount(): int
    {
        $review = Booking::where('state', self::REVIEW)->count();
        $changes = ChangeRequest::where('state', 'Menunggu')->count();
        $refunds = Payment::where('kind', 'Refund')->whereIn('state', ['Diajukan', 'Gagal'])->count();

        return $review + $changes + $refunds;
    }

    public static function customerBadgeCount(int $userId): int
    {
        return Booking::where('user_id', $userId)
            ->whereIn('state', [self::WAIT, self::BILL])
            ->count();
    }

    public function recordLog(Booking $b, string $title, ?string $note = null, ?int $actorId = null): void
    {
        $b->logs()->create([
            'actor_id' => $actorId ?? auth()->id(),
            'state' => $b->state,
            'title' => $title,
            'note' => $note,
            'created_at' => now(),
        ]);
    }

    public function create(int $user, array $data): Booking
    {
        return DB::transaction(function () use ($user, $data) {
            $demo = Studio::sharedLock()->findOrFail(1)->demo;
            $service = Service::sharedLock()->findOrFail($data['service_id']);
            $slot = Slot::lockForUpdate()->findOrFail($data['slot_id']);
            self::check(self::openSlots($demo)->whereKey($slot->id)->exists(), 'Slot sudah terisi atau di luar jendela H-3 sampai H-14.');

            $phone = self::normalizePhone($data['customer_phone'] ?? null);
            if ($phone) {
                User::whereKey($user)->whereNull('iman_phone')->update(['iman_phone' => $phone]);
            }

            $booking = Booking::create([
                'user_id' => $user,
                'service_id' => $service->id,
                'slot_id' => $slot->id,
                'active_slot_id' => $slot->id,
                'price' => $service->price,
                'name' => $service->name,
                'state' => self::WAIT,
                'drive_email' => $data['drive_email'],
                'customer_phone' => $phone,
                'brief_path' => $data['brief_path'] ?? null,
                'brief_name' => $data['brief_name'] ?? null,
                'location' => $data['location'],
                'notes' => $data['notes'] ?? null,
            ]);

            $this->recordLog($booking, 'Booking dibuat', 'Slot '.$slot->label().' ditahan. Menunggu pembayaran DP 30%.', $user);

            return $booking;
        }, 3);
    }

    // Semua perubahan satu pesanan mengambil kunci yang sama, termasuk hasil simulator.
    public function mutate(Booking $booking, callable $work): void
    {
        $expired = DB::transaction(function () use ($booking, $work) {
            $demo = Studio::sharedLock()->findOrFail(1)->demo;
            $b = Booking::lockForUpdate()->findOrFail($booking->id);
            if (! $demo && $this->expire($b)) {
                return true;
            }
            $work($b, $demo);

            return false;
        }, 3);
        self::check(! $expired, 'Tenggat sudah habis. Status pesanan telah diperbarui.');
    }

    public function sweep(): void
    {
        if (Studio::current()->demo) {
            return;
        }
        Booking::where(function ($q) {
            $q->where(fn ($q) => $q->where('state', self::WAIT)->where('created_at', '<=', now()->subMinutes(30)))
                ->orWhere(fn ($q) => $q->where('state', self::REVIEW)->where('decision_due', '<=', now()));
        })->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                DB::transaction(function () use ($row) {
                    if (! Studio::sharedLock()->findOrFail(1)->demo) {
                        $this->expire(Booking::lockForUpdate()->findOrFail($row->id));
                    }
                }, 3);
            }
        });
    }

    private function expire(Booking $b): bool
    {
        if ($b->state === self::WAIT && now()->gte($b->created_at->copy()->addMinutes(30))
            && ! $b->payments()->where(['kind' => 'DP', 'state' => 'Pending'])->exists()) {
            $this->close($b, self::CANCEL, 'Batas pembayaran DP 30 menit telah habis.', 0, 'Kedaluwarsa otomatis');

            return true;
        }
        if ($b->state === self::REVIEW && now()->gte($b->decision_due)) {
            $this->close($b, self::CANCEL, 'Batas keputusan fotografer enam jam telah habis.', $b->deposit(), 'Batas persetujuan habis');

            return true;
        }

        return false;
    }

    private function close(Booking $b, string $state, string $reason, int $refund, ?string $logTitle = null): void
    {
        $b->update(['state' => $state, 'reason' => $reason, 'active_slot_id' => null, 'decision_due' => null]);
        $b->changes()->where('state', 'Menunggu')->update(['state' => 'Ditutup', 'reply' => $reason]);
        if ($refund) {
            $b->payments()->create(['kind' => 'Refund', 'amount' => $refund, 'state' => 'Diajukan']);
        }
        $this->recordLog($b, $logTitle ?: ($state === self::REJECT ? 'Booking ditolak' : 'Booking dibatalkan'), $reason);
    }

    public function cancelUnpaid(Booking $b, ?string $reason = null): void
    {
        self::check($b->state === self::WAIT, 'Pembatalan mandiri hanya tersedia saat status Menunggu DP.');
        self::check(! $b->payments()->where(['kind' => 'DP', 'state' => 'Berhasil'])->exists(), 'DP sudah tercatat berhasil.');
        $b->payments()->where(['kind' => 'DP', 'state' => 'Pending'])->update(['state' => 'Gagal']);
        $note = trim((string) $reason) !== '' ? trim((string) $reason) : 'Dibatalkan sendiri oleh pelanggan sebelum pembayaran DP.';
        $this->close($b, self::CANCEL, $note, 0, 'Dibatalkan pelanggan (sebelum DP)');
    }

    public function startPayment(Booking $b, string $kind): void
    {
        self::check(($kind === 'DP' && $b->state === self::WAIT) || ($kind === 'Pelunasan' && $b->state === self::BILL),
            'Tagihan ini belum tersedia atau sudah dibayar.');
        $b->payments()->firstOrCreate(['kind' => $kind, 'state' => 'Pending'],
            ['amount' => $kind === 'DP' ? $b->deposit() : $b->price - $b->deposit()]);
    }

    public function result(Booking $b, int $id, string $result, bool $admin, bool $demo): void
    {
        $p = $b->payments()->findOrFail($id);
        abort_unless(($p->kind === 'Refund') === $admin, 403);
        if (in_array($p->state, ['Berhasil', 'Gagal'], true)) {
            return;
        }
        if ($p->kind === 'Refund') {
            $p->update(['state' => $result]);
            $this->recordLog($b, 'Status pengembalian dana: '.$result, 'Transaksi #'.$p->id.' senilai Rp'.number_format($p->amount, 0, ',', '.'));

            return;
        }
        if ($result === 'Pending') {
            return;
        }
        $p->update(['state' => $result]);
        if ($result === 'Gagal') {
            $this->recordLog($b, 'Pembayaran '.$p->kind.' gagal', 'Transaksi #'.$p->id.' dapat dicoba ulang sebelum tenggat.');
            if (! $demo) {
                $this->expire($b);
            }

            return;
        }
        if ($p->kind === 'DP') {
            if (in_array($b->state, [self::CANCEL, self::REJECT], true)) {
                $b->payments()->firstOrCreate(['kind' => 'Refund'], ['amount' => $p->amount, 'state' => 'Diajukan']);

                return;
            }
            self::check($b->state === self::WAIT, 'Status booking telah berubah.');
            $b->update(['state' => self::REVIEW, 'decision_due' => now()->addHours(6)]);
            $this->recordLog($b, 'DP 30% berhasil dibayar', 'Menunggu persetujuan fotografer.');
        } else {
            self::check($b->state === self::BILL, 'Pelunasan belum tersedia.');
            $b->update(['state' => self::PAID]);
            $this->recordLog($b, 'Pelunasan 70% berhasil', 'Menunggu fotografer mengunggah tautan Google Drive.');
        }
    }

    public function retryRefund(Booking $b): void
    {
        $p = $b->payments()->where('kind', 'Refund')->latest('id')->firstOrFail();
        self::check($p->state === 'Gagal', 'Refund sebelumnya belum dipastikan gagal.');
        $b->payments()->create(['kind' => 'Refund', 'state' => 'Diajukan', 'amount' => $p->amount]);
        $this->recordLog($b, 'Percobaan ulang refund dibuat', 'Nominal Rp'.number_format($p->amount, 0, ',', '.'));
    }

    public function handling(Booking $b, string $action, ?string $reason, bool $demo): void
    {
        if (in_array($action, ['approve', 'reject'], true)) {
            self::check($b->state === self::REVIEW, 'Pesanan belum menunggu keputusan.');
            if ($action === 'reject') {
                $this->close($b, self::REJECT, $reason, $b->deposit(), 'Ditolak fotografer');
            } else {
                $b->update(['state' => self::CONFIRMED, 'decision_due' => null]);
                $this->recordLog($b, 'Booking disetujui fotografer', 'Kontak WhatsApp fotografer kini terbuka untuk koordinasi.');
            }
        } elseif ($action === 'cancel') {
            self::check($b->state === self::CONFIRMED, 'Sesi tidak bisa dibatalkan pada tahap ini.');
            $this->close($b, self::CANCEL, $reason, $b->deposit(), 'Dibatalkan oleh fotografer');
        } elseif ($action === 'start') {
            self::check($b->state === self::CONFIRMED && ($demo || now()->gte($b->slot->time())), 'Sesi belum disetujui atau jadwalnya belum tiba.');
            self::check(! $b->changes()->where('state', 'Menunggu')->exists(), 'Putuskan pengajuan pelanggan terlebih dahulu.');
            $b->update(['state' => self::SHOOT]);
            $this->recordLog($b, 'Sesi pemotretan dimulai');
        } else {
            self::check($action === 'finish' && $b->state === self::SHOOT, 'Sesi harus dimulai terlebih dahulu.');
            $b->update(['state' => self::BILL]);
            $this->recordLog($b, 'Sesi pemotretan selesai', 'Tagihan pelunasan 70% dibuka untuk pelanggan.');
        }
    }

    public function requestChange(Booking $b, array $data, bool $demo): void
    {
        self::check($b->state === self::CONFIRMED && ! $b->changes()->where('state', 'Menunggu')->exists(),
            'Periksa status booking atau pengajuan yang masih menunggu.');
        $time = $b->slot->time();
        $now = now(config('iman.timezone'));
        self::check($demo || $now->lt($time), 'Jadwal sesi telah tiba.');
        $refund = $b->deposit();
        if ($data['kind'] === 'Ubah jadwal') {
            self::check($data['cause'] !== 'Biasa' || (($demo || $now->copy()->startOfDay()->lte($time->copy()->subDays(2)->startOfDay())) && $b->reschedules < 1),
                'Perubahan biasa maksimal satu kali dan paling lambat H-2.');
            self::check(self::openSlots($demo, false)->whereKey($data['slot_id'])->exists(), 'Slot pengganti tidak tersedia.');
            $refund = 0;
        } elseif ($data['cause'] !== 'Cuaca buruk' && $now->gte($time->copy()->subDays(7))) {
            $refund = (int) round($refund / 2);
        }
        $b->changes()->create(['kind' => $data['kind'], 'cause' => $data['cause'], 'reason' => $data['reason'],
            'slot_id' => $data['kind'] === 'Ubah jadwal' ? $data['slot_id'] : null, 'state' => 'Menunggu', 'refund' => $refund]);
        $this->recordLog($b, 'Pengajuan '.$data['kind'].' dikirim', $data['cause'].' · '.$data['reason']);
    }

    public function decideChange(Booking $b, int $id, bool $approve, ?string $reply, bool $demo): void
    {
        $r = $b->changes()->findOrFail($id);
        self::check($b->state === self::CONFIRMED && $r->state === 'Menunggu', 'Pengajuan sudah ditutup.');
        if ($approve && $r->kind === 'Ubah jadwal') {
            $newSlot = Slot::lockForUpdate()->findOrFail($r->slot_id);
            self::check(self::openSlots($demo, false)->whereKey($r->slot_id)->exists(), 'Slot pengganti sudah tidak tersedia.');
            $b->update([
                'slot_id' => $r->slot_id,
                'active_slot_id' => $r->slot_id,
                'reschedules' => $b->reschedules + ($r->cause === 'Biasa' ? 1 : 0),
            ]);
            $this->recordLog($b, 'Perubahan jadwal disetujui', 'Jadwal pindah ke '.$newSlot->label().($r->cause !== 'Biasa' ? ' (darurat: tidak mengurangi kuota biasa).' : '.'));
        }
        $r->update(['state' => $approve ? 'Disetujui' : 'Ditolak', 'reply' => $reply]);
        if (! $approve) {
            $this->recordLog($b, 'Pengajuan '.$r->kind.' ditolak', $reply);
        } elseif ($r->kind === 'Pembatalan') {
            $this->close($b, self::CANCEL, $r->reason, $r->refund, 'Pembatalan pelanggan disetujui');
        }
    }
}
