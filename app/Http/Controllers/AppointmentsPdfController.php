<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Professional;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class AppointmentsPdfController extends Controller
{
    public function __invoke(Request $request)
    {
        $tenant = TenantContext::current();

        abort_unless($tenant->hasModule('scheduling'), 404);

        $professionalId = $request->integer('professionalId') ?: null;

        $groupedAppointments = Appointment::query()
            ->with(['customer', 'professional', 'service'])
            ->where('status', 'confirmed')
            ->when($professionalId, fn ($query) => $query->where('professional_id', $professionalId))
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn (Appointment $appointment) => $appointment->starts_at->toDateString());

        // dompdf loads images by local file path, not by the public URL --
        // same technique as QuotePdfController.
        $logoPath = $tenant->logo_path ? storage_path('app/public/'.$tenant->logo_path) : null;

        $professionalName = $professionalId ? Professional::query()->find($professionalId)?->name : null;

        $pdf = Pdf::loadView('pdf.appointments', [
            'tenant' => $tenant,
            'logoPath' => $logoPath,
            'groupedAppointments' => $groupedAppointments,
            'professionalName' => $professionalName,
        ])->setPaper('a4');

        return $pdf->stream('agendamentos.pdf');
    }
}
