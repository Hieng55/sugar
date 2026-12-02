<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
if ($origin !== '') {
    $originHost = parse_url($origin, PHP_URL_HOST);
    if (!is_string($originHost) || strcasecmp($originHost, $host) !== 0) {
        respond(403, ['ok' => false, 'message' => 'Invalid request origin.']);
    }
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    respond(400, ['ok' => false, 'message' => 'Invalid request body.']);
}

if (!empty($data['website'])) {
    respond(200, ['ok' => true]);
}

$firstName = trim((string)($data['firstName'] ?? ''));
$lastName = trim((string)($data['lastName'] ?? ''));
$email = trim((string)($data['email'] ?? ''));
$phone = trim((string)($data['phone'] ?? ''));
$purchaseDate = trim((string)($data['purchaseDate'] ?? ''));
$amount = filter_var($data['amount'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 500]
]);
if ($amount === false) {
    respond(422, ['ok' => false, 'message' => 'Please enter a whole-dollar gift card amount from $1 to $500.']);
}

function promotionalBonus(int $amount): int
{
    if ($amount >= 500) return 80;
    if ($amount >= 400) return 60;
    if ($amount >= 300) return 40;
    if ($amount >= 200) return 20;
    if ($amount >= 100) return 10;
    return 0;
}

if ($firstName === '' || $lastName === '' ||
    strlen($firstName) > 80 || strlen($lastName) > 80) {
    respond(422, ['ok' => false, 'message' => 'Please complete the name fields.']);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
    respond(422, ['ok' => false, 'message' => 'Please enter a valid email address.']);
}

if (!preg_match('/^\([0-9]{3}\) [0-9]{3}-[0-9]{4}$/', $phone)) {
    respond(422, ['ok' => false, 'message' => 'Please enter a valid 10-digit US phone number.']);
}

$date = DateTimeImmutable::createFromFormat('!Y-m-d', $purchaseDate);
$dateValid = $date && $date->format('Y-m-d') === $purchaseDate;
if (!$dateValid) {
    respond(422, ['ok' => false, 'message' => 'Please choose a valid purchase date.']);
}

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR .
    'sugar-gift-' . hash('sha256', $ip) . '.lock';
$now = time();
$lastRequest = is_file($rateFile) ? (int)file_get_contents($rateFile) : 0;
if ($lastRequest > 0 && ($now - $lastRequest) < 10) {
    respond(429, ['ok' => false, 'message' => 'Please wait a few seconds before sending again.']);
}
@file_put_contents($rateFile, (string)$now, LOCK_EX);

$token = (string)(getenv('TELEGRAM_BOT_TOKEN') ?: '');
$chatId = (string)(getenv('TELEGRAM_CHAT_ID') ?: '');
$configPath = dirname((string)($_SERVER['DOCUMENT_ROOT'] ?? __DIR__)) . DIRECTORY_SEPARATOR .
    'telegram-gift-card.php';

if (is_file($configPath)) {
    $privateConfig = require $configPath;
    if (is_array($privateConfig)) {
        $token = (string)($privateConfig['bot_token'] ?? $token);
        $chatId = (string)($privateConfig['chat_id'] ?? $chatId);
    }
}

if ($token === '' || $chatId === '') {
    respond(503, ['ok' => false, 'message' => 'Telegram notifications are not configured yet.']);
}

$qualifiesForBonus = $purchaseDate >= '2026-12-01' && $purchaseDate <= '2026-12-31';
$promotionalBonus = promotionalBonus($amount);
$hasPromotionalBonus = $qualifiesForBonus && $promotionalBonus > 0;
$bonus = $hasPromotionalBonus ? $promotionalBonus : 0;
$total = $amount + $bonus;
$message = implode("\n", [
    "🎁 NEW GIFT CARD REQUEST",
    "",
    "Purchase: \$$amount",
    $hasPromotionalBonus
        ? "December bonus: \$$bonus"
        : ($qualifiesForBonus
            ? "December bonus: \$0 (not offered for \$$amount gift cards)"
            : "December bonus: \$0 (outside promotion period)"),
    "Gift card value: \$$total",
    "Buyer: $firstName $lastName",
    "Email: $email",
    "Phone: $phone",
    "Preferred date: " . $date->format('M j, Y'),
    "",
    "Gift cards never expire."
]);

$telegramUrl = 'https://api.telegram.org/bot' . $token . '/sendMessage';
$telegramPayload = http_build_query([
    'chat_id' => $chatId,
    'text' => $message,
    'disable_web_page_preview' => 'true'
]);

$responseBody = false;
$httpCode = 0;

if (function_exists('curl_init')) {
    $curl = curl_init($telegramUrl);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $telegramPayload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded']
    ]);
    $responseBody = curl_exec($curl);
    $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
} else {
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => $telegramPayload,
        'timeout' => 12,
        'ignore_errors' => true
    ]]);
    $responseBody = @file_get_contents($telegramUrl, false, $context);
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $match)) {
        $httpCode = (int)$match[1];
    }
}

$telegramResult = is_string($responseBody) ? json_decode($responseBody, true) : null;
if ($httpCode < 200 || $httpCode >= 300 || !is_array($telegramResult) || empty($telegramResult['ok'])) {
    error_log('Sugar Nails Telegram request failed with HTTP status ' . $httpCode);
    respond(502, ['ok' => false, 'message' => 'The salon could not be notified. Please try again or call (864) 765-1883.']);
}

respond(200, ['ok' => true, 'message' => 'Request sent. Sugar Nails will contact you to complete payment.']);

