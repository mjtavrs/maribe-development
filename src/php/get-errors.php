<?php

/**
 * Endpoint para obter erros da sessão em formato JSON
 * Usado pelo JavaScript para exibir erros nos formulários
 */

require_once __DIR__ . '/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$formId = $_GET['form'] ?? '';
$allowedFormIds = ['contact', 'budget', 'contract', 'proposal'];

if (!is_string($formId) || !in_array($formId, $allowedFormIds, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid form'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Obtém erros da sessão (remove automaticamente após ler)
$errors = getFormErrors($formId);

// Retorna erros em formato JSON
echo json_encode($errors, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
