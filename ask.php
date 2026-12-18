<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

$config = require __DIR__ . '/chatbot/config.php';

const MAX_RAW_BODY_BYTES = 32768;
const MAX_MESSAGE_CHARS = 500;
const MAX_HISTORY_ITEMS = 10;
const MAX_HISTORY_USER_CHARS = 500;
const MAX_HISTORY_MODEL_CHARS = 2000;
const SESSION_COOLDOWN_SECONDS = 1.2;
const IP_COOLDOWN_SECONDS = 1.2;
const IP_MAX_REQUESTS_PER_MINUTE = 15;
const IP_MAX_REQUESTS_PER_HOUR = 60;

function send_json(int $statusCode, array $payload, array $extraHeaders = []): never
{
	http_response_code($statusCode);
	foreach ($extraHeaders as $name => $value) {
		header($name . ': ' . $value);
	}
	echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	exit;
}

function normalize_text(string $value): string
{
	$value = trim($value);
	return preg_replace('/\s+/u', ' ', $value) ?? $value;
}

function str_length(string $value): int
{
	return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function truncate_text(string $value, int $maxChars): string
{
	if (str_length($value) <= $maxChars) {
		return $value;
	}

	return function_exists('mb_substr')
		? mb_substr($value, 0, $maxChars, 'UTF-8')
		: substr($value, 0, $maxChars);
}

function normalize_host_port(string $host, ?int $port = null): string
{
	$host = strtolower(trim($host));
	if ($host === '127.0.0.1' || $host === '::1' || $host === '[::1]') {
		$host = 'localhost';
	}
	return $port !== null ? $host . ':' . $port : $host;
}

function parse_host_port_from_url(string $url): ?string
{
	$parts = parse_url($url);
	if (!is_array($parts) || empty($parts['host'])) {
		return null;
	}

	$scheme = strtolower((string) ($parts['scheme'] ?? ''));
	if ($scheme !== 'http' && $scheme !== 'https') {
		return null;
	}

	$port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
	return normalize_host_port((string) $parts['host'], $port);
}

function parse_server_host_port(): ?string
{
	$rawHost = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
	$rawHost = trim($rawHost);
	if ($rawHost === '') {
		return null;
	}

	$isHttps = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
	$defaultPort = isset($_SERVER['SERVER_PORT']) ? (int) $_SERVER['SERVER_PORT'] : ($isHttps ? 443 : 80);

	if (str_starts_with($rawHost, '[')) {
		$closing = strpos($rawHost, ']');
		if ($closing === false) {
			return null;
		}
		$host = substr($rawHost, 0, $closing + 1);
		$rest = substr($rawHost, $closing + 1);
		$port = str_starts_with($rest, ':') ? (int) substr($rest, 1) : $defaultPort;
		return normalize_host_port($host, $port);
	}

	$colonPos = strrpos($rawHost, ':');
	if ($colonPos !== false) {
		$host = substr($rawHost, 0, $colonPos);
		$port = (int) substr($rawHost, $colonPos + 1);
		return normalize_host_port($host, $port > 0 ? $port : $defaultPort);
	}

	return normalize_host_port($rawHost, $defaultPort);
}

function is_same_origin_request(): bool
{
	$serverHostPort = parse_server_host_port();
	if ($serverHostPort === null) {
		return true;
	}

	$origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
	if ($origin !== '') {
		$originHostPort = parse_host_port_from_url($origin);
		return $originHostPort !== null && $originHostPort === $serverHostPort;
	}

	$referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
	if ($referer !== '') {
		$refererHostPort = parse_host_port_from_url($referer);
		return $refererHostPort !== null && $refererHostPort === $serverHostPort;
	}

	return true;
}

/**
 * File-based per-IP sliding-window rate limiter paired with PHP session cooldown.
 *
 * Limitations:
 * - Stores state in local temp files (sys_get_temp_dir()), so limits apply per server
 *   instance rather than across multiple load-balanced hosts.
 * - Uses REMOTE_ADDR without trusting spoofable forwarding headers, so users behind a
 *   shared NAT/CGNAT IP share the per-IP quota.
 */
function check_ip_rate_limit(string $clientIp, float $now): array
{
	$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'portfolio_chatbot_rl';
	if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
		return ['allowed' => true, 'retry_after' => 0];
	}

	$file = $dir . DIRECTORY_SEPARATOR . hash('sha256', $clientIp) . '.json';
	$fp = @fopen($file, 'c+');
	if ($fp === false) {
		return ['allowed' => true, 'retry_after' => 0];
	}

	$allowed = true;
	$retryAfter = 0;

	if (flock($fp, LOCK_EX)) {
		$contents = stream_get_contents($fp);
		$timestamps = [];
		if (is_string($contents) && $contents !== '') {
			$decoded = json_decode($contents, true);
			if (is_array($decoded)) {
				foreach ($decoded as $ts) {
					$val = (float) $ts;
					if (($now - $val) < 3600.0) {
						$timestamps[] = $val;
					}
				}
			}
		}

		$lastTs = $timestamps !== [] ? max($timestamps) : 0.0;
		$minuteCount = 0;
		foreach ($timestamps as $ts) {
			if (($now - $ts) < 60.0) {
				$minuteCount++;
			}
		}

		if ($lastTs > 0.0 && ($now - $lastTs) < IP_COOLDOWN_SECONDS) {
			$allowed = false;
			$retryAfter = max(1, (int) ceil(IP_COOLDOWN_SECONDS - ($now - $lastTs)));
		} elseif ($minuteCount >= IP_MAX_REQUESTS_PER_MINUTE) {
			$allowed = false;
			$retryAfter = 60;
		} elseif (count($timestamps) >= IP_MAX_REQUESTS_PER_HOUR) {
			$allowed = false;
			$retryAfter = 300;
		} else {
			$timestamps[] = $now;
			ftruncate($fp, 0);
			rewind($fp);
			fwrite($fp, json_encode(array_values($timestamps)));
			fflush($fp);
		}

		flock($fp, LOCK_UN);
	}

	fclose($fp);
	return ['allowed' => $allowed, 'retry_after' => $retryAfter];
}

function sanitize_log_text(string $value): string
{
	return preg_replace('/([?&]key=)[^&\s\'"]+/i', '$1[REDACTED]', $value) ?? $value;
}

function request_gemini(string $apiKey, string $model, array $payload): array
{
	$endpoint = sprintf(
		'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
		rawurlencode($model),
		rawurlencode($apiKey)
	);

	$ch = curl_init($endpoint);
	if ($ch === false) {
		return [
			'ok' => false,
			'status' => 500,
			'curl_errno' => 0,
			'body' => null,
			'error' => 'Failed to initialize cURL.',
		];
	}

	$jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($jsonPayload === false) {
		curl_close($ch);
		return [
			'ok' => false,
			'status' => 500,
			'curl_errno' => 0,
			'body' => null,
			'error' => 'Failed to encode Gemini request.',
		];
	}

	curl_setopt_array($ch, [
		CURLOPT_POST => true,
		CURLOPT_POSTFIELDS => $jsonPayload,
		CURLOPT_HTTPHEADER => [
			'Content-Type: application/json',
		],
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_CONNECTTIMEOUT => 8,
		CURLOPT_TIMEOUT => 20,
		CURLOPT_SSL_VERIFYPEER => true,
		CURLOPT_SSL_VERIFYHOST => 2,
	]);

	$body = curl_exec($ch);
	$curlErrno = curl_errno($ch);
	$curlError = sanitize_log_text(curl_error($ch));
	$statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);

	if ($body === false) {
		$isTimeout = $curlErrno === CURLE_OPERATION_TIMEDOUT;
		return [
			'ok' => false,
			'status' => $isTimeout ? 504 : 502,
			'curl_errno' => $curlErrno,
			'body' => null,
			'error' => $curlError !== '' ? $curlError : 'Failed to contact Gemini API.',
		];
	}

	return [
		'ok' => $statusCode >= 200 && $statusCode < 300,
		'status' => $statusCode,
		'curl_errno' => $curlErrno,
		'body' => $body,
		'error' => null,
	];
}

function classify_gemini_failure(array $geminiResult): array
{
	$status = (int) ($geminiResult['status'] ?? 502);
	$curlErrno = (int) ($geminiResult['curl_errno'] ?? 0);
	$detail = (string) ($geminiResult['error'] ?? '');
	$apiStatus = '';

	if (is_string($geminiResult['body'] ?? null) && $geminiResult['body'] !== '') {
		$decodedError = json_decode($geminiResult['body'], true);
		if (is_array($decodedError) && isset($decodedError['error']) && is_array($decodedError['error'])) {
			if (isset($decodedError['error']['message'])) {
				$detail = (string) $decodedError['error']['message'];
			}
			if (isset($decodedError['error']['status'])) {
				$apiStatus = (string) $decodedError['error']['status'];
			}
		}
	}

	$detail = sanitize_log_text($detail);

	if ($curlErrno === CURLE_OPERATION_TIMEDOUT) {
		return [
			'http_status' => 504,
			'category' => 'network_timeout',
			'log' => sprintf('[portfolio-chatbot] Gemini network timeout (curl_errno %d): %s', $curlErrno, $detail),
			'client_error' => 'The AI service timed out while waiting for a response. Please try again.',
			'headers' => [],
		];
	}

	if ($curlErrno > 0) {
		return [
			'http_status' => 502,
			'category' => 'network_error',
			'log' => sprintf('[portfolio-chatbot] Gemini transport error (curl_errno %d): %s', $curlErrno, $detail),
			'client_error' => 'Unable to reach the AI service right now. Please try again later.',
			'headers' => [],
		];
	}

	$isInvalidKey = $status === 401
		|| $status === 403
		|| ($status === 400 && (stripos($detail, 'API key') !== false || stripos($apiStatus, 'PERMISSION_DENIED') !== false));

	if ($isInvalidKey) {
		return [
			'http_status' => 502,
			'category' => 'invalid_api_key',
			'log' => sprintf('[portfolio-chatbot] Gemini authentication/authorization error (status %d): %s', $status, $detail),
			'client_error' => 'AI service authentication failed. Please verify the server Gemini API key.',
			'headers' => [],
		];
	}

	if ($status === 429) {
		return [
			'http_status' => 429,
			'category' => 'quota_limit',
			'log' => sprintf('[portfolio-chatbot] Gemini quota/rate limit (status 429): %s', $detail),
			'client_error' => 'The AI assistant is receiving too many requests right now. Please try again shortly.',
			'headers' => ['Retry-After' => '30'],
		];
	}

	if ($status === 503) {
		return [
			'http_status' => 503,
			'category' => 'model_unavailable',
			'log' => sprintf('[portfolio-chatbot] Gemini model unavailable (status 503): %s', $detail),
			'client_error' => 'The AI model is currently experiencing high demand. Please try again in a moment.',
			'headers' => ['Retry-After' => '15'],
		];
	}

	return [
		'http_status' => 502,
		'category' => 'model_or_api_error',
		'log' => sprintf('[portfolio-chatbot] Gemini model/API error (status %d): %s', $status, $detail),
		'client_error' => 'The AI model request could not be completed. Please try again later.',
		'headers' => [],
	];
}

function extract_reply(array $responseData): string
{
	$parts = $responseData['candidates'][0]['content']['parts'] ?? [];
	if (!is_array($parts)) {
		return '';
	}

	$reply = '';
	foreach ($parts as $part) {
		if (is_array($part) && isset($part['text'])) {
			$reply .= (string) $part['text'];
		}
	}

	return trim($reply);
}

function format_reply_for_display(string $reply): string
{
	$reply = trim($reply);
	if ($reply === '') {
		return $reply;
	}

	$blocks = preg_split('/\r\n\s*\r\n|\r\s*\r|\n\s*\n/u', $reply) ?: [$reply];
	$formattedBlocks = [];

	foreach ($blocks as $block) {
		$lines = preg_split('/\r\n|\r|\n/u', trim($block)) ?: [];
		$preparedLines = [];
		$hasBullets = false;

		foreach ($lines as $line) {
			$line = trim($line);
			if ($line === '') {
				continue;
			}

			if (preg_match('/^(?:[-*•]|\d+\.)\s+(.+)$/u', $line, $m)) {
				$hasBullets = true;
				$item = preg_replace('/\s+/u', ' ', trim($m[1])) ?? trim($m[1]);
				$preparedLines[] = '- ' . $item;
			} else {
				$line = preg_replace('/\s+/u', ' ', $line) ?? $line;
				$preparedLines[] = $line;
			}
		}

		if ($preparedLines !== []) {
			if ($hasBullets) {
				$formattedBlocks[] = implode("\n", $preparedLines);
			} else {
				$paragraph = implode(' ', $preparedLines);
				$paragraph = preg_replace('/\s+([,.;:])/u', '$1', $paragraph) ?? $paragraph;
				$formattedBlocks[] = trim($paragraph);
			}
		}
	}

	return implode("\n\n", $formattedBlocks);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	send_json(405, [
		'success' => false,
		'error' => 'Method not allowed.',
	], ['Allow' => 'POST']);
}

if (!is_same_origin_request()) {
	send_json(403, [
		'success' => false,
		'error' => 'Cross-origin requests are not allowed.',
	]);
}

$contentType = strtolower(trim((string) ($_SERVER['CONTENT_TYPE'] ?? '')));
if ($contentType !== '' && !str_contains($contentType, 'application/json')) {
	send_json(415, [
		'success' => false,
		'error' => 'Unsupported media type. Expected application/json.',
	]);
}

$rawInput = file_get_contents('php://input', false, null, 0, MAX_RAW_BODY_BYTES + 1);
if ($rawInput === false || trim($rawInput) === '') {
	send_json(400, [
		'success' => false,
		'error' => 'Empty request body.',
	]);
}

if (strlen($rawInput) > MAX_RAW_BODY_BYTES) {
	send_json(413, [
		'success' => false,
		'error' => 'Request payload is too large.',
	]);
}

$requestData = json_decode($rawInput, true);
if (!is_array($requestData)) {
	send_json(400, [
		'success' => false,
		'error' => 'Invalid JSON payload.',
	]);
}

$message = normalize_text((string) ($requestData['message'] ?? ''));
if ($message === '') {
	send_json(422, [
		'success' => false,
		'error' => 'Message cannot be empty.',
	]);
}

if (str_length($message) > MAX_MESSAGE_CHARS) {
	send_json(422, [
		'success' => false,
		'error' => 'Message is too long. Maximum ' . MAX_MESSAGE_CHARS . ' characters.',
	]);
}

if (!is_array($config)) {
	send_json(500, [
		'success' => false,
		'error' => 'Chatbot configuration is missing.',
	]);
}

$apiKey = trim((string) ($config['gemini_api_key'] ?? ''));
if ($apiKey === '' || $apiKey === 'PASTE_YOUR_GEMINI_API_KEY_HERE') {
	send_json(500, [
		'success' => false,
		'error' => 'Gemini API key is not configured. Add it in chatbot/secrets.php or set the GEMINI_API_KEY environment variable.',
	]);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}

$now = microtime(true);
$lastRequest = isset($_SESSION['chatbot_last_request']) ? (float) $_SESSION['chatbot_last_request'] : 0.0;
if ($lastRequest > 0.0 && ($now - $lastRequest) < SESSION_COOLDOWN_SECONDS) {
	send_json(429, [
		'success' => false,
		'error' => 'Please wait a moment before sending another message.',
	], ['Retry-After' => '2']);
}

$clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$ipLimit = check_ip_rate_limit($clientIp, $now);
if (!$ipLimit['allowed']) {
	send_json(429, [
		'success' => false,
		'error' => 'Too many requests. Please wait a moment and try again.',
	], ['Retry-After' => (string) $ipLimit['retry_after']]);
}

$_SESSION['chatbot_last_request'] = $now;

$history = [];
if (isset($requestData['history']) && is_array($requestData['history'])) {
	$history = array_slice($requestData['history'], -MAX_HISTORY_ITEMS);
}

$contents = [];
foreach ($history as $entry) {
	if (!is_array($entry)) {
		continue;
	}

	$role = (string) ($entry['role'] ?? '');
	if ($role !== 'user' && $role !== 'model') {
		continue;
	}

	$text = normalize_text((string) ($entry['text'] ?? ''));
	if ($text === '') {
		continue;
	}

	$maxEntryChars = $role === 'user' ? MAX_HISTORY_USER_CHARS : MAX_HISTORY_MODEL_CHARS;
	$contents[] = [
		'role' => $role,
		'parts' => [
			['text' => truncate_text($text, $maxEntryChars)],
		],
	];
}

$contents[] = [
	'role' => 'user',
	'parts' => [
		['text' => $message],
	],
];

$payload = [
	'systemInstruction' => [
		'parts' => [
			['text' => (string) ($config['system_prompt'] ?? '')],
		],
	],
	'contents' => $contents,
	'generationConfig' => [
		'temperature' => (float) ($config['temperature'] ?? 0.3),
		'maxOutputTokens' => (int) ($config['max_output_tokens'] ?? 1200),
	],
];

$geminiResult = request_gemini($apiKey, (string) ($config['model'] ?? 'gemini-flash-latest'), $payload);
if (!$geminiResult['ok']) {
	$failure = classify_gemini_failure($geminiResult);
	error_log($failure['log']);

	send_json($failure['http_status'], [
		'success' => false,
		'error' => $failure['client_error'],
	], $failure['headers']);
}

$decodedResponse = json_decode((string) $geminiResult['body'], true);
if (!is_array($decodedResponse)) {
	error_log('[portfolio-chatbot] Gemini returned non-JSON body.');
	send_json(502, [
		'success' => false,
		'error' => 'The AI assistant returned an unexpected response. Please try again.',
	]);
}

$reply = extract_reply($decodedResponse);
$reply = format_reply_for_display($reply);
if ($reply === '') {
	send_json(502, [
		'success' => false,
		'error' => 'The AI assistant returned an empty response. Please try again.',
	]);
}

send_json(200, [
	'success' => true,
	'response' => $reply,
]);
