{{--
    Celular de vitrine: moldura + barra de status de verdade (hora, ilha, sinal,
    bateria) e a tela embaixo dela -- a ilha nunca cobre o conteúdo e a tela
    sempre preenche o aparelho. A barra usa o topo da própria tela espelhado,
    então emenda sem costura em qualquer captura.
--}}
<div class="lp-device {{ $class ?? '' }}" @isset($style) style="{{ $style }}" @endisset>
    <div class="lp-screen">
        <div class="lp-status">
            <div class="lp-status-bg" style="background-image: url('{{ $src }}');"></div>
            <span class="lp-time">9:41</span>
            <span class="lp-island"></span>
            <span class="lp-icons" aria-hidden="true">
                <svg viewBox="0 0 18 12" fill="currentColor"><rect x="0" y="8" width="3" height="4" rx="1"/><rect x="5" y="5.5" width="3" height="6.5" rx="1"/><rect x="10" y="3" width="3" height="9" rx="1"/><rect x="15" y="0" width="3" height="12" rx="1"/></svg>
                <svg viewBox="0 0 16 12" fill="currentColor"><path d="M8 2.6c2.3 0 4.4.9 6 2.4l1.3-1.4A10.6 10.6 0 0 0 8 .7 10.6 10.6 0 0 0 .7 3.6L2 5c1.6-1.5 3.7-2.4 6-2.4Zm0 3.6c1.3 0 2.5.5 3.4 1.3l1.3-1.4A6.8 6.8 0 0 0 8 4.3a6.8 6.8 0 0 0-4.7 1.8l1.3 1.4c.9-.8 2.1-1.3 3.4-1.3Zm0 3.5c.5 0 1 .2 1.3.5L8 11.6 6.7 10.2c.3-.3.8-.5 1.3-.5Z"/></svg>
                <svg viewBox="0 0 27 12" fill="none"><rect x=".5" y=".5" width="23" height="11" rx="3.2" stroke="currentColor" opacity=".45"/><rect x="2" y="2" width="20" height="8" rx="2" fill="currentColor"/><path d="M25 4v4c.8-.3 1.3-1.1 1.3-2S25.8 4.3 25 4Z" fill="currentColor" opacity=".5"/></svg>
            </span>
        </div>
        <img src="{{ $src }}" alt="{{ $alt }}" @if ($lazy ?? true) loading="lazy" @endif decoding="async" class="lp-shot">
    </div>
</div>
