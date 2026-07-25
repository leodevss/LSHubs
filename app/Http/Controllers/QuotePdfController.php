<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;

class QuotePdfController extends Controller
{
    public function __invoke(Quote $quote)
    {
        $tenant = TenantContext::current();

        abort_unless($tenant->hasModule('service_orders'), 404);

        // dompdf loads images by local file path, not by the public URL --
        // storage_path resolves straight to disk instead of going back out
        // over HTTP for an asset that's already sitting right here.
        $logoPath = $tenant->logo_path ? storage_path('app/public/'.$tenant->logo_path) : null;

        $pdf = Pdf::loadView('pdf.quote', [
            'quote' => $quote->load('items'),
            'tenant' => $tenant,
            'logoPath' => $logoPath,
        ])->setPaper('a4');

        return $pdf->stream("orcamento-{$quote->id}.pdf");
    }
}
