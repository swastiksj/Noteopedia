<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$noteId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($noteId === false || $noteId === null) {
    http_response_code(400);
    exit('Invalid PDF ID.');
}

try {
    $statement = database()->prepare('SELECT title, pdf_data FROM note WHERE id = :id');
    $statement->bindValue(':id', $noteId, PDO::PARAM_INT);
    $statement->execute();
    $note = $statement->fetch();
} catch (Throwable $error) {
    error_log('PDF download database error: ' . $error->getMessage());
    http_response_code(500);
    exit('PDF download is temporarily unavailable.');
}

if (!$note || $note['pdf_data'] === null) {
    http_response_code(404);
    exit('PDF not found.');
}

$safeTitle = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string) $note['title']);
$safeTitle = trim($safeTitle, '._-') ?: 'note';

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $safeTitle . '.pdf"; filename*=UTF-8\'\'' . rawurlencode((string) $note['title'] . '.pdf'));
header('Content-Length: ' . strlen($note['pdf_data']));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
echo $note['pdf_data'];
