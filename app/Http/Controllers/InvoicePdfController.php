<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InvoicePdfController extends Controller
{
    public function __invoke(Request $request, Invoice $invoice): Response
    {
        abort_unless($invoice->user_id === $request->user()->id, 403);

        $invoice->loadMissing(['client', 'items']);

        $html = view("invoices.templates.{$invoice->template}", compact('invoice'))->render();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHtml($html);

        return $pdf->download("invoice-{$invoice->invoice_number}.pdf");
    }
}
