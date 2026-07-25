<div>
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Clientes</h1>
            <p class="text-sm text-slate-500 mt-1">{{ $customers->count() }} cliente(s) cadastrado(s).</p>
        </div>
        <a href="{{ route('admin.customers.create') }}" class="rounded-xl bg-slate-100 text-slate-950 font-medium px-4 py-2.5 text-sm hover:bg-white transition">
            + Novo cliente
        </a>
    </div>

    <div class="rounded-2xl bg-white/[0.03] ring-1 ring-white/10 backdrop-blur overflow-hidden">
        @forelse ($customers as $customer)
            <a href="{{ route('admin.customers.show', $customer) }}"
               class="flex items-center gap-4 px-5 py-4 hover:bg-white/[0.03] transition {{ ! $loop->last ? 'border-b border-white/5' : '' }}">
                <div class="h-10 w-10 shrink-0 rounded-full bg-gradient-to-br from-slate-700 to-slate-900 ring-1 ring-white/10 flex items-center justify-center text-sm font-semibold">
                    {{ mb_substr($customer->name, 0, 1) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-medium truncate">{{ $customer->name }}</div>
                    <div class="text-xs text-slate-500">{{ $customer->cpf }}</div>
                </div>
                <div class="text-sm text-slate-400 hidden sm:block">{{ $customer->phone ?? '—' }}</div>
                <div class="text-sm text-slate-400 w-32 text-right hidden md:block">{{ $customer->address_city ?? '—' }}</div>
                <span @class([
                    'text-xs font-medium px-2 py-0.5 rounded-full shrink-0' => true,
                    'bg-emerald-500/10 text-emerald-400' => $customer->active,
                    'bg-slate-500/10 text-slate-400' => ! $customer->active,
                ])>{{ $customer->active ? 'Ativo' : 'Inativo' }}</span>
            </a>
        @empty
            <div class="px-5 py-10 text-center text-sm text-slate-500">Nenhum cliente cadastrado.</div>
        @endforelse
    </div>
</div>
