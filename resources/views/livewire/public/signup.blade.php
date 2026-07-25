<div style="min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 40px 20px;">
    <div style="width: 100%; max-width: 440px;">
        <div style="text-align: center; margin-bottom: 24px;">
            <a href="/" style="display: inline-flex; align-items: center; gap: 10px; text-decoration: none; color: var(--ink); font-weight: 600; font-size: 15px;">
                <span style="width: 24px; height: 24px; border-radius: 7px; background: linear-gradient(135deg, var(--hot), var(--cold)); display: inline-block;"></span>
                LSHubs
            </a>
            <h1 style="font-size: 22px; font-weight: 600; letter-spacing: -0.01em; margin: 16px 0 6px;">Crie sua conta grátis</h1>
            <p style="color: var(--muted); font-size: 14px; margin: 0;">14 dias grátis, sem cartão. Cancele quando quiser.</p>
        </div>

        {{-- Step indicator --}}
        <div style="display: flex; align-items: center; justify-content: center; gap: 6px; margin-bottom: 22px;">
            @foreach ([1 => 'Empresa', 2 => 'Negócio', 3 => 'Módulos', 4 => 'Acesso'] as $n => $label)
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="width: 22px; height: 22px; border-radius: 999px; font-size: 11px; font-weight: 600; display: flex; align-items: center; justify-content: center;
                                 {{ $step >= $n ? 'background: var(--ink); color: var(--bg);' : 'background: var(--surface-2); color: var(--muted); border: 1px solid var(--border);' }}">
                        {{ $n }}
                    </span>
                    <span style="font-size: 11.5px; {{ $step === $n ? 'color: var(--ink); font-weight: 600;' : 'color: var(--muted);' }}">{{ $label }}</span>
                    @if ($n < 4)
                        <span style="width: 14px; height: 1px; background: var(--border);"></span>
                    @endif
                </div>
            @endforeach
        </div>

        <div style="background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 24px;">

            {{-- Step 1: empresa + subdomínio --}}
            @if ($step === 1)
                <form wire:submit="goToStep2" style="display: flex; flex-direction: column; gap: 16px;">
                    <div>
                        <label style="font-size: 13px; color: var(--muted); display: block; margin-bottom: 5px;">Nome da empresa</label>
                        <input type="text" wire:model.live="name" placeholder="Refrigeração Exemplo Ltda" autofocus
                               style="width: 100%; border-radius: 10px; background: var(--surface-2); border: 1px solid var(--border); color: var(--ink); padding: 10px 12px; font-size: 14px;">
                        @error('name') <p style="font-size: 12px; color: #ef4444; margin: 5px 0 0;">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label style="font-size: 13px; color: var(--muted); display: block; margin-bottom: 5px;">Seu subdomínio</label>
                        <div style="display: flex; align-items: center; border-radius: 10px; border: 1px solid var(--border); overflow: hidden;">
                            <input type="text" wire:model="subdomain" placeholder="minhaempresa"
                                   style="flex: 1; border: 0; background: var(--surface-2); color: var(--ink); padding: 10px 12px; font-size: 14px;">
                            <span style="padding: 10px 12px; font-size: 13px; color: var(--muted); background: var(--surface-2); border-left: 1px solid var(--border);">.{{ config('ardesk.base_domain') }}</span>
                        </div>
                        @error('subdomain') <p style="font-size: 12px; color: #ef4444; margin: 5px 0 0;">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit"
                            style="margin-top: 4px; border: 0; border-radius: 10px; background: var(--ink); color: var(--bg); font-weight: 600; font-size: 14px; padding: 12px; cursor: pointer;">
                        Continuar
                    </button>
                </form>
            @endif

            {{-- Step 2: tipo de negócio --}}
            @if ($step === 2)
                <button type="button" wire:click="backTo(1)" style="background: none; border: 0; padding: 0; font-size: 12.5px; color: var(--muted); cursor: pointer; margin-bottom: 14px;">&larr; Voltar</button>

                <p style="font-size: 13.5px; color: var(--ink); font-weight: 600; margin: 0 0 2px;">Qual desses é o seu negócio?</p>
                <p style="font-size: 12.5px; color: var(--muted); margin: 0 0 14px;">Só pra já deixar tudo configurado do jeito certo pra você.</p>

                <div style="display: flex; flex-direction: column; gap: 8px;">
                    @foreach ($this->verticals() as $key => $vertical)
                        <button type="button" wire:click="selectVertical('{{ $key }}')"
                                style="display: flex; align-items: center; gap: 12px; text-align: left; border-radius: 10px; background: var(--surface-2); border: 1px solid var(--border); padding: 12px 14px; cursor: pointer; font-family: inherit;">
                            <span style="width: 34px; height: 34px; border-radius: 999px; background: color-mix(in srgb, var(--hot) 12%, transparent); color: var(--hot); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                @switch($vertical['icon'])
                                    @case('scissors')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="17" height="17">
                                            <circle cx="6" cy="7.5" r="2.25" /><circle cx="6" cy="16.5" r="2.25" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.7 9.1 19.5 19.5M19.5 4.5 7.7 14.9" />
                                        </svg>
                                        @break
                                    @case('heart')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="17" height="17">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 20.25c-.4 0-.79-.14-1.1-.4C6.6 16.4 3 13 3 9.1 3 6.3 5.2 4 8 4c1.6 0 3.1.8 4 2 .9-1.2 2.4-2 4-2 2.8 0 5 2.3 5 5.1 0 3.9-3.6 7.3-7.9 10.75-.31.26-.7.4-1.1.4Z" />
                                        </svg>
                                        @break
                                    @case('wrench')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="17" height="17">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75a4.5 4.5 0 0 1-4.884 4.484c-1.076-.091-2.264.071-2.95.904l-7.152 8.684a2.548 2.548 0 1 1-3.586-3.586l8.684-7.152c.833-.686.995-1.874.904-2.95a4.5 4.5 0 0 1 6.336-4.486l-3.276 3.276a3.004 3.004 0 0 0 2.25 2.25l3.276-3.276c.256.565.398 1.192.398 1.852Z" />
                                        </svg>
                                        @break
                                    @case('coin')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="17" height="17">
                                            <circle cx="12" cy="12" r="9" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5v9m-2.5-6.75c0-1.036 1.12-1.875 2.5-1.875s2.5.84 2.5 1.875c0 1.036-1.12 1.5-2.5 1.5s-2.5.464-2.5 1.5c0 1.036 1.12 1.875 2.5 1.875s2.5-.84 2.5-1.875" />
                                        </svg>
                                        @break
                                    @case('shop')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="17" height="17">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.75 4.5 4.5h15l.75 5.25M3.75 9.75a2.25 2.25 0 0 0 4.5 0m-4.5 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0m0 0a2.25 2.25 0 0 0 4.5 0m-4.5 0v9.75H5.25V9.75" />
                                        </svg>
                                        @break
                                    @default
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="17" height="17">
                                            <circle cx="5" cy="12" r="1.5" /><circle cx="12" cy="12" r="1.5" /><circle cx="19" cy="12" r="1.5" />
                                        </svg>
                                @endswitch
                            </span>
                            <span style="font-size: 13.5px; font-weight: 500; color: var(--ink);">{{ $vertical['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            @endif

            {{-- Step 3: módulos --}}
            @if ($step === 3)
                <button type="button" wire:click="backTo(2)" style="background: none; border: 0; padding: 0; font-size: 12.5px; color: var(--muted); cursor: pointer; margin-bottom: 14px;">&larr; Voltar</button>

                <p style="font-size: 13.5px; color: var(--ink); font-weight: 600; margin: 0 0 2px;">O que sua área do cliente vai ter?</p>
                <p style="font-size: 12.5px; color: var(--muted); margin: 0 0 14px;">Já marcamos o que costuma combinar -- ajuste se quiser.</p>

                <div style="display: flex; flex-direction: column; gap: 8px;">
                    @foreach ($this->moduleCatalog() as $key => $module)
                        <label style="display: flex; align-items: flex-start; gap: 10px; border-radius: 10px; background: var(--surface-2); border: 1px solid var(--border); padding: 10px 12px; cursor: pointer;">
                            <input type="checkbox" wire:model.live="selectedModules" value="{{ $key }}" style="margin-top: 3px;">
                            <span style="flex: 1;">
                                <span style="display: flex; justify-content: space-between; font-size: 13.5px; font-weight: 600;">
                                    {{ $module['label'] }}
                                    @if ($module['price'] > 0)
                                        <span style="color: var(--muted); font-weight: 500;">+R$ {{ number_format($module['price'], 2, ',', '.') }}/mês</span>
                                    @else
                                        <span style="color: var(--muted); font-weight: 500;">Incluso</span>
                                    @endif
                                </span>
                                <span style="display: block; font-size: 12.5px; color: var(--muted); margin-top: 2px;">{{ $module['description'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                <div style="border-radius: 10px; background: var(--surface-2); border: 1px solid var(--border); padding: 12px; display: flex; justify-content: space-between; align-items: center; margin-top: 12px;">
                    <span style="font-size: 13px; color: var(--muted);">Total após os 14 dias grátis</span>
                    <span style="font-size: 16px; font-weight: 700;">R$ {{ number_format($this->totalPrice(), 2, ',', '.') }}/mês</span>
                </div>

                <button type="button" wire:click="goToStep4"
                        style="margin-top: 16px; width: 100%; border: 0; border-radius: 10px; background: var(--ink); color: var(--bg); font-weight: 600; font-size: 14px; padding: 12px; cursor: pointer;">
                    Continuar
                </button>
            @endif

            {{-- Step 4: dados de acesso --}}
            @if ($step === 4)
                <button type="button" wire:click="backTo(3)" style="background: none; border: 0; padding: 0; font-size: 12.5px; color: var(--muted); cursor: pointer; margin-bottom: 14px;">&larr; Voltar</button>

                <form wire:submit="save" style="display: flex; flex-direction: column; gap: 16px;">
                    <div>
                        <label style="font-size: 13px; color: var(--muted); display: block; margin-bottom: 5px;">Seu nome</label>
                        <input type="text" wire:model="adminName" autofocus
                               style="width: 100%; border-radius: 10px; background: var(--surface-2); border: 1px solid var(--border); color: var(--ink); padding: 10px 12px; font-size: 14px;">
                        @error('adminName') <p style="font-size: 12px; color: #ef4444; margin: 5px 0 0;">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label style="font-size: 13px; color: var(--muted); display: block; margin-bottom: 5px;">E-mail</label>
                        <input type="email" wire:model="adminEmail"
                               style="width: 100%; border-radius: 10px; background: var(--surface-2); border: 1px solid var(--border); color: var(--ink); padding: 10px 12px; font-size: 14px;">
                        @error('adminEmail') <p style="font-size: 12px; color: #ef4444; margin: 5px 0 0;">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label style="font-size: 13px; color: var(--muted); display: block; margin-bottom: 5px;">Senha</label>
                        <input type="password" wire:model="adminPassword"
                               style="width: 100%; border-radius: 10px; background: var(--surface-2); border: 1px solid var(--border); color: var(--ink); padding: 10px 12px; font-size: 14px;">
                        @error('adminPassword') <p style="font-size: 12px; color: #ef4444; margin: 5px 0 0;">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit"
                            style="margin-top: 4px; border: 0; border-radius: 10px; background: var(--ink); color: var(--bg); font-weight: 600; font-size: 14px; padding: 12px; cursor: pointer;">
                        Criar minha conta
                    </button>
                </form>
            @endif
        </div>

        <p style="text-align: center; font-size: 12.5px; color: var(--muted); margin-top: 18px;">
            Depois dos 14 dias grátis, você paga só se continuar usando.
        </p>
    </div>
</div>
