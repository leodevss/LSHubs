@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navegação de página">

        <div class="flex gap-2 items-center justify-between sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-neutral-400 bg-white border border-neutral-200 cursor-not-allowed rounded-lg">
                    Anterior
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center px-4 py-2 text-sm font-medium text-neutral-700 bg-white border border-neutral-200 rounded-lg hover:bg-neutral-50 transition">
                    Anterior
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center px-4 py-2 text-sm font-medium text-neutral-700 bg-white border border-neutral-200 rounded-lg hover:bg-neutral-50 transition">
                    Próxima
                </a>
            @else
                <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-neutral-400 bg-white border border-neutral-200 cursor-not-allowed rounded-lg">
                    Próxima
                </span>
            @endif
        </div>

        <div class="hidden sm:flex-1 sm:flex sm:gap-3 sm:items-center sm:justify-between">
            <p class="text-sm text-neutral-500">
                Mostrando
                @if ($paginator->firstItem())
                    <span class="font-medium text-neutral-700 tabular-nums">{{ $paginator->firstItem() }}</span>
                    a
                    <span class="font-medium text-neutral-700 tabular-nums">{{ $paginator->lastItem() }}</span>
                @else
                    {{ $paginator->count() }}
                @endif
                de
                <span class="font-medium text-neutral-700 tabular-nums">{{ $paginator->total() }}</span>
                {{ Str::plural('resultado', $paginator->total()) }}
            </p>

            <span class="inline-flex items-center gap-1">
                {{-- Anterior --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-neutral-300" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m15 19-7-7 7-7" />
                        </svg>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Página anterior"
                       class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-neutral-500 hover:bg-neutral-50 hover:text-neutral-900 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m15 19-7-7 7-7" />
                        </svg>
                    </a>
                @endif

                {{-- Páginas --}}
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="inline-flex items-center justify-center h-8 w-8 text-sm text-neutral-400">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-sm font-semibold tabular-nums text-white" style="background-color: #0d7a5f;">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" aria-label="Ir pra página {{ $page }}"
                                   class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-sm font-medium tabular-nums text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900 transition">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Próxima --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Próxima página"
                       class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-neutral-500 hover:bg-neutral-50 hover:text-neutral-900 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" />
                        </svg>
                    </a>
                @else
                    <span aria-disabled="true" class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-neutral-300" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" />
                        </svg>
                    </span>
                @endif
            </span>
        </div>
    </nav>
@endif
