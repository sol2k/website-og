<?php
/**
 * Solace lead relay — forwards website form submissions to the concierge
 * WhatsApp number (+91 96504 70279) via the CallMeBot WhatsApp API.
 *
 * SETUP (one time):
 *  1. From the WhatsApp number +91 96504 70279, send the message
 *     "I allow callmebot to send me messages" to +34 644 48 84 88
 *     (add that number to contacts first).
 *  2. CallMeBot replies with an API key. Paste it below.
 *  3. Done — every form submission arrives in WhatsApp as a message
 *     from your own number.
 */
define('CALLMEBOT_APIKEY', 'PASTE_YOUR_APIKEY_HERE');
define('CONCIERGE_PHONE', '919650470279'); // digits only, country code first

// Only POST, JSON
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) { http_response_code(400); exit; }

$name    = trim(substr((string)($body['name'] ?? ''), 0, 120));
$email   = trim(substr((string)($body['email'] ?? ''), 0, 160));
$phone   = trim(substr((string)($body['phone'] ?? ''), 0, 40));
$month   = trim(substr((string)($body['travel_month'] ?? ''), 0, 80));
$party   = trim(substr((string)($body['party'] ?? ''), 0, 80));
$vibe    = trim(substr((string)($body['vibe'] ?? ''), 0, 120));
$message = trim(substr((string)($body['message'] ?? ''), 0, 600));
$page    = trim(substr((string)($body['_page'] ?? ''), 0, 200));

if ($name === '' || $email === '') { http_response_code(422); exit; }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { http_response_code(422); exit; }

$text = "New Solace journey enquiry\n"
      . "Name: {$name}\n"
      . "Email: {$email}\n"
      . "Phone: " . ($phone !== '' ? $phone : '-') . "\n"
      . "Travel month: " . ($month !== '' ? $month : '-') . "\n"
      . "Travellers: " . ($party !== '' ? $party : '-') . "\n"
      . "Shape of trip: " . ($vibe !== '' ? $vibe : '-') . "\n"
      . ($message !== '' ? "Notes: {$message}\n" : '')
      . ($page !== '' ? "From: {$page}" : '');

if (CALLMEBOT_APIKEY === 'PASTE_YOUR_APIKEY_HERE') { http_response_code(503); exit; }

$url = 'https://api.callmebot.com/whatsapp.php?phone=' . CONCIERGE_PHONE
     . '&text=' . rawurlencode($text)
     . '&apikey=' . rawurlencode(CALLMEBOT_APIKEY);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 12,
    CURLOPT_CONNECTTIMEOUT => 8,
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);

http_response_code(($resp !== false && $code >= 200 && $code < 300) ? 200 : 502);
