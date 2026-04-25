<?php
// g:\PROJETOS\PHP\LicenseManager\includes\functions.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Formata uma string de data para o padrão brasileiro (dd/mm/YYYY).
 *
 * @param string|null $dateString Data no formato YYYY-MM-DD ou outro formato que DateTime entenda.
 * @param string $format Formato de saída desejado.
 * @return string|null Data formatada ou null se a entrada for inválida/vazia.
 */
function format_date_br($dateString, $format = 'd/m/Y') {
    if (empty($dateString) || $dateString === '0000-00-00') {
        return null;
    }
    try {
        $date = new DateTime($dateString);
        return $date->format($format);
    } catch (Exception $e) {
        // Logar erro ou retornar null/string original
        // error_log("Erro ao formatar data: " . $e->getMessage());
        return $dateString; // Retorna a string original em caso de erro de formatação
    }
}

/**
 * Formata uma string de data e hora para o padrão brasileiro (dd/mm/YYYY HH:MM:SS).
 *
 * @param string|null $dateTimeString Data e hora no formato YYYY-MM-DD HH:MM:SS ou outro que DateTime entenda.
 * @param string $format Formato de saída desejado.
 * @return string|null Data e hora formatada ou null se a entrada for inválida/vazia.
 */
function format_datetime_br($dateTimeString, $format = 'd/m/Y H:i:s') {
    if (empty($dateTimeString) || $dateTimeString === '0000-00-00 00:00:00') {
        return null;
    }
    try {
        $date = new DateTime($dateTimeString);
        return $date->format($format);
    } catch (Exception $e) {
        // Logar erro ou retornar null/string original
        // error_log("Erro ao formatar data e hora: " . $e->getMessage());
        return $dateTimeString; // Retorna a string original em caso de erro de formatação
    }
}

/**
 * Gera uma string aleatória segura.
 * @param int $length O comprimento da string de bytes a ser gerada.
 * @return string A string hexadecimal resultante.
 */
function generate_random_token($length = 16) { // Gera 32 caracteres hex
    return bin2hex(random_bytes($length));
}

/**
 * Limpa e sanitiza uma string de entrada.
 * @param string $data A string a ser sanitizada.
 * @return string A string sanitizada.
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Formata um número de CNPJ (apenas dígitos) para o formato XX.XXX.XXX/XXXX-XX.
 * @param string $cnpj O CNPJ (apenas dígitos).
 * @return string CNPJ formatado ou o original se não tiver 14 dígitos.
 */
function format_cnpj($cnpj) {
    $cnpj_limpo = preg_replace('/[^0-9]/', '', $cnpj);
    if (strlen($cnpj_limpo) == 14) {
        return vsprintf('%s%s.%s%s%s.%s%s%s/%s%s%s%s-%s%s', str_split($cnpj_limpo));
    }
    return $cnpj; // Retorna original se não for um CNPJ válido para formatação
}

/**
 * Formata um número de CEP (apenas dígitos) para o formato XXXXX-XXX.
 * @param string $cep O CEP (apenas dígitos).
 * @return string CEP formatado ou o original se não tiver 8 dígitos.
 */
function format_cep($cep) {
    $cep_limpo = preg_replace('/[^0-9]/', '', $cep);
    if (strlen($cep_limpo) == 8) {
        return substr($cep_limpo, 0, 5) . '-' . substr($cep_limpo, 5, 3);
    }
    return $cep;
}

/**
 * Formata um número de telefone.
 * Tenta identificar e formatar para (XX) XXXX-XXXX ou (XX) XXXXX-XXXX.
 * @param string $telefone O telefone (apenas dígitos).
 * @return string Telefone formatado ou o original se não puder ser formatado.
 */
function format_telefone($telefone) {
    $telefone_limpo = preg_replace('/[^0-9]/', '', $telefone);
    $len = strlen($telefone_limpo);

    if ($len == 10) { // (XX) XXXX-XXXX
        return preg_replace('/(\d{2})(\d{4})(\d{4})/', '($1) $2-$3', $telefone_limpo);
    } elseif ($len == 11) { // (XX) XXXXX-XXXX
        return preg_replace('/(\d{2})(\d{5})(\d{4})/', '($1) $2-$3', $telefone_limpo);
    }
    return $telefone; // Retorna original se não corresponder
}

?>
