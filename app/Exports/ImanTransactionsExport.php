<?php

namespace App\Exports;

use App\Models\Iman\Payment;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ImanTransactionsExport implements FromView, ShouldAutoSize, WithStyles
{
    public function styles(Worksheet $sheet): ?array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function view(): View
    {
        return view('iman.excel', [
            'payments' => Payment::with(['booking.user', 'booking.slot'])->orderBy('id')->get(),
        ]);
    }
}
