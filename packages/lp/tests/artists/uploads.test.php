<?php
declare(strict_types=1);

/**
 * Upload limits: the intake form promises 15 MB per image, so the server-side
 * classifier must treat anything above that as "too large" even when PHP itself
 * accepted the file. php.ini shorthand parsing feeds the post_max_size guard.
 *
 * Run: php tests/artists/uploads.test.php
 */

require_once __DIR__ . '/../../lib/artists/store.php';

$passed = 0;
$failed = 0;

function test(string $label, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "✅ PASS: {$label}\n";
    } else {
        $failed++;
        $msg = $detail ? " — {$detail}" : '';
        echo "❌ FAIL: {$label}{$msg}\n";
    }
}

echo "=== artist upload limit tests ===\n";

// ── artist_ini_bytes ──────────────────────────────────────
test('plain bytes', artist_ini_bytes('1024') === 1024);
test('kilobytes', artist_ini_bytes('512K') === 512 * 1024);
test('megabytes', artist_ini_bytes('8M') === 8 * 1024 * 1024);
test('gigabytes', artist_ini_bytes('1G') === 1024 * 1024 * 1024);
test('lowercase suffix', artist_ini_bytes('20m') === 20 * 1024 * 1024);
test('empty means unlimited/unknown', artist_ini_bytes('') === 0);

// ── artist_upload_error ───────────────────────────────────
$ok = ['error' => UPLOAD_ERR_OK, 'size' => 1024, 'name' => 'a.jpg'];
test('small file is accepted', artist_upload_error($ok) === '');

$atLimit = ['error' => UPLOAD_ERR_OK, 'size' => 15 * 1024 * 1024, 'name' => 'a.jpg'];
test('exactly 15 MB is accepted', artist_upload_error($atLimit) === '');

$overLimit = ['error' => UPLOAD_ERR_OK, 'size' => 15 * 1024 * 1024 + 1, 'name' => 'a.jpg'];
test('over 15 MB is too large', artist_upload_error($overLimit) === 'too_large');

test('PHP ini-size error maps to too_large',
    artist_upload_error(['error' => UPLOAD_ERR_INI_SIZE, 'size' => 0]) === 'too_large');
test('form-size error maps to too_large',
    artist_upload_error(['error' => UPLOAD_ERR_FORM_SIZE, 'size' => 0]) === 'too_large');
test('partial upload maps to partial',
    artist_upload_error(['error' => UPLOAD_ERR_PARTIAL]) === 'partial');
test('unknown upload error maps to failed',
    artist_upload_error(['error' => UPLOAD_ERR_CANT_WRITE]) === 'failed');
test('missing file is not an error to report',
    artist_upload_error(['error' => UPLOAD_ERR_NO_FILE]) === '');

echo "\n" . str_repeat('═', 50) . "\n";
echo "  Results: {$passed} passed, {$failed} failed\n";
echo str_repeat('═', 50) . "\n\n";

exit($failed > 0 ? 1 : 0);
