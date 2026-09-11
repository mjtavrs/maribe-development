<?php

function getRuntimeConfigPath()
{
    $configuredPath = getenv('MARIBE_CONFIG_PATH');
    if ($configuredPath !== false && trim((string)$configuredPath) !== '') {
        return trim((string)$configuredPath);
    }

    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    if ($documentRoot !== '') {
        return dirname(rtrim($documentRoot, '/\\')) . DIRECTORY_SEPARATOR . 'maribe-config.php';
    }

    return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'maribe-config.php';
}

function loadRuntimeConfig()
{
    static $runtimeConfig;

    if ($runtimeConfig !== null) {
        return $runtimeConfig;
    }

    $runtimeConfig = [];
    $configPath = getRuntimeConfigPath();

    if (!is_file($configPath) || !is_readable($configPath)) {
        return $runtimeConfig;
    }

    $loadedConfig = require $configPath;
    if (is_array($loadedConfig)) {
        $runtimeConfig = $loadedConfig;
    }

    return $runtimeConfig;
}

function getRuntimeConfigValue($key, $default = '')
{
    $runtimeConfig = loadRuntimeConfig();
    if (!array_key_exists($key, $runtimeConfig)) {
        return $default;
    }

    $value = $runtimeConfig[$key];
    if (!is_scalar($value) && $value !== null) {
        return $default;
    }

    return trim((string)$value);
}
