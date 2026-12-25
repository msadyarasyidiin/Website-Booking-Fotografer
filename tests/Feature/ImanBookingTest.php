<?php

namespace Tests\Feature;

use App\Models\Iman\Booking;
use App\Models\Iman\Service;
use App\Models\Iman\Slot;
use App\Models\Iman\Studio;
use App\Models\User;
use App\Services\Iman\BookingFlow as F;
use Database\Seeders\ImanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImanBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private Slot $slot;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'iman.admin_email' => 'studio@example.test',
            'iman.admin_password' => 'test-only-password-123',
            'iman.whatsapp' => '6282146663459',
            'iman.seed_demo_orders' => false,
        ]);
        $this->seed(ImanSeeder::class);
        $this->owner = User::factory()->create(['iman_phone' => '6281234500001']);
        $this->admin = User::where('iman_admin', true)->firstOrFail();
        $this->slot = F::openSlots(false)->firstOrFail();
        $this->service = Service::firstOrFail();
    }

    private function input(Slot $slot, array $extra = []): array
    {
        return array_merge([
            'service_id' => $this->service->id,
            'slot_id' => $slot->id,
            'location' => 'Surabaya',
            'drive_email' => 'uji@example.test',
            'customer_phone' => '+62 81234500001',
        ], $extra);
    }

    private function book(array $extra = []): Booking
    {
        $this->actingAs($this->owner)->post(route('iman.store'), $this->input($this->slot, $extra))->assertSessionHasNoErrors();

        return Booking::latest('id')->firstOrFail();
    }

    private function pay(Booking $b, string $kind, string $outcome = 'Berhasil'): void
    {
        $this->actingAs($this->owner)->post(route('iman.pay', $b), compact('kind'))->assertSessionHasNoErrors();
        $p = $b->payments()->latest('id')->firstOrFail();
        $this->post(route('iman.result', [$b, $p->id]), ['result' => $outcome])->assertSessionHasNoErrors();
    }

    private function approve(Booking $b): void
    {
        $this->pay($b, 'DP');
        $this->actingAs($this->admin)->post(route('iman.action', $b), ['action' => 'approve'])->assertSessionHasNoErrors();
    }

    public function test_full_demo_flow_and_private_contact(): void
    {
        $b = $this->book();
        $this->get(route('iman.detail', $b))->assertOk()->assertDontSee('Hubungi fotografer');
        $this->approve($b);
        $this->actingAs($this->owner)->get(route('iman.detail', $b))->assertOk()->assertSee('Hubungi fotografer')->assertSee('https://wa.me/6282146663459');
        $this->actingAs($this->admin)->post(route('iman.action', $b), ['action' => 'start'])->assertSessionHasErrors();
        $this->post(route('iman.settings'), ['demo' => 1, 'whatsapp' => '+62 82146663459'])->assertSessionHasNoErrors();
        foreach (['start', 'finish'] as $action) {
            $this->post(route('iman.action', $b), compact('action'))->assertSessionHasNoErrors();
        }
        $this->pay($b, 'Pelunasan', 'Gagal');
        $this->pay($b, 'Pelunasan');
        $url = 'https://drive.google.com/drive/folders/test-album';
        $this->actingAs($this->admin)->post(route('iman.document', $b), ['document' => $url])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->get(route('iman.detail', $b))->assertOk()->assertSee($url);
        $this->assertSame(F::DONE, $b->fresh()->state);
        $this->assertEquals($this->service->price, $b->payments()->where('state', 'Berhasil')->sum('amount'));
        $this->assertGreaterThanOrEqual(5, $b->logs()->count());
    }

    public function test_slot_and_role_guards(): void
    {
        $b = $this->book();
        $this->post(route('iman.store'), $this->input($this->slot))->assertSessionHasErrors();
        $this->post(route('iman.action', $b), ['action' => 'approve'])->assertForbidden();
        $this->get(route('iman.studio'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('iman.detail', $b))->assertForbidden();
        $this->post(route('iman.pay', $b), ['kind' => 'DP'])->assertForbidden();
        $this->assertSame(1, Booking::count());
    }

    public function test_pending_and_expiry_are_distinct(): void
    {
        $b = $this->book();
        $this->pay($b, 'DP', 'Pending');
        $this->travel(31)->minutes();
        $this->artisan('iman:tenggat')->assertExitCode(0);
        $this->assertSame(F::WAIT, $b->fresh()->state);
        $p = $b->payments()->firstOrFail();
        $this->post(route('iman.result', [$b, $p->id]), ['result' => 'Gagal'])
            ->assertRedirect(route('iman.orders'))
            ->assertSessionHas('toast_error');
        $this->assertSame(F::CANCEL, $b->fresh()->state);
        $this->assertNull($b->fresh()->active_slot_id);
    }

    public function test_decision_deadline_refunds_once(): void
    {
        $b = $this->book();
        $this->pay($b, 'DP');
        $this->travel(7)->hours();
        $this->artisan('iman:tenggat');
        $this->artisan('iman:tenggat');
        $this->assertSame(F::CANCEL, $b->fresh()->state);
        $this->assertEquals($b->deposit(), $b->payments()->where('kind', 'Refund')->sum('amount'));
        $this->assertSame('Diajukan', $b->payments()->where('kind', 'Refund')->value('state'));
    }

    public function test_demo_bypasses_windows_and_deadlines(): void
    {
        $today = Slot::oldest('starts_at')->firstOrFail();
        $this->actingAs($this->owner)->post(route('iman.store'), $this->input($today))->assertSessionHasErrors();
        Studio::current()->update(['demo' => true]);
        $this->slot = $today;
        $b = $this->book();
        $this->travel(2)->days();
        $this->pay($b, 'DP');
        $this->travel(1)->days();
        $this->artisan('iman:tenggat');
        $this->assertSame(F::REVIEW, $b->fresh()->state);
        $this->actingAs($this->admin)->post(route('iman.action', $b), ['action' => 'approve'])->assertSessionHasNoErrors();
    }

    public function test_reschedule_emergency_quota_and_half_deposit_refund(): void
    {
        $b = $this->book();
        $this->approve($b);
        $open = F::openSlots(false)->take(2)->get();

        // Emergency reschedule (Cuaca buruk) must NOT consume normal reschedule quota
        $this->actingAs($this->owner)->post(route('iman.change', $b), [
            'kind' => 'Ubah jadwal', 'cause' => 'Cuaca buruk', 'reason' => 'Hujan deras di lokasi', 'slot_id' => $open[0]->id,
        ])->assertSessionHasNoErrors();
        $emergency = $b->changes()->latest('id')->firstOrFail();
        $this->actingAs($this->admin)->post(route('iman.decide', [$b, $emergency->id]), ['choice' => 'accept'])->assertSessionHasNoErrors();
        $this->assertSame(0, $b->fresh()->reschedules);

        // Normal reschedule still allowed (quota = 1)
        $this->actingAs($this->owner)->post(route('iman.change', $b), [
            'kind' => 'Ubah jadwal', 'cause' => 'Biasa', 'reason' => 'Penyesuaian lokasi', 'slot_id' => $open[1]->id,
        ])->assertSessionHasNoErrors();
        $change = $b->changes()->latest('id')->firstOrFail();
        $this->actingAs($this->admin)->post(route('iman.decide', [$b, $change->id]), ['choice' => 'accept'])->assertSessionHasNoErrors();
        $this->assertEquals($open[1]->id, $b->fresh()->slot_id);
        $this->assertSame(1, $b->fresh()->reschedules);

        // Cancellation <= 7 days -> 50% DP refund
        $this->actingAs($this->owner)->post(route('iman.change', $b), [
            'kind' => 'Pembatalan', 'cause' => 'Biasa', 'reason' => 'Perubahan rencana',
        ])->assertSessionHasNoErrors();
        $cancel = $b->changes()->latest('id')->firstOrFail();
        $this->actingAs($this->admin)->post(route('iman.decide', [$b, $cancel->id]), ['choice' => 'accept'])->assertSessionHasNoErrors();
        $refund = $b->payments()->where('kind', 'Refund')->firstOrFail();
        $this->assertEquals(round($b->deposit() / 2), $refund->amount);
        $this->post(route('iman.result', [$b, $refund->id]), ['result' => 'Gagal'])->assertSessionHasNoErrors();
        $this->post(route('iman.refund', $b))->assertSessionHasNoErrors();
        $retry = $b->payments()->latest('id')->firstOrFail();
        $this->post(route('iman.result', [$b, $retry->id]), ['result' => 'Berhasil'])->assertSessionHasNoErrors();
        $this->post(route('iman.refund', $b))->assertSessionHasErrors();
        $this->assertEquals(1, $b->payments()->where(['kind' => 'Refund', 'state' => 'Berhasil'])->count());
    }

    public function test_customer_can_self_cancel_unpaid_booking_and_release_slot(): void
    {
        $b = $this->book();
        $this->actingAs($this->owner)->post(route('iman.cancel', $b), ['reason' => 'Salah pilih tanggal'])->assertSessionHasNoErrors();
        $b->refresh();
        $this->assertSame(F::CANCEL, $b->state);
        $this->assertNull($b->active_slot_id);
        $this->assertTrue(Slot::free()->whereKey($b->slot_id)->exists());
    }

    public function test_private_brief_upload_and_protected_download(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('referensi-sesi.pdf', 120, 'application/pdf');
        $b = $this->book(['brief' => $file]);

        $this->assertNotNull($b->brief_path);
        Storage::disk('local')->assertExists($b->brief_path);

        $this->actingAs($this->owner)->get(route('iman.brief', $b))->assertDownload('referensi-sesi.pdf');
        $this->actingAs($this->admin)->get(route('iman.brief', $b))->assertDownload('referensi-sesi.pdf');
        $this->actingAs(User::factory()->create())->get(route('iman.brief', $b))->assertForbidden();
    }

    public function test_modul15_exports_datatables_and_charts(): void
    {
        $b = $this->book();
        $this->approve($b);

        // Invoice PDF (customer & admin)
        $this->actingAs($this->owner)->get(route('iman.invoice', $b))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin)->get(route('iman.invoice', $b))->assertOk()->assertHeader('content-type', 'application/pdf');

        // Studio Excel (.xlsx), Studio PDF, CSV
        $this->actingAs($this->admin)->get(route('iman.exportExcel'))->assertOk();
        $this->actingAs($this->admin)->get(route('iman.exportPdf'))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin)->get(route('iman.export'))->assertDownload('iman-transaksi.csv');

        // Chart.js JSON data
        $this->actingAs($this->admin)->getJson(route('iman.chartData'))
            ->assertOk()
            ->assertJsonStructure(['services' => ['labels', 'counts'], 'states' => ['labels', 'counts'], 'cashflow' => ['labels', 'amounts']]);

        // DataTables Server-Side AJAX (studio & customer)
        $this->actingAs($this->admin)->getJson(route('iman.studioData', ['draw' => 1, 'status' => F::CONFIRMED]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1);
        $this->actingAs($this->owner)->getJson(route('iman.ordersData', ['draw' => 1, 'status' => F::CONFIRMED]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1);
    }

    public function test_profile_guest_middleware_bulk_slots_and_customers_page(): void
    {
        // Guest middleware redirects authenticated users away from login/register
        $this->actingAs($this->owner)->get(route('iman.login'))->assertRedirect();
        $this->actingAs($this->owner)->get(route('iman.register'))->assertRedirect();

        // Profile & password update
        $this->actingAs($this->owner)->get(route('iman.profile'))->assertOk();
        $this->actingAs($this->owner)->post(route('iman.profile.update'), [
            'name' => 'Pelanggan Baru', 'username' => 'pelanggan_baru', 'email' => $this->owner->email, 'phone' => '081299998888',
        ])->assertSessionHasNoErrors();
        $this->assertSame('6281299998888', $this->owner->fresh()->iman_phone);
        $this->assertSame('pelanggan_baru', $this->owner->fresh()->iman_username);

        $this->owner->forceFill(['password' => Hash::make('sandilama123')])->save();
        $this->actingAs($this->owner)->post(route('iman.profile.password'), [
            'current_password' => 'sandilama123', 'password' => 'sandibaru456', 'password_confirmation' => 'sandibaru456',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('sandibaru456', $this->owner->fresh()->password));

        // Login via username
        $this->post(route('iman.logout'));
        $this->post(route('iman.signin'), ['login' => 'pelanggan_baru', 'password' => 'sandibaru456'])
            ->assertRedirect(route('iman.orders'));
        $this->actingAs($this->owner)->get(route('iman.home'))->assertSee('pelanggan_baru');

        // Bulk slot generation & customers admin page
        $before = Slot::count();
        $this->actingAs($this->admin)->post(route('iman.bulkSlots'), [
            'start_date' => now(config('iman.timezone'))->addDays(30)->format('Y-m-d'),
            'end_date' => now(config('iman.timezone'))->addDays(32)->format('Y-m-d'),
            'times' => '09:00, 15:00',
        ])->assertSessionHasNoErrors();
        $this->assertSame($before + 6, Slot::count());

        $this->actingAs($this->admin)->get(route('iman.customers'))->assertOk()->assertSee('Pelanggan Baru');
    }

    public function test_public_dashboard_and_management_pages_render(): void
    {
        foreach (['home', 'services', 'archive', 'schedule', 'faq', 'login', 'register'] as $name) {
            $this->get(route('iman.'.$name))->assertOk();
        }
        $this->get(route('iman.faq'))->assertSee('+62 82146663459');
        $this->get(route('iman.form'))->assertRedirect(route('iman.login'));
        $this->actingAs($this->admin)->get(route('iman.studio'))->assertOk();
        foreach (['layanan', 'foto', 'jadwal'] as $type) {
            $this->get(route('iman.manage', $type))->assertOk();
        }
    }

    public function test_unpaid_slot_is_released_and_historical_price_is_preserved(): void
    {
        $b = $this->book();
        $this->service->update(['price' => 399000]);
        $this->travel(31)->minutes();
        $this->artisan('iman:tenggat');
        $this->assertSame(F::CANCEL, $b->fresh()->state);
        $this->assertSame(350000, $b->fresh()->price);
        $this->assertTrue(Slot::free()->whereKey($b->slot_id)->exists());
    }

    public function test_private_slot_return_and_admin_crud(): void
    {
        $target = route('iman.form', ['service' => $this->service->id, 'slot' => $this->slot->id]);
        $this->get($target)->assertRedirect(route('iman.login'));
        $this->post(route('iman.signup'), [
            'name' => 'Pelanggan', 'username' => 'pelanggan_uji', 'email' => 'new@example.test', 'phone' => '081234567890',
            'password' => 'latihan-aman-123', 'password_confirmation' => 'latihan-aman-123',
        ])->assertRedirect($target);
        $this->get($target)->assertOk();
        $this->actingAs($this->admin)->post(route('iman.save', 'layanan'), [
            'name' => 'Sesi lanskap', 'category' => 'Outdoor', 'price' => 400000,
            'duration' => '2 jam', 'edited_photos' => '20 foto edited', 'turnaround' => '3 hari kerja',
            'description' => 'Foto lanskap sore.',
        ])->assertSessionHasNoErrors();
        $s = Service::where('name', 'Sesi lanskap')->firstOrFail();
        $this->delete(route('iman.remove', ['layanan', $s->id]))->assertSessionHasNoErrors();
        $this->assertSoftDeleted('iman_services', ['id' => $s->id]);
    }

    public function test_rejection_and_idempotent_refund(): void
    {
        $b = $this->book();
        $this->pay($b, 'DP');
        $this->actingAs($this->admin)->post(route('iman.action', $b), ['action' => 'reject', 'reason' => 'Fotografer berhalangan.'])->assertSessionHasNoErrors();
        $r = $b->payments()->where('kind', 'Refund')->firstOrFail();
        $this->assertEquals($b->deposit(), $r->amount);
        foreach (['Pending', 'Berhasil', 'Berhasil'] as $result) {
            $this->post(route('iman.result', [$b, $r->id]), compact('result'))->assertSessionHasNoErrors();
        }
        $this->assertEquals(1, $b->payments()->where('kind', 'Refund')->count());
        $this->actingAs($this->owner)->get(route('iman.detail', $b))->assertDontSee('Hubungi fotografer');
    }

    public function test_demo_seeder_generates_dummy_bookings(): void
    {
        $seeder = new ImanSeeder;
        $seeder->seedDemoOrders($this->admin);
        $this->assertSame(8, Booking::count());
    }
}
