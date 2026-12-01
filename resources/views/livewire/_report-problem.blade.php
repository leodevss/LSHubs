{{--
    Janela "Relatar problema", compartilhada pelos chats do Léo (Hub e lshubs.com).
    Abre com: $dispatch('open-report', { flag: <índice da resposta> | null }).
    O componente precisa ter reportProblem($descricao, $flag, $incluirConversa, $contato).
    Variáveis: $accent (cor do botão), $accentText (cor do texto do botão), $askContact (bool).
--}}
<template x-teleport="body">
    <div x-data="{ open: false, flag: null, text: '', chat: true, contact: '', sending: false, done: false, error: '',
                   async send() { this.sending = true; this.error = ''; this.error = (await $wire.reportProblem(this.text, this.flag, this.chat, this.contact)) || ''; this.sending = false; } }"
         x-on:open-report.window="open = true; flag = $event.detail?.flag ?? null; text = ''; chat = true; done = false; error = ''"
         x-on:report-sent.window="done = true; setTimeout(() => open = false, 1800)"
         x-show="open" x-cloak x-transition.opacity
         @keydown.escape.window="open = false"
         class="fixed inset-0 z-[200] flex items-end justify-center bg-black/50 sm:items-center sm:p-4"
         style="font-family: inherit;" @click.self="open = false">
        <div class="w-full max-w-md rounded-t-3xl bg-white p-5 text-slate-900 shadow-2xl sm:rounded-3xl" style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom));">
            <template x-if="! done">
                <div>
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-red-50 text-red-600">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5" /></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[16px] font-bold" x-text="flag !== null ? 'O Léo respondeu errado?' : 'Relatar um problema'"></p>
                            <p class="text-[13px] text-slate-500">A equipe do LSHubs recebe na hora e corrige.</p>
                        </div>
                        <button type="button" @click="open = false" class="-m-1 p-1 text-slate-400 hover:text-slate-700" aria-label="Fechar">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <textarea x-model="text" rows="3" maxlength="1500"
                              :placeholder="flag !== null ? 'O que ele deveria ter respondido? (opcional)' : 'Conta o que aconteceu ou o que não funcionou...'"
                              class="mt-4 w-full resize-none rounded-2xl border-0 bg-slate-50 px-4 py-3 text-[16px] text-slate-900 ring-1 ring-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-400/50"></textarea>
                    @if ($askContact ?? false)
                        <input type="text" x-model="contact" maxlength="120" placeholder="Seu WhatsApp ou e-mail, se quiser resposta (opcional)"
                               class="mt-2 w-full rounded-2xl border-0 bg-slate-50 px-4 py-3 text-[16px] text-slate-900 ring-1 ring-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-400/50">
                    @endif
                    <p x-show="error" x-cloak class="mt-1.5 text-xs text-red-600" x-text="error"></p>
                    <label class="mt-3 flex items-start gap-2.5 text-[13px] text-slate-600">
                        <input type="checkbox" x-model="chat" class="mt-0.5 rounded">
                        <span>Enviar esta conversa junto, pra gente entender o que aconteceu</span>
                    </label>
                    <button type="button" @click="send()" :disabled="sending || (flag === null && text.trim() === '')"
                            class="mt-4 w-full rounded-2xl py-3 text-sm font-bold transition hover:brightness-110 disabled:opacity-50"
                            style="background-color: {{ $accent ?? '#1f9e6b' }}; color: {{ $accentText ?? '#ffffff' }};">
                        <span x-show="! sending">Enviar pra equipe</span>
                        <span x-show="sending" x-cloak>Enviando...</span>
                    </button>
                </div>
            </template>
            <template x-if="done">
                <div class="py-6 text-center">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-7 w-7"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                    </span>
                    <p class="mt-3 text-[16px] font-bold">Recebido, obrigado!</p>
                    <p class="mt-1 text-[13px] text-slate-500">A equipe já foi avisada.</p>
                </div>
            </template>
        </div>
    </div>
</template>
