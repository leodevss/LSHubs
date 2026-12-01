<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Passo manual que só quem administra o servidor roda (precisa de root) --
 * nunca é disparado a partir de uma requisição web. O lojista só pede o
 * domínio e verifica o DNS sozinho (App\Livewire\Admin\DomainSettings\Edit);
 * isto aqui é o que libera de verdade: ServerAlias no Apache + certificado
 * Let's Encrypt via certbot.
 *
 * Uso: sudo php artisan app:provision-custom-domain minhaloja.com.br
 */
#[Signature('app:provision-custom-domain {domain : Domínio já verificado (custom_domain_verified_at preenchido)}')]
#[Description('Libera um domínio próprio verificado no Apache e emite o certificado HTTPS (certbot). Exige root.')]
class ProvisionCustomDomain extends Command
{
    private const VHOST_PATH = '/etc/apache2/sites-available/ardesk.conf';

    public function handle(): int
    {
        $domain = strtolower(trim($this->argument('domain')));

        if (! preg_match('/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/', $domain)) {
            $this->error("'{$domain}' não parece um domínio válido.");

            return self::FAILURE;
        }

        $tenant = Tenant::query()->where('custom_domain', $domain)->first();

        if (! $tenant) {
            $this->error("Nenhum tenant tem '{$domain}' cadastrado como domínio próprio.");

            return self::FAILURE;
        }

        if (! $tenant->hasVerifiedCustomDomain()) {
            $this->error("'{$domain}' ainda não foi verificado (o lojista precisa confirmar o DNS primeiro, em Admin > Domínio Próprio).");

            return self::FAILURE;
        }

        if (posix_getuid() !== 0) {
            $this->error('Precisa rodar como root (sudo) -- mexe em /etc/apache2 e chama o certbot.');

            return self::FAILURE;
        }

        if (Process::run('which certbot')->failed()) {
            $this->error('certbot não está instalado. Rode primeiro: apt install certbot python3-certbot-apache');

            return self::FAILURE;
        }

        $this->info("Liberando {$domain} pro tenant \"{$tenant->name}\"...");

        if (! $this->addServerAlias($domain)) {
            return self::FAILURE;
        }

        $this->info('Certbot: emitindo certificado (desafio HTTP-01, o domínio precisa já estar resolvendo pro IP deste servidor)...');

        $certbot = Process::timeout(120)->run([
            'certbot', '--apache', '-d', $domain,
            '--non-interactive', '--agree-tos',
            '-m', config('mail.from.address'),
            '--redirect',
        ]);

        if ($certbot->failed()) {
            $this->error('Certbot falhou: '.$certbot->errorOutput());
            $this->line('O ServerAlias já foi adicionado -- o domínio serve HTTP normalmente, só falta o HTTPS. Confira o DNS e rode o comando de novo.');

            return self::FAILURE;
        }

        $this->info("Pronto! https://{$domain} já deve estar no ar.");

        return self::SUCCESS;
    }

    /**
     * Adiciona o domínio na linha ServerAlias do vhost, se ainda não estiver
     * lá, e recarrega o Apache. Idempotente -- rodar de novo com o mesmo
     * domínio não duplica nada.
     */
    private function addServerAlias(string $domain): bool
    {
        $config = File::get(self::VHOST_PATH);

        if (str_contains($config, $domain)) {
            $this->line('Domínio já está no ServerAlias, pulando essa parte.');
        } else {
            $updated = preg_replace(
                '/^(\s*ServerAlias\s+.+)$/m',
                '$1 '.$domain,
                $config,
                1,
                $count
            );

            if ($count !== 1) {
                $this->error('Não encontrei a linha "ServerAlias" em '.self::VHOST_PATH.' -- edite manualmente.');

                return false;
            }

            File::put(self::VHOST_PATH, $updated);
        }

        $configTest = Process::run('apache2ctl configtest');

        if ($configTest->failed()) {
            $this->error('apache2ctl configtest falhou depois da alteração: '.$configTest->errorOutput());

            return false;
        }

        Process::run('systemctl reload apache2');

        return true;
    }
}
