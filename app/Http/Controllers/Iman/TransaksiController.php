<?php

namespace App\Http\Controllers\Iman;

use App\Models\Iman\Booking;
use App\Models\Iman\Studio;
use App\Services\Iman\BookingFlow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TransaksiController
{
    public function __construct(private BookingFlow $flow) {}

    public function detail(Request $r, Booking $booking)
    {
        $this->flow->sweep();
        $prev = (string) parse_url(url()->previous(), PHP_URL_PATH);
        if ($prev === '/layanan') {
            $r->session()->put('iman_pay_return_'.$booking->id, route('iman.services'));
        } elseif ($prev === '/pesanan') {
            $r->session()->put('iman_pay_return_'.$booking->id, route('iman.orders'));
        }
        $b = $booking->refresh()->load('user', 'service', 'slot', 'payments', 'changes.slot', 'logs.actor');
        $studio = Studio::current();
        $slots = BookingFlow::openSlots($studio->demo, false)->get();

        return view('iman.detail', compact('b', 'studio', 'slots'));
    }

    public function invoice(Booking $booking)
    {
        $this->flow->sweep();
        $b = $booking->refresh()->load('user', 'service', 'slot', 'payments');
        $studio = Studio::current();

        return Pdf::loadView('iman.invoice', compact('b', 'studio'))->download('invoice-'.$b->code().'.pdf');
    }

    public function unggahBrief(Request $r, Booking $booking)
    {
        $r->validate(['brief' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:5120']);
        $file = $r->file('brief');
        $newPath = $file->store('iman-briefs', 'local');
        $oldPath = $booking->brief_path;

        try {
            $this->flow->mutate($booking, function ($b) use ($newPath, $file) {
                BookingFlow::check(in_array($b->state, [BookingFlow::WAIT, BookingFlow::REVIEW, BookingFlow::CONFIRMED], true),
                    'File brief hanya bisa diunggah sebelum sesi dimulai.');
                $b->update(['brief_path' => $newPath, 'brief_name' => $file->getClientOriginalName()]);
                $this->flow->recordLog($b, 'Referensi brief diunggah', $file->getClientOriginalName());
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($newPath);
            throw $e;
        }

        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return to_route('iman.detail', $booking)->with('ok', 'File referensi / brief tersimpan.');
    }

    public function unduhBrief(Booking $booking)
    {
        abort_unless($booking->brief_path && Storage::disk('local')->exists($booking->brief_path), 404);

        return Storage::disk('local')->download($booking->brief_path, $booking->brief_name ?: 'brief-'.$booking->code());
    }

    public function batal(Request $r, Booking $booking)
    {
        $d = $r->validate(['reason' => 'nullable|string|max:500']);
        $this->flow->mutate($booking, fn ($b) => $this->flow->cancelUnpaid($b, $d['reason'] ?? null));

        return to_route('iman.detail', $booking)->with('ok', 'Pesanan dibatalkan dan jadwal telah dilepas.');
    }

    public function bayar(Request $r, Booking $booking)
    {
        $d = $r->validate([
            'kind' => 'required|in:DP,Pelunasan',
            'method' => 'nullable|string|max:60',
        ]);
        if (! empty($d['method'])) {
            $r->session()->put('iman_pay_method_'.$booking->id, $d['method']);
        }
        $this->flow->mutate($booking, fn ($b) => $this->flow->startPayment($b, $d['kind']));

        return to_route('iman.detail', $booking)->with('ok', 'Tagihan pembayaran dibuat. Silakan selesaikan pembayaran.');
    }

    public function hasilSimulasi(Request $r, Booking $booking, int $payment)
    {
        $d = $r->validate(['result' => 'required|in:Pending,Berhasil,Gagal']);
        $isAdmin = (bool) $r->user()->iman_admin;
        $this->flow->mutate($booking, fn ($b, $demo) => $this->flow->result($b, $payment, $d['result'], $isAdmin, $demo));

        if ($d['result'] === 'Gagal' && ! $isAdmin) {
            $back = $r->session()->get('iman_pay_return_'.$booking->id, route('iman.orders'));

            return redirect()->to($back)->with('toast_error', 'Pembayaran gagal. Silakan coba kembali dari menu Pesanan.');
        }

        return to_route('iman.detail', $booking)->with('ok', 'Status pembayaran telah diperbarui.');
    }

    public function pengajuan(Request $r, Booking $booking)
    {
        $d = $r->validate([
            'kind' => 'required|in:Ubah jadwal,Pembatalan',
            'cause' => 'required|in:Biasa,Cuaca buruk,Lokasi ditutup',
            'reason' => 'required|string|max:1000',
            'slot_id' => 'required_if:kind,Ubah jadwal|nullable|integer',
        ]);
        $this->flow->mutate($booking, fn ($b, $demo) => $this->flow->requestChange($b, $d, $demo));

        return to_route('iman.detail', $booking)->with('ok', 'Pengajuan dikirim ke fotografer.');
    }

    public function aksiBooking(Request $r, Booking $booking)
    {
        $d = $r->validate(['action' => 'required|in:approve,reject,start,finish,cancel', 'reason' => 'required_if:action,reject,cancel|nullable|string|max:1000']);
        $this->flow->mutate($booking, fn ($b, $demo) => $this->flow->handling($b, $d['action'], $d['reason'] ?? null, $demo));

        return to_route('iman.detail', $booking)->with('ok', 'Status booking diperbarui.');
    }

    public function putuskanPengajuan(Request $r, Booking $booking, int $change)
    {
        $d = $r->validate(['choice' => 'required|in:accept,deny', 'reply' => 'required_if:choice,deny|nullable|string|max:1000']);
        $this->flow->mutate($booking, fn ($b, $demo) => $this->flow->decideChange($b, $change, $d['choice'] === 'accept', $d['reply'] ?? null, $demo));

        return to_route('iman.detail', $booking)->with('ok', 'Keputusan pengajuan tersimpan.');
    }

    public function ulangRefund(Booking $booking)
    {
        $this->flow->mutate($booking, fn ($b) => $this->flow->retryRefund($b));

        return to_route('iman.detail', $booking)->with('ok', 'Permintaan pengembalian dana baru telah dibuat.');
    }

    public function simpanDokumentasi(Request $r, Booking $booking)
    {
        $d = $r->validate(['document' => ['nullable', 'url:https', 'max:255', 'regex:~^https://drive\.google\.com/(?:drive/(?:u/\d+/)?folders/|file/d/|open\?id=)[a-zA-Z0-9_-]+~']]);
        $this->flow->mutate($booking, function ($b) use ($d) {
            BookingFlow::check(in_array($b->state, [BookingFlow::PAID, BookingFlow::DONE], true), 'Dokumentasi hanya tersedia setelah lunas.');
            $url = $d['document'] ?? null;
            $b->update(['document' => $url, 'state' => $url ? BookingFlow::DONE : BookingFlow::PAID]);
            $this->flow->recordLog($b, $url ? 'Tautan Google Drive dikirim' : 'Tautan Google Drive dihapus', $url);
        });

        return to_route('iman.detail', $booking)->with('ok', 'Dokumentasi diperbarui.');
    }
}
