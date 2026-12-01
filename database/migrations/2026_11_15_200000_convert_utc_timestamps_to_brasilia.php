<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * O sistema passou de UTC pro horário de Brasília (config/app.php timezone).
 *
 * Até aqui o banco misturava dois jeitos de gravar hora:
 *  - registros do sistema (created_at, paid_at, lembretes enviados, fim do
 *    teste...) gravados em UTC;
 *  - horários "de parede" (agenda, entrega, OS agendada) já gravados em hora
 *    de Brasília, do jeito que a pessoa escolheu.
 * Com o app em America/Sao_Paulo, os do primeiro tipo precisam virar hora de
 * Brasília também: 3 horas a menos (o Brasil não tem horário de verão desde
 * 2019, então a diferença é sempre a mesma). Os horários de parede ficam como
 * estão. Reversível: o down() soma as 3 horas de volta.
 */
return new class extends Migration
{
    /** Horários escolhidos pela pessoa (já em hora de Brasília): NÃO converter. */
    private const WALL_CLOCK = [
        'appointments' => ['starts_at', 'ends_at'],
        'orders' => ['scheduled_slot_starts_at', 'scheduled_slot_ends_at'],
        'service_orders' => ['scheduled_at'],
    ];

    public function up(): void
    {
        $this->shift('-3 hours');
    }

    public function down(): void
    {
        $this->shift('+3 hours');
    }

    private function shift(string $modifier): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return; // produção é SQLite; outro banco precisaria de outro SQL
        }

        foreach (Schema::getTables() as $table) {
            $name = $table['name'];
            if (str_starts_with($name, 'sqlite_') || in_array($name, ['migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches'], true)) {
                continue;
            }

            foreach (Schema::getColumns($name) as $column) {
                $type = strtolower((string) ($column['type_name'] ?? $column['type'] ?? ''));
                if (! str_contains($type, 'datetime') && ! str_contains($type, 'timestamp')) {
                    continue;
                }
                if (in_array($column['name'], self::WALL_CLOCK[$name] ?? [], true)) {
                    continue;
                }

                $col = '"'.$column['name'].'"';
                DB::statement("UPDATE \"{$name}\" SET {$col} = datetime({$col}, '{$modifier}') WHERE {$col} IS NOT NULL AND {$col} != ''");
            }
        }
    }
};
