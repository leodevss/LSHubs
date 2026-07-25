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

];
