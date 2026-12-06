<?php
/**
 * Mock of the internal CRM ingest endpoint (`POST /api/sales/prospects`) for
 * acceptance tests.
 *
 * Records the raw JSON body and the Authorization header of the last POST so a
 * test can assert what the LP forwarded. The state file path is provided via
 * the CRM_MOCK_STATE_FILE env var so parallel runs don't collide.
 *
 *   POST /            -> { ok: true, duplicate: false }  (records body + auth)
 *   GET  /?reset=1    -> clears the recorded state
 */

declare(strict_types=1);

$stateFile = getenv('CRM_MOCK_STATE_FILE') ?: sys_get_temp_dir() . '/vaif_crm_ingest_mock.json';

if (($_GET['reset'] ?? '') === '1') {
    @unlink($stateFile);
    header('Content-Type: application/json');
    echo json_encode(['reset' => true]);
    exit;
}

$raw = (string) file_get_contents('php://input');

$headers = function_exists('getallheaders') ? getallheaders() : [];
$auth = (string) ($headers['Authorization'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? ''));

file_put_contents($stateFile, json_encode([
    'authorization' => $auth,
    'body' => json_decode($raw, true),
]));

header('Content-Type: application/json');
echo json_encode(['ok' => true, 'duplicate' => false]);
