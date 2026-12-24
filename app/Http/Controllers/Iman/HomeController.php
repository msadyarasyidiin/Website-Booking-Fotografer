<?php

namespace App\Http\Controllers\Iman;

use App\Models\Iman\Photo;
use App\Models\Iman\Service;
use App\Models\Iman\Studio;
use App\Services\Iman\BookingFlow;
use Illuminate\Http\Request;

class HomeController
{
    public function homepage()
    {
        $covers = ['Automotive' => 'iman/photos/01.webp', 'Outdoor' => 'iman/photos/09.webp', 'Adventure' => 'iman/photos/11.webp'];
        $photos = collect($covers)->map(fn ($path, $cat) => Photo::where('category', $cat)
            ->orderByRaw('case when path = ? then 0 else 1 end', [$path])->oldest('id')->first())->filter();

        return view('iman.homepage', compact('photos'));
    }

    public function layanan(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $items = Service::where(fn ($s) => $s->where('name', 'like', "%$q%")->orWhere('category', 'like', "%$q%"))->orderBy('id')->get();

        return view('iman.layanan', compact('items', 'q'));
    }

    public function portofolio(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $category = $r->query('category');
        $photos = Photo::when($category, fn ($s) => $s->where('category', $category))
            ->where('title', 'like', "%$q%")->orderBy('id')->paginate(12)->withQueryString();

        return view('iman.portofolio', compact('q', 'photos', 'category'));
    }

    public function jadwal(BookingFlow $flow)
    {
        $flow->sweep();
        $slots = $flow::openSlots(Studio::current()->demo)->get()->groupBy(fn ($slot) => $slot->time()->format('d/m/Y'));

        return view('iman.jadwal', compact('slots'));
    }

    public function ketentuan()
    {
        return view('iman.ketentuan', ['studio' => Studio::current()]);
    }
}
