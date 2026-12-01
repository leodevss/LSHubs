<div @if ($state === 'connecting') wire:poll.3s="refreshStatus" @endif>
    @include('livewire.admin.settings._tabs')

    @include('livewire.admin.settings._header', [
        'icon' => 'whatsapp',
        'title' => 'WhatsApp',
        'subtitle' => 'Conecte seu número e o Léo manda confirmações, lembretes e cobranças sozinho, no tom de uma conversa.',
        'status' => match ($state) { 'open' => ['Conectado', 'ok'], 'connecting' => ['Aguardando leitura do QR', 'info'], default => ['Desconectado', 'warn'] },
    ])

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
    <div class="min-w-0">
    {{-- Conexão --}}
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200">
        @if ($state === 'open')
            <div class="flex flex-wrap items-center gap-4 p-5" style="background: linear-gradient(120deg, #ecfdf5, #ffffff 70%);">
                <span class="relative flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#25D366] text-white shadow-sm">
                    @include('livewire.admin.settings._icon', ['name' => 'whatsapp', 'class' => 'h-6 w-6'])
                    <span class="absolute -right-0.5 -top-0.5 h-3.5 w-3.5 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                </span>
                <div class="min-w-0 flex-1">
                    <div class="text-[15px] font-semibold text-emerald-800">WhatsApp conectado</div>
                    <div class="text-xs text-slate-500">As mensagens automáticas já saem por este número.</div>
                </div>
                <button type="button" wire:click="disconnect" wire:confirm="Desconectar esse WhatsApp? Os lembretes automáticos param de sair até reconectar."
                        class="rounded-xl bg-white px-3.5 py-2 text-xs font-semibold text-red-600 ring-1 ring-red-200 transition hover:bg-red-50">
                    Desconectar
                </button>
            </div>
        @elseif ($state === 'connecting' && $qrCode)
            <div class="grid items-center gap-6 p-5 sm:grid-cols-[auto_minmax(0,1fr)] sm:p-6">
                <img src="{{ $qrCode }}" alt="QR code do WhatsApp" class="mx-auto h-56 w-56 rounded-2xl bg-white p-2 ring-1 ring-slate-200">
                <div>
                    <p class="text-[15px] font-semibold">Escaneie com o celular da loja</p>
                    <ol class="mt-3 space-y-2.5 text-sm text-slate-600">
                        @foreach (['Abra o WhatsApp do número da loja.', 'Toque em <b>Aparelhos conectados</b>.', 'Toque em <b>Conectar um aparelho</b> e aponte pro código.'] as $i => $qrStep)
                            <li class="flex gap-2.5"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200">{{ $i + 1 }}</span><span>{!! $qrStep !!}</span></li>
                        @endforeach
                    </ol>
                    <p class="mt-4 flex items-center gap-2 text-xs text-slate-400"><span class="h-2 w-2 animate-pulse rounded-full bg-sky-500"></span>Atualiza sozinho a cada poucos segundos até você escanear.</p>
                </div>
            </div>
        @else
            <div class="flex flex-col items-center gap-4 p-6 text-center sm:flex-row sm:text-left">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    @include('livewire.admin.settings._icon', ['name' => 'whatsapp', 'class' => 'h-6 w-6'])
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-[15px] font-semibold">Nenhum WhatsApp conectado ainda.</p>
                    <p class="text-xs text-slate-500">Leva menos de um minuto: é só ler um QR code com o celular da loja.</p>
                </div>
                <button type="button" wire:click="connect" wire:loading.attr="disabled" wire:target="connect" class="shrink-0 rounded-xl bg-[#25D366] px-5 py-2.5 text-sm font-semibold text-white transition hover:brightness-105 disabled:opacity-60">
                    <span wire:loading.remove wire:target="connect">Conectar WhatsApp</span>
                    <span wire:loading wire:target="connect">Gerando QR...</span>
                </button>
            </div>
        @endif
    </div>

    {{-- O Léo trabalhando por você --}}
    <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-5 mt-4" x-data="{ shown: false, preview: false }" x-on:automations-saved.window="shown = true; setTimeout(() => shown = false, 2000)">
        <div class="flex items-center gap-2.5">
            <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-8 w-8 rounded-full">
            <div>
                <h2 class="text-sm font-semibold">O Léo trabalhando por você</h2>
                <p class="text-xs text-slate-500">Mensagens automáticas que não gastam nada de IA.</p>
            </div>
        </div>
        <form wire:submit="saveAutomations" class="mt-4 space-y-4">
            <div class="rounded-xl bg-slate-50 ring-1 ring-slate-200 p-4">
                <label class="flex cursor-pointer items-start justify-between gap-3">
                    <span>
                        <span class="block text-sm font-semibold text-slate-800">Resumo do dia, às 7h</span>
                        <span class="block text-xs text-slate-500">Agenda do dia, o que vence hoje, o que está atrasado, pedidos e OS abertas, no seu WhatsApp.</span>
                    </span>
                    <input type="checkbox" wire:model.live="dailySummaryEnabled" class="peer sr-only">
                    @include('livewire.admin.settings._switch')
                </label>
                @if ($dailySummaryEnabled)
                    <div class="mt-3">
                        <label class="text-xs font-medium text-slate-500 block mb-1">Seu WhatsApp pessoal (quem recebe o resumo)</label>
                        <input type="text" inputmode="numeric" x-mask="(99) 99999-9999" wire:model="dailySummaryPhone" placeholder="(00) 00000-0000"
                               class="w-full rounded-xl bg-white ring-1 ring-slate-200 px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500/40 focus:outline-none">
                        @error('dailySummaryPhone') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        <p class="mt-1 text-[11px] text-slate-400">Use um número diferente do WhatsApp da loja: mensagem pra si mesmo não toca notificação. Também avisamos aqui quando um cliente desmarca pelo lembrete.</p>
                        <button type="button" @click="preview = ! preview" class="mt-2 text-xs font-semibold text-emerald-700 hover:underline" x-text="preview ? 'Esconder prévia' : 'Ver como fica o resumo de hoje'"></button>
                        <div x-show="preview" x-cloak class="mt-2 rounded-xl p-3" style="background-color: #efeae2;"><div class="max-w-[92%] whitespace-pre-wrap rounded-xl rounded-tl-sm bg-white px-3 py-2 text-[12.5px] leading-relaxed text-slate-800 shadow-sm">{!! \App\Support\WhatsAppVoice::toHtml($this->summaryPreview()) !!}</div></div>
                    </div>
                @endif
            </div>

            @if ($hasScheduling)
                <label class="flex cursor-pointer items-start justify-between gap-3 rounded-xl bg-slate-50 ring-1 ring-slate-200 p-4">
                    <span>
                        <span class="block text-sm font-semibold text-slate-800">Lembrete do horário na véspera</span>
                        <span class="block text-xs text-slate-500">Às 10h do dia anterior, o cliente recebe um lembrete com link pra confirmar presença ou remarcar. Na agenda aparece quem confirmou.</span>
                    </span>
                    <input type="checkbox" wire:model="appointmentRemindersEnabled" class="peer sr-only">
                    @include('livewire.admin.settings._switch')
                </label>
            @endif

            @if ($hasInvoicing)
                <label class="flex cursor-pointer items-start justify-between gap-3 rounded-xl bg-slate-50 ring-1 ring-slate-200 p-4">
                    <span>
                        <span class="block text-sm font-semibold text-slate-800">Comprovante de pagamento</span>
                        <span class="block text-xs text-slate-500">Quando o cliente paga (pelo Asaas ou você marca como pago), ele recebe na hora a confirmação no WhatsApp, com o comprovante oficial do Asaas.</span>
                    </span>
                    <input type="checkbox" wire:model="paymentReceiptEnabled" class="peer sr-only">
                    @include('livewire.admin.settings._switch')
                </label>
            @endif

            <div class="flex items-center gap-3">
                <button type="submit" class="rounded-xl bg-[#1f9e6b] text-white font-medium px-4 py-2 text-sm hover:bg-[#188a5e] transition">Salvar</button>
                <span x-show="shown" x-cloak x-transition class="text-sm text-emerald-700 font-medium">Salvo!</span>
            </div>
        </form>
    </div>

    @if ($hasScheduling || $hasInvoicing)
        <div class="mt-8 mb-1 px-1">
            <h2 class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-neutral-400">Mensagens que o cliente recebe</h2>
            <p class="mt-1 text-xs text-slate-500">Toque numa mensagem pra editar o texto. A prévia mostra exatamente o que chega no WhatsApp do cliente.</p>
        </div>
    @endif

    @if ($hasScheduling)
        <div class="rounded-2xl bg-white ring-1 ring-slate-200 mt-3" x-data="{ shown: false, open: false }" x-on:message-saved.window="shown = true; setTimeout(() => shown = false, 2000)">
            <button type="button" @click="open = ! open" class="flex w-full items-center gap-3 p-5 text-left">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-lg ring-1 ring-slate-200">📅</span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold">Mensagem de confirmação de agendamento</span>
                    <span class="mt-0.5 block text-xs text-slate-500">É isso que o cliente recebe no WhatsApp assim que marca (ou quando você marca pra ele, com a opção de notificar).</span>
                </span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5 shrink-0 text-slate-400 transition" :class="open && 'rotate-180'"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
            </button>
            <div x-show="open" x-collapse x-cloak class="border-t border-slate-100 px-5 pb-5 pt-4">
                <form wire:submit="saveAppointmentMessage" class="space-y-3">
                    <div>
                        <textarea wire:model.live="appointmentConfirmationMessage" rows="7"
                                  class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition resize-none"></textarea>
                        @error('appointmentConfirmationMessage') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        <p class="text-xs text-slate-400 mt-1.5">
                            Você pode usar: @foreach (\App\Models\Tenant::appointmentConfirmationPlaceholders() as $token) <code class="bg-slate-100 rounded px-1">{{ $token }}</code>@if (! $loop->last), @endif @endforeach
                        </p>
                    </div>

                    <div class="rounded-xl p-3.5" style="background-color: #efeae2;">
                            <span class="mb-2 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Como o cliente recebe</span>
                            <div class="max-w-[92%] whitespace-pre-wrap rounded-xl rounded-tl-sm bg-white px-3 py-2 text-[13px] leading-relaxed text-slate-800 shadow-sm">{!! \App\Support\WhatsAppVoice::toHtml($this->previewMessage()) !!}</div>
                        </div>

                    <div class="flex items-center gap-3">
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveAppointmentMessage"
                                class="rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-[#188a5e] transition">
                            Salvar
                        </button>
                        <button type="button" wire:click="resetAppointmentMessage" wire:confirm="Restaurar a mensagem padrão?"
                                class="text-xs text-slate-500 hover:text-slate-700 transition underline">
                            Restaurar padrão
                        </button>
                        <span x-show="shown" x-cloak class="text-sm text-emerald-700">Salvo!</span>
                    </div>
                </form>
            </div>
        </div>

        <div class="rounded-2xl bg-white ring-1 ring-slate-200 mt-3" x-data="{ shown: false, open: false }" x-on:message-saved.window="shown = true; setTimeout(() => shown = false, 2000)">
            <button type="button" @click="open = ! open" class="flex w-full items-center gap-3 p-5 text-left">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-lg ring-1 ring-slate-200">🔁</span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold">Mensagem de remarcação de agendamento</span>
                    <span class="mt-0.5 block text-xs text-slate-500">É isso que o cliente recebe no WhatsApp quando você remarca o horário dele (tela de Agendamentos → Remarcar).</span>
                </span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5 shrink-0 text-slate-400 transition" :class="open && 'rotate-180'"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
            </button>
            <div x-show="open" x-collapse x-cloak class="border-t border-slate-100 px-5 pb-5 pt-4">
                <form wire:submit="saveRescheduleMessage" class="space-y-3">
                    <div>
                        <textarea wire:model.live="appointmentRescheduleMessage" rows="7"
                                  class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition resize-none"></textarea>
                        @error('appointmentRescheduleMessage') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        <p class="text-xs text-slate-400 mt-1.5">
                            Você pode usar: @foreach (\App\Models\Tenant::appointmentReschedulePlaceholders() as $token) <code class="bg-slate-100 rounded px-1">{{ $token }}</code>@if (! $loop->last), @endif @endforeach
                        </p>
                    </div>

                    <div class="rounded-xl p-3.5" style="background-color: #efeae2;">
                            <span class="mb-2 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Como o cliente recebe</span>
                            <div class="max-w-[92%] whitespace-pre-wrap rounded-xl rounded-tl-sm bg-white px-3 py-2 text-[13px] leading-relaxed text-slate-800 shadow-sm">{!! \App\Support\WhatsAppVoice::toHtml($this->previewRescheduleMessage()) !!}</div>
                        </div>

                    <div class="flex items-center gap-3">
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveRescheduleMessage"
                                class="rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-[#188a5e] transition">
                            Salvar
                        </button>
                        <button type="button" wire:click="resetRescheduleMessage" wire:confirm="Restaurar a mensagem padrão?"
                                class="text-xs text-slate-500 hover:text-slate-700 transition underline">
                            Restaurar padrão
                        </button>
                        <span x-show="shown" x-cloak class="text-sm text-emerald-700">Salvo!</span>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($hasInvoicing)
        <div class="rounded-2xl bg-white ring-1 ring-slate-200 mt-3" x-data="{ shown: false, open: false }" x-on:message-saved.window="shown = true; setTimeout(() => shown = false, 2000)">
            <button type="button" @click="open = ! open" class="flex w-full items-center gap-3 p-5 text-left">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-lg ring-1 ring-slate-200">⏰</span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold">Mensagem de lembrete de cobrança</span>
                    <span class="mt-0.5 block text-xs text-slate-500">É isso que o cliente recebe no WhatsApp 5 dias antes e no dia do vencimento de uma cobrança pendente.</span>
                </span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5 shrink-0 text-slate-400 transition" :class="open && 'rotate-180'"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
            </button>
            <div x-show="open" x-collapse x-cloak class="border-t border-slate-100 px-5 pb-5 pt-4">
                <form wire:submit="saveInvoiceReminderMessage" class="space-y-3">
                    <div>
                        <textarea wire:model.live="invoiceReminderMessage" rows="7"
                                  class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition resize-none"></textarea>
                        @error('invoiceReminderMessage') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        <p class="text-xs text-slate-400 mt-1.5">
                            Você pode usar: @foreach (\App\Models\Tenant::invoiceReminderPlaceholders() as $token) <code class="bg-slate-100 rounded px-1">{{ $token }}</code>@if (! $loop->last), @endif @endforeach
                        </p>
                    </div>

                    <div class="rounded-xl p-3.5" style="background-color: #efeae2;">
                            <span class="mb-2 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Como o cliente recebe</span>
                            <div class="max-w-[92%] whitespace-pre-wrap rounded-xl rounded-tl-sm bg-white px-3 py-2 text-[13px] leading-relaxed text-slate-800 shadow-sm">{!! \App\Support\WhatsAppVoice::toHtml($this->previewInvoiceReminderMessage()) !!}</div>
                        </div>

                    <div class="flex items-center gap-3">
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveInvoiceReminderMessage"
                                class="rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-[#188a5e] transition">
                            Salvar
                        </button>
                        <button type="button" wire:click="resetInvoiceReminderMessage" wire:confirm="Restaurar a mensagem padrão?"
                                class="text-xs text-slate-500 hover:text-slate-700 transition underline">
                            Restaurar padrão
                        </button>
                        <span x-show="shown" x-cloak class="text-sm text-emerald-700">Salvo!</span>
                    </div>
                </form>
            </div>
        </div>

        <div class="rounded-2xl bg-white ring-1 ring-slate-200 mt-3" x-data="{ shown: false, open: false }" x-on:message-saved.window="shown = true; setTimeout(() => shown = false, 2000)">
            <button type="button" @click="open = ! open" class="flex w-full items-center gap-3 p-5 text-left">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-lg ring-1 ring-slate-200">🧾</span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold">Mensagem de cobrança gerada</span>
                    <span class="mt-0.5 block text-xs text-slate-500">É isso que o cliente recebe no WhatsApp assim que você gera uma cobrança na ficha dele -- uma vez por lote (não uma por parcela), avisando que a cobrança existe e como pagar.</span>
                </span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5 shrink-0 text-slate-400 transition" :class="open && 'rotate-180'"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
            </button>
            <div x-show="open" x-collapse x-cloak class="border-t border-slate-100 px-5 pb-5 pt-4">
                <form wire:submit="saveInvoiceGeneratedMessage" class="space-y-3">
                    <div>
                        <textarea wire:model.live="invoiceGeneratedMessage" rows="7"
                                  class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition resize-none"></textarea>
                        @error('invoiceGeneratedMessage') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        <p class="text-xs text-slate-400 mt-1.5">
                            Você pode usar: @foreach (\App\Models\Tenant::invoiceGeneratedPlaceholders() as $token) <code class="bg-slate-100 rounded px-1">{{ $token }}</code>@if (! $loop->last), @endif @endforeach
                        </p>
                    </div>

                    <div class="rounded-xl p-3.5" style="background-color: #efeae2;">
                            <span class="mb-2 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Como o cliente recebe</span>
                            <div class="max-w-[92%] whitespace-pre-wrap rounded-xl rounded-tl-sm bg-white px-3 py-2 text-[13px] leading-relaxed text-slate-800 shadow-sm">{!! \App\Support\WhatsAppVoice::toHtml($this->previewInvoiceGeneratedMessage()) !!}</div>
                        </div>

                    <div class="flex items-center gap-3">
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveInvoiceGeneratedMessage"
                                class="rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-[#188a5e] transition">
                            Salvar
                        </button>
                        <button type="button" wire:click="resetInvoiceGeneratedMessage" wire:confirm="Restaurar a mensagem padrão?"
                                class="text-xs text-slate-500 hover:text-slate-700 transition underline">
                            Restaurar padrão
                        </button>
                        <span x-show="shown" x-cloak class="text-sm text-emerald-700">Salvo!</span>
                    </div>
                </form>
            </div>
        </div>

        <div class="rounded-2xl bg-white ring-1 ring-slate-200 mt-3" x-data="{ shown: false, open: false }" x-on:message-saved.window="shown = true; setTimeout(() => shown = false, 2000)">
            <button type="button" @click="open = ! open" class="flex w-full items-center gap-3 p-5 text-left">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-lg ring-1 ring-slate-200">✅</span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold">Comprovante de pagamento</span>
                    <span class="mt-0.5 block text-xs text-slate-500">É isso que o cliente recebe no WhatsApp assim que a cobrança é paga. {comprovante} vira o link do comprovante do Asaas (some quando você marca como pago na mão).</span>
                </span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5 shrink-0 text-slate-400 transition" :class="open && 'rotate-180'"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
            </button>
            <div x-show="open" x-collapse x-cloak class="border-t border-slate-100 px-5 pb-5 pt-4">
                <form wire:submit="savePaymentReceiptMessage" class="space-y-3">
                    <div>
                        <textarea wire:model.live="paymentReceiptMessage" rows="7"
                                  class="w-full rounded-xl bg-slate-50 ring-1 ring-slate-200 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-sm transition resize-none"></textarea>
                        @error('paymentReceiptMessage') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        <p class="text-xs text-slate-400 mt-1.5">
                            Você pode usar: @foreach (\App\Models\Tenant::paymentReceiptPlaceholders() as $token) <code class="bg-slate-100 rounded px-1">{{ $token }}</code>@if (! $loop->last), @endif @endforeach
                        </p>
                    </div>

                    <div class="rounded-xl p-3.5" style="background-color: #efeae2;">
                        <span class="mb-2 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Como o cliente recebe</span>
                        <div class="max-w-[92%] whitespace-pre-wrap rounded-xl rounded-tl-sm bg-white px-3 py-2 text-[13px] leading-relaxed text-slate-800 shadow-sm">{!! \App\Support\WhatsAppVoice::toHtml($this->previewPaymentReceiptMessage()) !!}</div>
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="submit" wire:loading.attr="disabled" wire:target="savePaymentReceiptMessage"
                                class="rounded-xl bg-[#1f9e6b] text-white font-medium px-5 py-2.5 text-sm disabled:opacity-50 hover:bg-[#188a5e] transition">
                            Salvar
                        </button>
                        <button type="button" wire:click="resetPaymentReceiptMessage" wire:confirm="Restaurar a mensagem padrão?"
                                class="text-xs text-slate-500 hover:text-slate-700 transition underline">
                            Restaurar padrão
                        </button>
                        <span x-show="shown" x-cloak class="text-sm text-emerald-700">Salvo!</span>
                    </div>
                </form>
            </div>
        </div>
    @endif
    </div>

    <aside class="space-y-4">
        @include('livewire.admin.settings._tip', ['title' => 'O que sai automático', 'items' => array_values(array_filter([
            $hasScheduling ? 'Confirmação na hora que o cliente marca um horário.' : null,
            $hasScheduling ? 'Lembrete na véspera, com link pra confirmar ou remarcar.' : null,
            $hasInvoicing ? 'Aviso quando você gera uma cobrança.' : null,
            $hasInvoicing ? 'Lembrete 5 dias antes, no dia do vencimento e 3 dias depois, se ainda estiver em aberto.' : null,
            $hasInvoicing ? 'Comprovante assim que o cliente paga.' : null,
            'Pra você: resumo do dia às 7h, se ligar.',
        ]))])
        @include('livewire.admin.settings._tip', ['title' => 'Boas práticas', 'items' => [
            'Use um número só da loja, com o WhatsApp Business.',
            'Deixe o celular com internet: se ele ficar muito tempo desligado, a conexão cai.',
            'As mensagens saem com intervalo entre uma e outra, pra parecer conversa e não cair em bloqueio.',
        ]])
    </aside>
    </div>
</div>
