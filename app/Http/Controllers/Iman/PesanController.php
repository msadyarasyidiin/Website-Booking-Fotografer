<?php

namespace App\Http\Controllers\Iman;

use App\Models\Iman\Booking;
use App\Models\Iman\Service;
use App\Models\Iman\Studio;
use App\Services\Iman\BookingFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PesanController
{
    public function __construct(private BookingFlow $flow) {}

    public function index(Request $r)
    {
        $this->flow->sweep();
        $q = trim((string) $r->query('q'));
        $status = trim((string) $r->query('status'));
        $orders = Booking::with('slot')->where('user_id', $r->user()->id)
            ->filter($q, $status)->latest('id')->paginate(12)->withQueryString();

        return view('iman.pesanan', compact('orders', 'q', 'status'));
    }

    public function data(Request $r)
    {
        $this->flow->sweep();
        $query = Booking::with('slot')->where('user_id', $r->user()->id)
            ->when(trim((string) $r->query('status')) !== '', fn ($s) => $s->where('state', trim((string) $r->query('status'))));

        if (! $r->ajax() && ! $r->wantsJson()) {
            return to_route('iman.orders');
        }

        return datatables()->of($query)
            ->addColumn('code_link', fn (Booking $b) => '<a href="'.e(route('iman.detail', $b)).'">'.e($b->code()).' <i class="arrow-up" aria-hidden="true"></i></a>')
            ->addColumn('schedule', fn (Booking $b) => $b->slot?->label() ?? '-')
            ->editColumn('price', fn (Booking $b) => 'Rp'.number_format($b->price, 0, ',', '.'))
            ->editColumn('state', fn (Booking $b) => '<span class="state">'.e($b->state).'</span>')
            ->addColumn('actions', fn (Booking $b) => '<a class="link" href="'.e(route('iman.detail', $b)).'">Detail</a> · <a class="link" href="'.e(route('iman.invoice', $b)).'">PDF</a>')
            ->rawColumns(['code_link', 'state', 'actions'])
            ->toJson();
    }

    public function form(Request $r)
    {
        $this->flow->sweep();
        $prev = (string) parse_url(url()->previous(), PHP_URL_PATH);
        if ($prev === '/layanan' || $r->filled('service')) {
            $r->session()->put('iman_pay_return', route('iman.services'));
        } elseif ($prev === '/pesanan') {
            $r->session()->put('iman_pay_return', route('iman.orders'));
        }
        $studio = Studio::current();
        $services = Service::orderBy('id')->get();
        $slots = BookingFlow::openSlots($studio->demo)->get();

        return view('iman.pesan', compact('services', 'slots', 'studio'));
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'service_id' => 'required|integer',
            'slot_id' => 'required|integer',
            'location' => 'required|string|max:255',
            'drive_email' => 'required|email|max:255',
            'customer_phone' => ['nullable', 'string', 'max:25', 'regex:/^(\+?\d[\d\s\-]{7,18})$/'],
            'notes' => 'nullable|string|max:2000',
            'brief' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ]);

        $briefPath = null;
        if ($r->hasFile('brief')) {
            $file = $r->file('brief');
            $briefPath = $file->store('iman-briefs', 'local');
            $data['brief_path'] = $briefPath;
            $data['brief_name'] = $file->getClientOriginalName();
        }

        $this->flow->sweep();
        try {
            $b = $this->flow->create($r->user()->id, $data);
        } catch (\Throwable $e) {
            if ($briefPath) {
                Storage::disk('local')->delete($briefPath);
            }
            throw $e;
        }

        $r->session()->put('iman_pay_return_'.$b->id, $r->session()->get('iman_pay_return', route('iman.orders')));

        return to_route('iman.detail', $b)->with('ok', 'Slot tersimpan. Lanjutkan ke pembayaran DP 30%.');
    }
}
