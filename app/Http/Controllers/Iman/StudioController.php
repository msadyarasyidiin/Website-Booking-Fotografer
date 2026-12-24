<?php

namespace App\Http\Controllers\Iman;

use App\Exports\ImanTransactionsExport;
use App\Models\Iman\Booking;
use App\Models\Iman\Payment;
use App\Models\Iman\Photo;
use App\Models\Iman\Service;
use App\Models\Iman\Slot;
use App\Models\Iman\Studio;
use App\Models\User;
use App\Services\Iman\BookingFlow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class StudioController
{
    public function index(Request $r, BookingFlow $flow)
    {
        $flow->sweep();
        $studio = Studio::current();
        $q = trim((string) $r->query('q'));
        $status = trim((string) $r->query('status'));
        $orders = Booking::with('user', 'slot')->filter($q, $status, true)->latest('id')->paginate(12)->withQueryString();
        $counts = Booking::selectRaw('state, count(*) as total')->groupBy('state')->pluck('total', 'state');
        $cash = Payment::where('state', 'Berhasil')->selectRaw("coalesce(sum(case when kind='Refund' then -amount else amount end),0) as net")->value('net');

        return view('iman.studio', compact('orders', 'studio', 'counts', 'cash', 'q', 'status'));
    }

    public function data(Request $r, BookingFlow $flow)
    {
        $flow->sweep();
        $query = Booking::with('user', 'slot')
            ->when(trim((string) $r->query('status')) !== '', fn ($s) => $s->where('state', trim((string) $r->query('status'))));

        if (! $r->ajax() && ! $r->wantsJson()) {
            return to_route('iman.studio');
        }

        return datatables()->of($query)
            ->addColumn('code_link', fn (Booking $b) => '<a href="'.e(route('iman.detail', $b)).'">'.e($b->code()).' <i class="arrow-up" aria-hidden="true"></i></a>')
            ->addColumn('customer', fn (Booking $b) => $b->user?->name ?? '-')
            ->addColumn('schedule', fn (Booking $b) => $b->slot?->label() ?? '-')
            ->editColumn('price', fn (Booking $b) => 'Rp'.number_format($b->price, 0, ',', '.'))
            ->editColumn('state', fn (Booking $b) => '<span class="state">'.e($b->state).'</span>')
            ->addColumn('actions', fn (Booking $b) => '<a class="link" href="'.e(route('iman.detail', $b)).'">Kelola</a> · <a class="link" href="'.e(route('iman.invoice', $b)).'">PDF</a>')
            ->filterColumn('customer', fn ($q, $k) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%$k%")->orWhere('email', 'like', "%$k%")))
            ->rawColumns(['code_link', 'state', 'actions'])
            ->toJson();
    }

    public function chartData(BookingFlow $flow)
    {
        $flow->sweep();
        $byService = Booking::selectRaw('name, count(*) as total')->groupBy('name')->orderByDesc('total')->get();
        $byState = Booking::selectRaw('state, count(*) as total')->groupBy('state')->orderByDesc('total')->get();

        return response()->json([
            'services' => ['labels' => $byService->pluck('name')->values(), 'counts' => $byService->pluck('total')->map(fn ($v) => (int) $v)->values()],
            'states' => ['labels' => $byState->pluck('state')->values(), 'counts' => $byState->pluck('total')->map(fn ($v) => (int) $v)->values()],
            'cashflow' => [
                'labels' => ['DP 30%', 'Pelunasan 70%', 'Refund'],
                'amounts' => [
                    (int) Payment::where(['kind' => 'DP', 'state' => 'Berhasil'])->sum('amount'),
                    (int) Payment::where(['kind' => 'Pelunasan', 'state' => 'Berhasil'])->sum('amount'),
                    (int) Payment::where(['kind' => 'Refund', 'state' => 'Berhasil'])->sum('amount'),
                ],
            ],
        ]);
    }

    public function pelanggan(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $customers = User::where('iman_admin', false)
            ->when($q !== '', fn ($s) => $s->where(fn ($u) => $u->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")->orWhere('iman_phone', 'like', "%$q%")))
            ->addSelect([
                'bookings_count' => Booking::selectRaw('count(*)')->whereColumn('user_id', 'users.id'),
                'completed_count' => Booking::selectRaw('count(*)')->whereColumn('user_id', 'users.id')->where('state', BookingFlow::DONE),
            ])->latest('id')->paginate(15)->withQueryString();

        return view('iman.pelanggan', compact('customers', 'q'));
    }

    public function pengaturan(Request $r)
    {
        $d = $r->validate(['demo' => 'required|boolean', 'whatsapp' => ['required', 'string', 'max:25', 'regex:/^(\+?\d[\d\s\-]{7,18})$/']]);
        $digits = BookingFlow::normalizePhone($d['whatsapp']);
        BookingFlow::check((bool) preg_match('/^[1-9][0-9]{7,14}$/', (string) $digits), 'Format nomor WhatsApp tidak valid.');
        Studio::current()->update(['demo' => $d['demo'], 'whatsapp' => $digits]);

        return to_route('iman.studio')->with('ok', 'Pengaturan studio tersimpan.');
    }

    public function exportCsv()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Booking', 'Jenis', 'Nominal (Rp)', 'Status', 'Tanggal (UTC)'], ',', '"', '');
            foreach (Payment::orderBy('id')->cursor() as $p) {
                fputcsv($out, [$p->id, $p->booking_id, $p->kind, $p->amount, $p->state, $p->created_at->utc()->toDateTimeString()], ',', '"', '');
            }
            fclose($out);
        }, 'iman-transaksi.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportExcel()
    {
        return Excel::download(new ImanTransactionsExport, 'iman-transaksi.xlsx');
    }

    public function exportPdf(BookingFlow $flow)
    {
        $flow->sweep();
        $studio = Studio::current();
        $orders = Booking::with('user', 'slot')->latest('id')->get();
        $counts = Booking::selectRaw('state, count(*) as total')->groupBy('state')->pluck('total', 'state');
        $cash = Payment::where('state', 'Berhasil')->selectRaw("coalesce(sum(case when kind='Refund' then -amount else amount end),0) as net")->value('net');

        return Pdf::loadView('iman.laporan', compact('studio', 'orders', 'counts', 'cash'))->download('iman-laporan-studio.pdf');
    }

    public function jadwalMassal(Request $r)
    {
        $d = $r->validate(['start_date' => 'required|date_format:Y-m-d', 'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date', 'times' => 'required|string|max:120']);
        $tz = config('iman.timezone');
        $start = Carbon::createFromFormat('Y-m-d', $d['start_date'], $tz)->startOfDay();
        $end = Carbon::createFromFormat('Y-m-d', $d['end_date'], $tz)->startOfDay();
        BookingFlow::check($start->diffInDays($end) <= 60, 'Rentang generate massal maksimal 60 hari sekaligus.');

        $hours = collect(explode(',', $d['times']))->map(fn ($t) => trim($t))
            ->filter(fn ($t) => (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t))->unique()->values();
        BookingFlow::check($hours->isNotEmpty(), 'Masukkan jam valid dengan format HH:MM (contoh: 08:00, 13:00).');

        $added = 0;
        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            foreach ($hours as $hhmm) {
                [$h, $m] = explode(':', $hhmm);
                if (Slot::firstOrCreate(['starts_at' => $cursor->copy()->setTime((int) $h, (int) $m)->toDateTimeString()])->wasRecentlyCreated) {
                    $added++;
                }
            }
        }

        return to_route('iman.manage', 'jadwal')->with('ok', $added.' slot jadwal baru berhasil ditambahkan.');
    }

    private function model(string $type)
    {
        return match ($type) {
            'layanan' => Service::class, 'foto' => Photo::class, 'jadwal' => Slot::class, default => abort(404)
        };
    }

    public function kelola(Request $r, string $type)
    {
        $model = $this->model($type);
        $editing = $r->filled('edit') ? $model::findOrFail($r->integer('edit')) : new $model;
        $items = $model::orderBy($type === 'jadwal' ? 'starts_at' : 'id')->paginate(15)->withQueryString();

        return view('iman.kelola', compact('type', 'items', 'editing'));
    }

    public function simpan(Request $r, string $type, ?int $id = null)
    {
        $model = $this->model($type);
        $item = $id ? $model::findOrFail($id) : new $model;
        if ($type === 'jadwal') {
            $d = $r->validate(['starts_at' => 'required|date_format:Y-m-d\TH:i']);
            $time = str_replace('T', ' ', $d['starts_at']).':00';
            DB::transaction(function () use ($item, $time, $id) {
                if ($id) {
                    $item = Slot::lockForUpdate()->findOrFail($id);
                }
                BookingFlow::check(! $id || (! Booking::where('slot_id', $id)->exists() && ! DB::table('iman_changes')->where('slot_id', $id)->exists()), 'Slot dengan riwayat booking atau pengajuan tidak dapat diubah.');
                BookingFlow::check(! Slot::where('starts_at', $time)->when($id, fn ($q) => $q->where('id', '!=', $id))->exists(), 'Jam tersebut sudah tersedia.');
                $item->fill(['starts_at' => $time])->save();
            });
        } elseif ($type === 'layanan') {
            $d = $r->validate([
                'name' => 'required|string|max:150', 'category' => ['required', Rule::in(config('iman.categories'))],
                'price' => 'required|integer|min:1000|max:100000000', 'duration' => 'required|string|max:60',
                'edited_photos' => 'required|string|max:80', 'turnaround' => 'required|string|max:60', 'description' => 'required|string|max:1000',
            ]);
            $item->fill($d)->save();
        } else {
            $d = $r->validate([
                'title' => 'required|string|max:150', 'category' => ['required', Rule::in(config('iman.categories'))],
                'image' => [$id ? 'nullable' : 'required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ]);
            $old = $item->path;
            $new = $r->file('image')?->store('iman-uploads', 'public');
            try {
                $item->fill(['title' => $d['title'], 'category' => $d['category'], 'path' => $new ?: $old])->save();
            } catch (\Throwable $e) {
                if ($new) {
                    Storage::disk('public')->delete($new);
                }
                throw $e;
            }
            if ($new && $old && str_starts_with($old, 'iman-uploads/')) {
                Storage::disk('public')->delete($old);
            }
        }

        return to_route('iman.manage', $type)->with('ok', 'Data tersimpan.');
    }

    public function hapus(string $type, int $id)
    {
        $model = $this->model($type);
        DB::transaction(function () use ($model, $type, $id) {
            $item = $model::lockForUpdate()->findOrFail($id);
            if ($type === 'jadwal') {
                BookingFlow::check(! Booking::where('slot_id', $id)->exists() && ! DB::table('iman_changes')->where('slot_id', $id)->exists(), 'Slot masih dirujuk oleh booking atau pengajuan.');
            }
            $item->delete();
            if ($type === 'foto' && str_starts_with($item->path, 'iman-uploads/')) {
                DB::afterCommit(fn () => Storage::disk('public')->delete($item->path));
            }
        });

        return to_route('iman.manage', $type)->with('ok', 'Data dihapus.');
    }
}
