<?php

return [
    /*
     * Quantas abordagens novas são a meta do dia -- exibida em destaque no
     * Dashboard e usada para calcular o progresso "abordagens hoje: X/meta".
     */
    'meta_diaria' => env('PROSPECCAO_META_DIARIA', 4),

    /*
     * Quantos prospects com status "novo" entram na Fila do dia, além dos
     * follow-ups vencidos (que sempre entram todos, sem limite).
     */
    'fila_limite_novos' => env('PROSPECCAO_FILA_LIMITE_NOVOS', 4),

    /*
     * Google Cloud Console -> ative "Places API (New)" + faturamento e gere
     * uma API key. Usada só pela busca de locais (App\Support\GooglePlacesClient).
     */
    'google_places_api_key' => env('GOOGLE_PLACES_API_KEY'),
];
