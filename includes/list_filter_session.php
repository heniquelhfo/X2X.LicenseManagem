<?php
/**
 * Filtros de listagem na sessão — URL canônica sem query string (PRG).
 */

function list_filter_session_key(string $pageId): string
{
    return 'list_filters_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $pageId);
}

/**
 * @param array<string, mixed> $defaults
 * @return array<string, mixed>
 */
function list_filter_session_get(string $pageId, array $defaults): array
{
    $key = list_filter_session_key($pageId);
    if (empty($_SESSION[$key]) || !is_array($_SESSION[$key])) {
        return $defaults;
    }

    return array_merge($defaults, array_intersect_key($_SESSION[$key], $defaults));
}

/**
 * @param array<string, mixed> $data
 * @param array<string, mixed> $defaults
 */
function list_filter_session_set(string $pageId, array $data, array $defaults): void
{
    $_SESSION[list_filter_session_key($pageId)] = array_merge($defaults, array_intersect_key($data, $defaults));
}

function list_filter_session_clear(string $pageId): void
{
    unset($_SESSION[list_filter_session_key($pageId)]);
}
