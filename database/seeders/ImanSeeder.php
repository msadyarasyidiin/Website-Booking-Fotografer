<?php

namespace Database\Seeders;

use App\Models\Iman\Booking;
use App\Models\Iman\Photo;
use App\Models\Iman\Service;
use App\Models\Iman\Slot;
use App\Models\Iman\Studio;
use App\Models\User;
use App\Services\Iman\BookingFlow;
use Database\Factories\ImanBookingFactory;
use Database\Factories\ImanSlotFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ImanSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('iman.admin_email');
        $password = config('iman.admin_password');
        $wa = BookingFlow::normalizePhone((string) config('iman.whatsapp', '6282146663459'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 12 || ! preg_match('/^[1-9][0-9]{7,14}$/', (string) $wa)) {
            throw new \RuntimeException('Isi IMAN_ADMIN_EMAIL, IMAN_ADMIN_PASSWORD (minimal 12 karakter), dan IMAN_WHATSAPP (format 628...) di .env.');
        }
        $admin = User::firstOrNew(['email' => $email]);
        if ($admin->exists && ! $admin->iman_admin) {
            throw new \RuntimeException('Email admin sudah dipakai akun pelanggan. Gunakan email khusus fotografer.');
        }
        if (! $admin->exists) {
            $admin->forceFill([
                'name' => 'Iman',
                'password' => Hash::make($password),
                'iman_admin' => true,
                'iman_username' => 'iman',
                'iman_phone' => $wa,
            ])->save();
        } elseif (! $admin->iman_username) {
            $admin->forceFill(['iman_username' => 'iman'])->save();
        }
        Studio::firstOrCreate(['id' => 1], ['demo' => false, 'whatsapp' => $wa]);
        $packs = [
            ['Automotive Photography', 'Automotive', 350000, '2 jam', '30 foto edited', '3–5 hari kerja', 'Sesi foto otomotif dengan fokus pada bentuk dan detail kendaraan.'],
            ['Automotive Cinematic', 'Automotive', 750000, '3 jam', 'Video 60–90 dtk (4K)', '5–7 hari kerja', 'Film pendek untuk merekam karakter dan gerak kendaraan.'],
            ['Automotive Photo & Video', 'Automotive', 1000000, '4 jam', '35 foto + video 90 dtk', '5–7 hari kerja', 'Dokumentasi otomotif dalam satu paket foto dan video.'],
            ['Outdoor Photoshoot', 'Outdoor', 300000, '2 jam', '25 foto edited', '3–4 hari kerja', 'Potret di ruang terbuka dengan cahaya alami.'],
            ['Hiking Photography', 'Adventure', 600000, '1 hari perjalanan', '50 foto edited', '5–7 hari kerja', 'Dokumentasi perjalanan mendaki dan lanskap sepanjang jalur.'],
            ['Adventure Photo & Video', 'Adventure', 1200000, '1–2 hari perjalanan', '60 foto + film pendek', '7–10 hari kerja', 'Cerita perjalanan dalam rangkaian foto dan video.'],
        ];
        foreach ($packs as [$name, $category, $price, $duration, $edited, $turnaround, $description]) {
            $svc = Service::withTrashed()->firstOrCreate(
                compact('name'),
                [
                    'category' => $category,
                    'price' => $price,
                    'duration' => $duration,
                    'edited_photos' => $edited,
                    'turnaround' => $turnaround,
                    'description' => $description,
                ]
            );
            if (! $svc->wasRecentlyCreated && $svc->duration === '2 jam' && $duration !== '2 jam') {
                $svc->update(['duration' => $duration, 'edited_photos' => $edited, 'turnaround' => $turnaround]);
            }
        }
        foreach (json_decode(file_get_contents(__DIR__.'/iman-photos.json'), true) as $photo) {
            Photo::firstOrCreate(['path' => $photo['path']], $photo);
        }
        for ($day = 0; $day <= 21; $day++) {
            foreach ([8, 13] as $hour) {
                $time = now(config('iman.timezone'))->addDays($day)->setTime($hour, 0)->toDateTimeString();
                Slot::firstOrCreate(ImanSlotFactory::new()->state(['starts_at' => $time])->raw());
            }
        }

        if (config('iman.seed_demo_orders', true) && ! app()->runningUnitTests() && Booking::count() === 0) {
            $this->seedDemoOrders($admin);
        }
    }

    public function seedDemoOrders(User $admin): void
    {
        $customers = [
            ['Dimas Pratama', 'dimas@example.test', '6281234560001', 'dimas'],
            ['Nadia Kusuma', 'nadia@example.test', '6281234560002', 'nadia'],
            ['Bagas Saputra', 'bagas@example.test', '6281234560003', 'bagas'],
            ['Rina Wulandari', 'rina@example.test', '6281234560004', 'rina'],
            ['Fajar Nugroho', 'fajar@example.test', '6281234560005', 'fajar'],
        ];

        $users = collect($customers)->map(fn ($c) => User::firstOrCreate(
            ['email' => $c[1]],
            ['name' => $c[0], 'password' => Hash::make('pelanggan123'), 'iman_admin' => false, 'iman_phone' => $c[2], 'iman_username' => $c[3]]
        ));

        $services = Service::orderBy('id')->get();
        $scenarios = [
            ['days' => -12, 'hour' => 8,  'svc' => 0, 'user' => 0, 'state' => BookingFlow::DONE,      'loc' => 'Pakuwon City, Surabaya'],
            ['days' => -9,  'hour' => 13, 'svc' => 2, 'user' => 1, 'state' => BookingFlow::DONE,      'loc' => 'Bukit Jaddih, Bangkalan'],
            ['days' => -5,  'hour' => 8,  'svc' => 3, 'user' => 2, 'state' => BookingFlow::DONE,      'loc' => 'Hutan Bambu Keputih, Surabaya'],
            ['days' => -3,  'hour' => 13, 'svc' => 4, 'user' => 3, 'state' => BookingFlow::PAID,      'loc' => 'Gunung Pundak, Mojokerto'],
            ['days' => -2,  'hour' => 8,  'svc' => 1, 'user' => 4, 'state' => BookingFlow::CANCEL,    'loc' => 'Tunjungan, Surabaya'],
            ['days' => 5,   'hour' => 8,  'svc' => 0, 'user' => 0, 'state' => BookingFlow::CONFIRMED, 'loc' => 'Citraland, Surabaya'],
            ['days' => 7,   'hour' => 13, 'svc' => 5, 'user' => 1, 'state' => BookingFlow::REVIEW,    'loc' => 'Gunung Penanggungan, Pasuruan'],
            ['days' => 9,   'hour' => 8,  'svc' => 3, 'user' => 2, 'state' => BookingFlow::WAIT,      'loc' => 'Kenjeran Park, Surabaya'],
        ];

        foreach ($scenarios as $idx => $s) {
            $slotTime = now(config('iman.timezone'))->addDays($s['days'])->setTime($s['hour'], 0)->toDateTimeString();
            $slot = Slot::firstOrCreate(['starts_at' => $slotTime]);
            $service = $services[$s['svc']] ?? $services->first();
            $customer = $users[$s['user']];
            $isActive = ! in_array($s['state'], [BookingFlow::CANCEL, BookingFlow::REJECT, BookingFlow::DONE], true);

            $booking = ImanBookingFactory::new()->create([
                'user_id' => $customer->id,
                'service_id' => $service->id,
                'slot_id' => $slot->id,
                'active_slot_id' => $isActive ? $slot->id : null,
                'name' => $service->name,
                'price' => $service->price,
                'location' => $s['loc'],
                'drive_email' => $customer->email,
                'customer_phone' => $customer->iman_phone,
                'state' => $s['state'],
                'decision_due' => $s['state'] === BookingFlow::REVIEW ? now()->addHours(5) : null,
                'document' => $s['state'] === BookingFlow::DONE ? 'https://drive.google.com/drive/folders/demo-iman-0'.($idx + 1) : null,
                'reason' => $s['state'] === BookingFlow::CANCEL ? 'Perubahan rencana kegiatan pelanggan.' : null,
                'created_at' => now()->addDays(min(0, $s['days'] - 2)),
            ]);

            $dp = $booking->deposit();
            $balance = $booking->balance();

            $booking->logs()->create([
                'actor_id' => $customer->id,
                'state' => BookingFlow::WAIT,
                'title' => 'Booking dibuat',
                'note' => 'Data dummy seeder untuk '.$service->name,
                'created_at' => $booking->created_at,
            ]);

            if ($s['state'] !== BookingFlow::WAIT) {
                $booking->payments()->create(['kind' => 'DP', 'amount' => $dp, 'state' => 'Berhasil']);
                $booking->logs()->create([
                    'actor_id' => $customer->id,
                    'state' => BookingFlow::REVIEW,
                    'title' => 'DP 30% berhasil dibayar',
                    'created_at' => $booking->created_at->copy()->addMinutes(12),
                ]);
            }

            if (in_array($s['state'], [BookingFlow::CONFIRMED, BookingFlow::PAID, BookingFlow::DONE], true)) {
                $booking->logs()->create([
                    'actor_id' => $admin->id,
                    'state' => BookingFlow::CONFIRMED,
                    'title' => 'Booking disetujui fotografer',
                    'created_at' => $booking->created_at->copy()->addHours(1),
                ]);
            }

            if (in_array($s['state'], [BookingFlow::PAID, BookingFlow::DONE], true)) {
                $booking->payments()->create(['kind' => 'Pelunasan', 'amount' => $balance, 'state' => 'Berhasil']);
                $booking->logs()->create([
                    'actor_id' => $customer->id,
                    'state' => BookingFlow::PAID,
                    'title' => 'Pelunasan 70% berhasil',
                    'created_at' => $booking->created_at->copy()->addDays(1),
                ]);
            }

            if ($s['state'] === BookingFlow::DONE) {
                $booking->logs()->create([
                    'actor_id' => $admin->id,
                    'state' => BookingFlow::DONE,
                    'title' => 'Tautan Google Drive dikirim',
                    'created_at' => $booking->created_at->copy()->addDays(2),
                ]);
            }

            if ($s['state'] === BookingFlow::CANCEL) {
                $booking->payments()->create(['kind' => 'Refund', 'amount' => (int) round($dp / 2), 'state' => 'Berhasil']);
                $booking->logs()->create([
                    'actor_id' => $admin->id,
                    'state' => BookingFlow::CANCEL,
                    'title' => 'Pembatalan pelanggan disetujui',
                    'note' => 'Refund 50% DP telah diproses.',
                    'created_at' => $booking->created_at->copy()->addHours(4),
                ]);
            }
        }
    }
}
