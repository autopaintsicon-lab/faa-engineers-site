<?php
/**
 * FAA Engineers — website enquiry form handler.
 * Receives the "Start a project" form (with attachments) and emails it to the office.
 * Responds with JSON so the page can stay put and show a thank-you message.
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function reply(bool $ok, string $message, int $status = 200): void {
    http_response_code($status);
    echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    reply(false, 'Method not allowed.', 405);
}

// ── Configuration ────────────────────────────────────────────────────────────
$TO         = 'faisal@faaengineers.com.au';
$FROM       = 'FAA Engineers Website <no-reply@faaengineers.com.au>';
$MAX_FILES  = 5;
$MAX_EACH   = 10 * 1024 * 1024;   // 10 MB per file
$MAX_TOTAL  = 20 * 1024 * 1024;   // 20 MB per submission
$ALLOWED    = ['pdf', 'jpg', 'jpeg', 'png', 'heic', 'dwg', 'dxf'];

// Honeypot: bots fill this hidden field, humans don't.
if (trim((string)($_POST['website'] ?? '')) !== '') {
    reply(true, 'Thanks — your enquiry has been sent.');
}

// ── Simple per-IP rate limit (20 per hour) ───────────────────────────────────
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$limitFile = sys_get_temp_dir() . '/faa_enq_v2_' . md5($ip);
$now = time();
$hits = [];
if (is_file($limitFile)) {
    $raw = @file_get_contents($limitFile);
    if ($raw) { $hits = array_filter(array_map('intval', explode(',', $raw)), fn($t) => $t > $now - 3600); }
}
if (count($hits) >= 20) {
    reply(false, 'Too many enquiries have been sent from this connection. Please try again later or email us directly.', 429);
}

// ── Collect and validate fields ─────────────────────────────────────────────
$name    = trim((string)($_POST['name'] ?? ''));
$phone   = trim((string)($_POST['phone'] ?? ''));
$email   = trim((string)($_POST['email'] ?? ''));
$type    = trim((string)($_POST['type'] ?? 'General enquiry'));
$message = trim((string)($_POST['message'] ?? ''));

if ($name === '')                                  reply(false, 'Please add your name.', 422);
if ($phone === '' && $email === '')                reply(false, 'Please add a phone number or an email address.', 422);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) reply(false, 'That email address does not look right — please check it.', 422);
if ($message === '')                               reply(false, 'Please add a few details about the project.', 422);

// Collapse newlines / control chars in header-bound values.
$clean = fn(string $s): string => trim(preg_replace('/[\r\n\t]+/', ' ', strip_tags($s)) ?? '');
$name  = $clean($name);
$phone = $clean($phone);
$email = $clean($email);
$type  = $clean($type);

// ── Files ────────────────────────────────────────────────────────────────────
$files = [];
$total = 0;
// A single file arrives with scalar fields; normalise to the multi-file array shape.
if (!empty($_FILES['files']) && isset($_FILES['files']['name']) && !is_array($_FILES['files']['name'])) {
    $f = $_FILES['files'];
    $_FILES['files'] = [
        'name'     => [$f['name']],
        'type'     => [$f['type']],
        'tmp_name' => [$f['tmp_name']],
        'error'    => [$f['error']],
        'size'     => [$f['size']],
    ];
}
if (!empty($_FILES['files']) && is_array($_FILES['files']['name'])) {
    $n = count($_FILES['files']['name']);
    if ($n > $MAX_FILES) reply(false, "Please attach up to {$MAX_FILES} files at a time.", 422);
    for ($i = 0; $i < $n; $i++) {
        $err = $_FILES['files']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_NO_FILE) continue;
        if ($err !== UPLOAD_ERR_OK) {
            reply(false, 'One of the files could not be uploaded (it may be too large). Please try again.', 422);
        }
        $orig = (string)$_FILES['files']['name'][$i];
        $tmp  = (string)$_FILES['files']['tmp_name'][$i];
        $size = (int)$_FILES['files']['size'][$i];
        $ext  = strtolower((string)pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, $ALLOWED, true)) {
            reply(false, "Attachments must be PDF, image (JPG, PNG, HEIC), DWG or DXF files. \"{$orig}\" can't be accepted.", 422);
        }
        if ($size <= 0 || $size > $MAX_EACH) {
            reply(false, "\"{$orig}\" is too large — the limit is 10 MB per file.", 422);
        }
        $total += $size;
        if ($total > $MAX_TOTAL) {
            reply(false, 'The total attachments are too large — the limit is 20 MB per enquiry.', 422);
        }
        if (!is_uploaded_file($tmp)) {
            reply(false, 'One of the files could not be uploaded. Please try again.', 422);
        }
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename($orig));
        $files[] = ['name' => $safe ?: "attachment.{$ext}", 'tmp' => $tmp, 'size' => $size, 'type' => (string)($_FILES['files']['type'][$i] ?? 'application/octet-stream')];
    }
}

// ── Build the MIME email ─────────────────────────────────────────────────────
$boundary = 'faa_' . bin2hex(random_bytes(12));
$subject  = 'Project enquiry — ' . $type . ' — ' . $name;
$subject  = '=?UTF-8?B?' . base64_encode($subject) . '?=';

$plain = '';
$plain .= "New enquiry from the FAA Engineers website\n";
$plain .= str_repeat('=', 48) . "\n\n";
$plain .= "Name:         {$name}\n";
$plain .= "Phone:        " . ($phone !== '' ? $phone : '—') . "\n";
$plain .= "Email:        " . ($email !== '' ? $email : '—') . "\n";
$plain .= "Project type: {$type}\n";
$plain .= "\nProject details:\n{$message}\n\n";
$plain .= count($files) ? 'Attachments: ' . implode(', ', array_column($files, 'name')) . "\n" : "Attachments: none\n";
$plain .= "\nSent: " . date('D j M Y, g:ia T') . "\n";

$headers  = [];
$headers[] = 'From: ' . $FROM;
if ($email !== '') $headers[] = 'Reply-To: ' . $email;
$headers[] = 'MIME-Version: 1.0';
$headers[] = 'X-Mailer: FAA-Engineers-Website';
$headers[] = 'Content-Type: multipart/mixed; boundary="' . $boundary . '"';

$body  = "--{$boundary}\r\n";
$body .= "Content-Type: text/plain; charset=UTF-8\r\n";
$body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
$body .= $plain . "\r\n";

foreach ($files as $f) {
    $chunked = chunk_split(base64_encode((string)file_get_contents($f['tmp'])));
    $body .= "--{$boundary}\r\n";
    $body .= 'Content-Type: ' . $f['type'] . '; name="' . $f['name'] . "\"\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n";
    $body .= 'Content-Disposition: attachment; filename="' . $f['name'] . "\"\r\n\r\n";
    $body .= $chunked . "\r\n";
}
$body .= "--{$boundary}--\r\n";

$sent = @mail($TO, $subject, $body, implode("\r\n", $headers), '-f no-reply@faaengineers.com.au');

if (!$sent) {
    reply(false, 'Sorry — the enquiry could not be sent just now. Please email faisal@faaengineers.com.au or call 0413 175 451.', 500);
}

// Record this hit for the rate limiter.
$hits[] = $now;
@file_put_contents($limitFile, implode(',', $hits), LOCK_EX);

reply(true, 'Thanks — your enquiry has been sent. We will get back to you shortly.');
