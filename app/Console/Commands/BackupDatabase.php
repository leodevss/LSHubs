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
