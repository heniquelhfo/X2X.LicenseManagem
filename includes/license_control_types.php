<?php
/**
 * Modos de controlo de licença (alinhado ao plano tipo Kofax/Insight).
 */

function normalize_modo_controle_licenca(?string $value): string
{
    $v = strtolower(trim((string) $value));
    if ($v === 'system' || $v === 'volume') {
        return $v;
    }
    return 'station';
}

/**
 * Licença pode sobrepor o modo do produto; vazio/NULL na licença herda do produto.
 */
function resolve_modo_controle_licenca(?string $licencaValor, ?string $produtoValor): string
{
    if ($licencaValor !== null && trim((string) $licencaValor) !== '') {
        return normalize_modo_controle_licenca($licencaValor);
    }
    return normalize_modo_controle_licenca($produtoValor);
}
