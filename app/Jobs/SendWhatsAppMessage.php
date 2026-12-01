<?php

namespace App\Jobs;

use App\Models\Tenant;
use App\Support\WhatsAppNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Moves the actual Evolution API HTTP calls off the request cycle -- a slow
 * or unreachable WhatsApp bridge shouldn't make a customer wait on their
 * checkout/booking, or a lojista wait on saving an order status.
 */
class SendWhatsAppMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        private readonly Tenant $tenant,
        private readonly string $toPhone,
        private readonly string $message,
    ) {}

    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function handle(WhatsAppNotifier $notifier): void
    {
        $notifier->send($this->tenant, $this->toPhone, $this->message);
    }
}
