<?php

namespace App\Support;

use Exception;
use Illuminate\Support\Facades\Http;

/**
 * Busca de estabelecimentos via Google Places API (New) -- Text Search.
 * Só devolve dados pra revisão manual (App\Livewire\Dev\Prospeccao\Prospects\Buscar
 * decide o que importar); nunca cria nada nem contata ninguém sozinho.
 */
class GooglePlacesClient
{
    /**
     * @return array<int, array{place_id: string, nome: string, endereco: ?string, telefone: ?string, website: ?string}>
     */
    public static function buscar(string $termo, string $cidade): array
    {
        $apiKey = config('prospeccao.google_places_api_key');

        if (! $apiKey) {
            throw new Exception('Configure GOOGLE_PLACES_API_KEY no .env (Google Cloud Console -> Places API (New)) pra usar a busca de locais.');
        }

        $response = Http::withHeaders([
            'X-Goog-Api-Key' => $apiKey,
            // Só os campos usados -- cada campo extra no fieldMask aumenta o
            // custo por chamada (telefone/website entram no SKU "Contact Data").
            'X-Goog-FieldMask' => implode(',', [
                'places.id',
                'places.displayName',
                'places.formattedAddress',
                'places.nationalPhoneNumber',
                'places.internationalPhoneNumber',
                'places.websiteUri',
            ]),
        ])->post('https://places.googleapis.com/v1/places:searchText', [
            'textQuery' => "{$termo} em {$cidade}",
            'languageCode' => 'pt-BR',
            'maxResultCount' => 20,
        ]);

        if ($response->failed()) {
            throw new Exception('Google Places: '.($response->json('error.message') ?? 'erro HTTP '.$response->status()));
        }

        return collect($response->json('places', []))
            ->map(fn (array $place) => [
                'place_id' => $place['id'],
                'nome' => $place['displayName']['text'] ?? 'Sem nome',
                'endereco' => $place['formattedAddress'] ?? null,
                'telefone' => $place['internationalPhoneNumber'] ?? $place['nationalPhoneNumber'] ?? null,
                'website' => $place['websiteUri'] ?? null,
            ])
            ->all();
    }
}
