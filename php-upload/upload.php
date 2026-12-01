<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function respond(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['error' => 'POST required.']);
}

$secret = getenv('UPLOAD_SIGNING_SECRET') ?: '';
$token = $_POST['upload_token'] ?? '';
if (!is_string($token)) {
    respond(403, ['error' => 'Upload authorization is invalid.']);
}
$tokenParts = explode('.', $token, 2);
if ($secret === '' || count($tokenParts) !== 2) {
    respond(403, ['error' => 'Upload authorization is invalid.']);
}

[$encodedClaims, $providedSignature] = $tokenParts;
$expectedSignature = hash_hmac('sha256', $encodedClaims, $secret);
if (!hash_equals($expectedSignature, $providedSignature)) {
    respond(403, ['error' => 'Upload authorization is invalid.']);
}

$claimsJson = base64_decode(
    strtr($encodedClaims, '-_', '+/') . str_repeat('=', (4 - strlen($encodedClaims) % 4) % 4),
    true
);
$claims = $claimsJson === false ? null : json_decode($claimsJson, true);
$fields = [
    $_POST['title'] ?? null,
    $_POST['subject'] ?? null,
    $_POST['level'] ?? null,
    $_POST['type'] ?? null,
];
if (count(array_filter($fields, 'is_string')) !== count($fields)) {
    respond(400, ['error' => 'One or more note fields are invalid.']);
}
[$title, $subject, $level, $type] = array_map('trim', $fields);

if (
    !is_array($claims)
    || !isset($claims['exp'], $claims['nonce'], $claims['title'], $claims['subject'], $claims['level'], $claims['type'])
    || !is_int($claims['exp'])
    || !is_string($claims['nonce'])
    || $claims['nonce'] === ''
    || strlen($claims['nonce']) > 64
    || $claims['exp'] < time()
    || $claims['exp'] > time() + 300
    || !hash_equals((string) $claims['title'], $title)
    || !hash_equals((string) $claims['subject'], $subject)
    || !hash_equals((string) $claims['level'], $level)
    || !hash_equals((string) $claims['type'], $type)
) {
    respond(403, ['error' => 'Upload authorization has expired or does not match the form.']);
}

$upload = $_FILES['pdf'] ?? null;
if (
    !is_array($upload)
    || $upload['error'] !== UPLOAD_ERR_OK
    || !is_uploaded_file($upload['tmp_name'])
    || $upload['size'] > 50 * 1024 * 1024
) {
    respond(400, ['error' => 'A PDF file smaller than 50 MB is required.']);
}

$pdfData = file_get_contents($upload['tmp_name']);
if ($pdfData === false || !str_starts_with($pdfData, '%PDF-')) {
    respond(400, ['error' => 'The uploaded file is not a valid PDF.']);
}

if (
    $title === ''
    || $subject === ''
    || strlen($title) > 600
    || strlen($subject) > 600
    || strlen($level) > 400
    || strlen($type) > 400
) {
    respond(400, ['error' => 'One or more note fields are invalid.']);
}

try {
    $pdo = database();
    $pdo->beginTransaction();
    $pdo->exec('DELETE FROM pdf_upload_nonces WHERE created_at < UTC_TIMESTAMP() - INTERVAL 1 DAY');
    $nonceStatement = $pdo->prepare(
        'INSERT INTO pdf_upload_nonces (nonce, created_at) VALUES (:nonce, UTC_TIMESTAMP())'
    );
    $nonceStatement->execute(['nonce' => $claims['nonce']]);

    $statement = $pdo->prepare(
        'INSERT INTO note (title, subject, file_url, pdf_data, level, type, download_count, created_at)
         VALUES (:title, :subject, \'\', :pdf_data, :level, :type, 0, UTC_TIMESTAMP())'
    );
    $statement->bindValue(':title', $title);
    $statement->bindValue(':subject', $subject);
    $statement->bindValue(':pdf_data', $pdfData, PDO::PARAM_LOB);
    $statement->bindValue(':level', $level);
    $statement->bindValue(':type', $type);
    $statement->execute();
    $pdo->commit();

    respond(201, ['id' => (int) $pdo->lastInsertId()]);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($error instanceof PDOException && ($error->errorInfo[0] ?? null) === '23000') {
        respond(403, ['error' => 'This upload authorization has already been used.']);
    }
    error_log('PDF upload database error: ' . $error->getMessage());
    respond(500, ['error' => 'The PDF could not be saved.']);
}
