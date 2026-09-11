<?php

/**
 * Verifica se o rate limit está habilitado.
 *
 * @return bool
 */
function isRateLimitEnabled()
{
    $enabled = strtolower(getEnvValue('RATE_LIMIT_ENABLED', 'true'));
    return !in_array($enabled, ['0', 'false', 'off'], true);
}

/**
 * Retorna a quantidade máxima de requisições por janela.
 *
 * @return int
 */
function getRateLimitMaxRequests()
{
    $value = (int)getEnvValue('RATE_LIMIT_MAX_REQUESTS', '5');
    return $value > 0 ? $value : 5;
}

/**
 * Retorna o tamanho da janela de rate limit em segundos.
 *
 * @return int
 */
function getRateLimitWindowSeconds()
{
    $value = (int)getEnvValue('RATE_LIMIT_WINDOW_SECONDS', '300');
    return $value > 0 ? $value : 300;
}

/**
 * Retorna o diretório privado usado pelo rate limit.
 *
 * @return string
 */
function getRateLimitStoragePath()
{
    $configuredPath = getEnvValue('RATE_LIMIT_STORAGE_PATH', '');
    if ($configuredPath !== '') {
        return rtrim($configuredPath, '/\\');
    }

    return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'maribe_rate_limit';
}

/**
 * Garante que o diretório do rate limit existe com permissões restritas.
 *
 * @param string $directory Diretório de armazenamento
 * @return bool
 */
function ensureRateLimitStorage($directory)
{
    if (is_link($directory)) {
        return false;
    }

    if (!is_dir($directory)) {
        if (!@mkdir($directory, 0700, true) && !is_dir($directory)) {
            return false;
        }

        @chmod($directory, 0700);
    }

    return is_writable($directory);
}

/**
 * Retorna uma chave privada para anonimizar os identificadores do rate limit.
 *
 * @param string $directory Diretório de armazenamento
 * @return string
 */
function getRateLimitHashKey($directory)
{
    $configuredKey = getEnvValue('RATE_LIMIT_HASH_KEY', '');
    if (strlen($configuredKey) >= 32) {
        return $configuredKey;
    }

    $turnstileSecret = getTurnstileSecretKey();
    if ($turnstileSecret !== '') {
        return hash('sha256', 'maribe-rate-limit|' . $turnstileSecret);
    }

    $keyPath = $directory . DIRECTORY_SEPARATOR . '.key';
    if (is_link($keyPath)) {
        return '';
    }

    $handle = @fopen($keyPath, 'c+');
    if ($handle === false) {
        return '';
    }

    @chmod($keyPath, 0600);
    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        return '';
    }

    rewind($handle);
    $storedKey = trim((string)stream_get_contents($handle));

    if (!preg_match('/^[a-f0-9]{64}$/', $storedKey)) {
        try {
            $storedKey = bin2hex(random_bytes(32));
        } catch (Throwable $exception) {
            $storedKey = '';
        }

        if ($storedKey !== '') {
            ftruncate($handle, 0);
            rewind($handle);
            if (fwrite($handle, $storedKey) === false || !fflush($handle)) {
                $storedKey = '';
            }
        }
    }

    flock($handle, LOCK_UN);
    fclose($handle);

    return $storedKey;
}

/**
 * Remove uma pequena quantidade de registros expirados sem varrer o diretório inteiro.
 *
 * @param string $directory Diretório de armazenamento
 * @param int $windowSeconds Janela vigente
 * @return void
 */
function maybeCleanupRateLimitStorage($directory, $windowSeconds)
{
    if (mt_rand(1, 100) !== 1) {
        return;
    }

    $expiresBefore = time() - max(3600, $windowSeconds * 2);
    $inspected = 0;
    $removed = 0;

    try {
        $files = new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS);
        foreach ($files as $file) {
            if ($inspected >= 500 || $removed >= 100) {
                break;
            }

            $filename = $file->getFilename();
            if (!$file->isFile() || !preg_match('/^[a-f0-9]{64}\.json$/', $filename)) {
                continue;
            }

            $inspected++;
            if ($file->getMTime() < $expiresBefore && @unlink($file->getPathname())) {
                $removed++;
            }
        }
    } catch (UnexpectedValueException $exception) {
        return;
    }
}

/**
 * Verifica e atualiza o rate limit para um endpoint de formulário.
 *
 * @param string $action Nome da ação
 * @param string $ip IP do cliente
 * @param int|null $maxRequests Máximo de requisições por janela
 * @param int|null $windowSeconds Janela em segundos
 * @return array {allowed: bool, retry_after: int}
 */
function checkRateLimit($action, $ip = '', $maxRequests = null, $windowSeconds = null)
{
    if (!isRateLimitEnabled()) {
        return ['allowed' => true, 'retry_after' => 0];
    }

    $max = $maxRequests !== null ? (int)$maxRequests : getRateLimitMaxRequests();
    $window = $windowSeconds !== null ? (int)$windowSeconds : getRateLimitWindowSeconds();

    if ($max <= 0 || $window <= 0) {
        return ['allowed' => true, 'retry_after' => 0];
    }

    $clientIp = normalizeIpAddress($ip !== '' ? $ip : getClientIpAddress());
    if ($clientIp === '') {
        return ['allowed' => true, 'retry_after' => 0];
    }

    $directory = getRateLimitStoragePath();
    if ($directory === '' || !ensureRateLimitStorage($directory)) {
        return ['allowed' => true, 'retry_after' => 0];
    }

    $hashKey = getRateLimitHashKey($directory);
    if ($hashKey === '') {
        return ['allowed' => true, 'retry_after' => 0];
    }

    $bucketKey = hash_hmac('sha256', (string)$action . '|' . $clientIp, $hashKey);
    $filePath = $directory . DIRECTORY_SEPARATOR . $bucketKey . '.json';
    if (is_link($filePath)) {
        return ['allowed' => true, 'retry_after' => 0];
    }

    $handle = @fopen($filePath, 'c+');
    if ($handle === false) {
        return ['allowed' => true, 'retry_after' => 0];
    }

    @chmod($filePath, 0600);
    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        return ['allowed' => true, 'retry_after' => 0];
    }

    $now = time();
    rewind($handle);
    $raw = stream_get_contents($handle);
    $decoded = $raw !== '' ? json_decode($raw, true) : [];
    $timestamps = is_array($decoded) && isset($decoded['timestamps']) && is_array($decoded['timestamps'])
        ? $decoded['timestamps']
        : [];

    $timestamps = array_values(array_filter($timestamps, function ($timestamp) use ($now, $window) {
        return is_int($timestamp) && $timestamp <= $now && ($now - $timestamp) < $window;
    }));

    if (count($timestamps) >= $max) {
        $oldest = min($timestamps);
        $result = ['allowed' => false, 'retry_after' => max(1, $window - ($now - $oldest))];
    } else {
        $timestamps[] = $now;
        $payload = json_encode(['timestamps' => $timestamps]);

        if ($payload !== false) {
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, $payload);
            fflush($handle);
        }

        $result = ['allowed' => true, 'retry_after' => 0];
    }

    flock($handle, LOCK_UN);
    fclose($handle);
    maybeCleanupRateLimitStorage($directory, $window);

    return $result;
}
