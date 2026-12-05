<?php
declare(strict_types=1);
$id = (int)($_GET['id'] ?? 0);
$type = (($_GET['type'] ?? '') === 'download') ? 'download' : 'view';
$json = (($_GET['json'] ?? '') === '1');
$respond = function (bool $ok, string $msg = '') use ($json): void {
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!$ok) {
        http_response_code(404);
        echo 'Dokumen tidak ditemukan.';
        exit;
    }
};
if ($id <= 0) $respond(false, 'Dokumen tidak ditemukan.');
try { $db->exec("ALTER TABLE downloads ADD COLUMN view_count INT UNSIGNED DEFAULT 0 AFTER download_count"); } catch (Throwable) {}
try {
    $st = $db->prepare("SELECT * FROM downloads WHERE id=? AND is_active=1 LIMIT 1");
    $st->execute([$id]);
    $doc = $st->fetch();
} catch (Throwable) {
    $doc = null;
}
if (!$doc) $respond(false, 'Dokumen tidak ditemukan.');
$col = $type === 'download' ? 'download_count' : 'view_count';
try { $db->prepare("UPDATE downloads SET `$col`=`$col`+1 WHERE id=?")->execute([$id]); } catch (Throwable) {}
if ($json) $respond(true);
$target = $doc['doc_type'] === 'link'
    ? trim((string)($doc['file_url'] ?? ''))
    : Helper::url('assets/uploads/' . ltrim((string)($doc['filename'] ?? ''), '/'));
if ($target === '' || preg_match('/[\r\n]/', $target)) $respond(false, 'Tautan tidak valid.');
header('Location: ' . $target, true, 302);
exit;
