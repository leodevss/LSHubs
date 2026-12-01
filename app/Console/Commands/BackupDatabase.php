<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

#[Signature('app:backup-database')]
#[Description('Snapshots the SQLite database and uploaded files (storage/app/public) into storage/app/backups, keeping the last 14 days.')]
class BackupDatabase extends Command
{
    private const RETENTION_DAYS = 14;

    public function handle(): void
    {
        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $stamp = now()->format('Y-m-d_His');

        $this->backupDatabase($backupDir, $stamp);
        $this->backupUploadedFiles($backupDir, $stamp);
        $this->pruneOldBackups($backupDir);
        $this->sendOffsite($backupDir);
    }

    /**
     * Cópia fora do servidor: se o servidor for perdido, os backups locais vão
     * junto. Manda os arquivos de hoje pro Google Drive (criptografados pelo
     * rclone crypt -- têm dados de clientes) e apaga lá os mais antigos que a
     * retenção. Falhou: avisa a equipe por e-mail, sem derrubar o backup local.
     */
    private function sendOffsite(string $backupDir): void
    {
        $config = (string) config('ardesk.backup_offsite.rclone_config');
        $remote = (string) config('ardesk.backup_offsite.remote');

        if (app()->runningUnitTests() || $config === '' || ! is_readable($config)) {
            $this->info('Cópia fora do servidor: não configurada, ficou só o backup local.');

            return;
        }

        $copy = Process::timeout(900)->run(['rclone', 'copy', $backupDir, $remote, '--config', $config, '--max-age', '26h', '--transfers', '2']);

        if ($copy->failed()) {
            $this->alertOffsiteFailure(trim($copy->errorOutput()) ?: trim($copy->output()));

            return;
        }

        $days = (int) config('ardesk.backup_offsite.retention_days', 30);
        Process::timeout(300)->run(['rclone', 'delete', $remote, '--config', $config, '--min-age', $days.'d']);

        $this->info('Cópia enviada pro Google Drive (criptografada).');
    }

    private function alertOffsiteFailure(string $error): void
    {
        $message = 'O backup diário foi salvo no servidor, mas a cópia pro Google Drive falhou.'."\n\n".mb_substr($error, 0, 1500)
            ."\n\nSe o erro falar de token/autorização, o acesso ao Drive precisa ser renovado.";
        $this->error('Falha ao enviar backup pro Drive: '.mb_substr($error, 0, 300));
        report(new \RuntimeException('Backup offsite falhou: '.mb_substr($error, 0, 300)));

        try {
            if ($to = \App\Support\SupportReporter::recipients()) {
                \Illuminate\Support\Facades\Mail::raw($message, fn ($m) => $m->to($to)->subject('LSHubs: backup no Google Drive falhou'));
            }
        } catch (\Throwable) {
            // Sem e-mail não tem o que fazer além do log acima.
        }
    }

    /**
     * VACUUM INTO (not a plain file copy) so a backup taken while the app is
     * actively writing can't land on a half-written page and come out
     * corrupted -- SQLite guarantees the destination is a consistent
     * snapshot as of the start of the statement.
     */
    private function backupDatabase(string $backupDir, string $stamp): void
    {
        $destination = "{$backupDir}/database-{$stamp}.sqlite";

        DB::connection()->getPdo()->exec("VACUUM INTO '{$destination}'");

        $this->info('Banco de dados salvo em '.basename($destination).' ('.$this->humanSize(filesize($destination)).').');
    }

    /**
     * Logos, photos (produtos, profissionais), anexos de OS e contratos --
     * all equally irreplaceable if the disk is lost, not just the database.
     */
    private function backupUploadedFiles(string $backupDir, string $stamp): void
    {
        $publicStorage = storage_path('app/public');

        if (! is_dir($publicStorage) || ! File::allFiles($publicStorage)) {
            $this->info('Nada em storage/app/public pra arquivar ainda.');

            return;
        }

        $destination = "{$backupDir}/uploads-{$stamp}.tar.gz";

        $result = Process::path(storage_path('app'))->run(['tar', '-czf', $destination, '-C', $publicStorage, '.']);

        if ($result->failed()) {
            $this->error('Falha ao arquivar storage/app/public: '.$result->errorOutput());

            return;
        }

        $this->info('Arquivos enviados salvos em '.basename($destination).' ('.$this->humanSize(filesize($destination)).').');
    }

    private function pruneOldBackups(string $backupDir): void
    {
        $cutoff = now()->subDays(self::RETENTION_DAYS)->timestamp;
        $removed = 0;

        foreach (File::files($backupDir) as $file) {
            if ($file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
                $removed++;
            }
        }

        if ($removed > 0) {
            $this->info("{$removed} backup(s) com mais de ".self::RETENTION_DAYS.' dias removido(s).');
        }
    }

    private function humanSize(int $bytes): string
    {
        return $bytes >= 1_048_576
            ? number_format($bytes / 1_048_576, 1).' MB'
            : number_format($bytes / 1024, 0).' KB';
    }
}
