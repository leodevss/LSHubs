<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Base Domain
    |--------------------------------------------------------------------------
    |
    | The root domain LSHubs is served from. Tenant subdomains are resolved
    | as "{subdomain}.{base_domain}". Custom domains (premium plan) are
    | matched independently of this value.
    |
    */

    'base_domain' => env('ARDESK_BASE_DOMAIN', 'ardesk.test'),

    /*
    |--------------------------------------------------------------------------
    | Dev (LewSoft) Subdomain
    |--------------------------------------------------------------------------
    |
    | The fixed, reserved subdomain the Nivel 1 (Dev/LewSoft) control panel
    | is served from, e.g. "painel.ardesk.test". No tenant may register this
    | value as their own subdomain.
    |
    */

    'dev_subdomain' => env('ARDESK_DEV_SUBDOMAIN', 'painel'),

    /*
    |--------------------------------------------------------------------------
    | Server IP (domínio próprio)
    |--------------------------------------------------------------------------
    |
    | O IPv4 público desta VM -- é pra onde o lojista aponta o registro A do
    | domínio próprio dele. Usado só pra montar a instrução de DNS e pra
    | conferir o apontamento na verificação (App\Livewire\Admin\DomainSettings\Edit).
    |
    */

    // Pra onde vão os avisos de "Relatar problema" do Léo (separe vários por vírgula).
    // Vazio = usuários do painel interno (painel.lshubs.com).
    'support_email' => env('SUPPORT_EMAIL'),

    // Vídeo (YouTube Shorts) da seção "Pro seu cliente" da landing. Vazio =
    // a seção mostra os prints das telas no lugar.
    'landing_client_video' => env('LANDING_CLIENT_VIDEO'),

    // Cópia dos backups fora do servidor (Google Drive, criptografado via rclone crypt).
    // Sem o arquivo de config, o backup continua só local.
    'backup_offsite' => [
        'rclone_config' => env('BACKUP_RCLONE_CONFIG', '/etc/lshubs/rclone.conf'),
        'remote' => env('BACKUP_RCLONE_REMOTE', 'backup:'),
        'retention_days' => (int) env('BACKUP_OFFSITE_RETENTION_DAYS', 30),
    ],

    'server_ip' => env('ARDESK_SERVER_IP', '76.13.226.108'),

];
