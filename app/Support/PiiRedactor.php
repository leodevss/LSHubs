<?php

namespace App\Support;

/**
 * Tira dado pessoal do texto ANTES de ele ir pro Gemini (free tier -- o
 * Google pode usar o conteúdo, ver config/assistente.php). Mesmo pedindo
 * pra pessoa não digitar, alguém sempre cola o CPF no chat.
 */
class PiiRedactor
{
    public static function redact(string $text): string
    {
        $patterns = [
            // E-mail
            '/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/' => '[e-mail removido]',
            // Cartão (13-19 dígitos, com ou sem espaço/traço) -- antes de CPF/telefone
            '/\b(?:\d[ -]?){13,19}\b/' => '[número removido]',
            // CNPJ 00.000.000/0000-00 ou 14 dígitos
            '/\b\d{2}\.?\d{3}\.?\d{3}\/?\d{4}-?\d{2}\b/' => '[documento removido]',
            // CPF 000.000.000-00 ou 11 dígitos
            '/\b\d{3}\.?\d{3}\.?\d{3}-?\d{2}\b/' => '[documento removido]',
            // Telefone: (49) 99999-9999, +55 49 99999 9999, 49999999999...
            '/(?:\+?55\s?)?\(?\b\d{2}\)?\s?9?\d{4}[\s-]?\d{4}\b/' => '[telefone removido]',
        ];

        return preg_replace(array_keys($patterns), array_values($patterns), $text);
    }
}
