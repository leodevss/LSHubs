<?php

namespace App\Mail;

use App\Models\SupportReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** E-mail pra equipe do LSHubs quando um lojista relata um problema. Vai pela fila (não trava o Léo). */
class SupportReportReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public SupportReport $report) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Problema relatado: '.($this->report->tenant?->name ?? ($this->report->source === 'landing' ? 'visitante do site' : 'loja')).' (#'.$this->report->id.')');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.support-report', with: [
            'report' => $this->report,
            'url' => 'https://'.config('ardesk.dev_subdomain').'.'.config('ardesk.base_domain').'/problemas/'.$this->report->id,
        ]);
    }
}
