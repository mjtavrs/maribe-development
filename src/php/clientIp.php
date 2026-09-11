<?php

/**
 * Retorna as faixas de IP publicadas pela Cloudflare para conexões com a origem.
 * Lista conferida em 11/09/2026: https://www.cloudflare.com/ips/
 *
 * @return array
 */
function getCloudflareProxyCidrs()
{
    return [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32'
    ];
}

/**
 * Valida e normaliza um endereço IP.
 *
 * @param string $ip Endereço IP recebido
 * @return string
 */
function normalizeIpAddress($ip)
{
    $candidate = trim((string)$ip);
    if ($candidate === '' || filter_var($candidate, FILTER_VALIDATE_IP) === false) {
        return '';
    }

    $packed = @inet_pton($candidate);
    if ($packed === false) {
        return '';
    }

    $ipv4MappedPrefix = str_repeat("\x00", 10) . "\xff\xff";
    if (strlen($packed) === 16 && substr($packed, 0, 12) === $ipv4MappedPrefix) {
        $mappedIpv4 = @inet_ntop(substr($packed, 12));
        return $mappedIpv4 === false ? '' : $mappedIpv4;
    }

    $normalized = @inet_ntop($packed);
    return $normalized === false ? '' : $normalized;
}

/**
 * Verifica se um endereço IP pertence a uma faixa CIDR.
 *
 * @param string $ip Endereço IP
 * @param string $cidr Faixa no formato CIDR
 * @return bool
 */
function isIpInCidr($ip, $cidr)
{
    $normalizedIp = normalizeIpAddress($ip);
    $parts = explode('/', trim((string)$cidr), 2);

    if ($normalizedIp === '' || count($parts) !== 2) {
        return false;
    }

    $networkIp = normalizeIpAddress($parts[0]);
    if ($networkIp === '' || !ctype_digit($parts[1])) {
        return false;
    }

    $ipBinary = @inet_pton($normalizedIp);
    $networkBinary = @inet_pton($networkIp);
    if ($ipBinary === false || $networkBinary === false || strlen($ipBinary) !== strlen($networkBinary)) {
        return false;
    }

    $prefixLength = (int)$parts[1];
    $maximumPrefix = strlen($ipBinary) * 8;
    if ($prefixLength < 0 || $prefixLength > $maximumPrefix) {
        return false;
    }

    $completeBytes = intdiv($prefixLength, 8);
    if ($completeBytes > 0 && substr($ipBinary, 0, $completeBytes) !== substr($networkBinary, 0, $completeBytes)) {
        return false;
    }

    $remainingBits = $prefixLength % 8;
    if ($remainingBits === 0) {
        return true;
    }

    $mask = (0xFF << (8 - $remainingBits)) & 0xFF;
    return (ord($ipBinary[$completeBytes]) & $mask) === (ord($networkBinary[$completeBytes]) & $mask);
}

/**
 * Verifica se a conexão com a origem veio de um proxy oficial da Cloudflare.
 *
 * @param string $ip Endereço IP da conexão
 * @return bool
 */
function isCloudflareProxyIp($ip)
{
    foreach (getCloudflareProxyCidrs() as $cidr) {
        if (isIpInCidr($ip, $cidr)) {
            return true;
        }
    }

    return false;
}

/**
 * Obtém o IP do cliente sem confiar em cabeçalhos enviados diretamente.
 *
 * @return string
 */
function getClientIpAddress()
{
    $remoteIp = normalizeIpAddress($_SERVER['REMOTE_ADDR'] ?? '');
    if ($remoteIp === '') {
        return '';
    }

    if (!isCloudflareProxyIp($remoteIp)) {
        return $remoteIp;
    }

    $cloudflareClientIp = normalizeIpAddress($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
    return $cloudflareClientIp !== '' ? $cloudflareClientIp : $remoteIp;
}
