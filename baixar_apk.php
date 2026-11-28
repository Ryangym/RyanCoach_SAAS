<?php
/**
 * Download direto do aplicativo Android (RyanCoach.apk).
 * Coloque o arquivo compilado em: downloads/ryan-coach.apk
 */
$apk_path = __DIR__ . '/downloads/ryan-coach.apk';

if (!file_exists($apk_path) || !is_readable($apk_path)) {
    header('Location: app.php?status=aguardando_apk');
    exit;
}

// Limpa buffers de saída para não corromper o arquivo binário
while (ob_get_level() > 0) {
    ob_end_clean();
}

$file_size = filesize($apk_path);

header('Content-Description: File Transfer');
header('Content-Type: application/vnd.android.package-archive');
header('Content-Disposition: attachment; filename="RyanCoach.apk"');
header('Content-Transfer-Encoding: binary');
header('Content-Length: ' . $file_size);
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

readfile($apk_path);
exit;
