<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Api-Key, Secret-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$phone = $_GET['phone'] ?? '01924543115';

function loadEnv($path) {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (!array_key_exists($key, $_ENV) && !getenv($key)) {
            putenv("$key=$value");
        }
    }
}

loadEnv(__DIR__ . '/.env');

define('STEADFAST_SESSION_COOKIE', getenv('STEADFAST_COOKIE') ?: '');
define('STEADFAST_CSRF', getenv('STEADFAST_CSRF') ?: '');
define('STEADFAST_API_KEY', getenv('STEADFAST_API_KEY') ?: '');
define('STEADFAST_SECRET_KEY', getenv('STEADFAST_SECRET_KEY') ?: '');
define('REDX_API_KEY', getenv('REDX_API_KEY') ?: '');
define('REDX_ACCESS_TOKEN', getenv('REDX_ACCESS_TOKEN') ?: '');
define('REDX_COOKIE', getenv('REDX_COOKIE') ?: '');

define('STEADFAST_BASE_URL', 'https://steadfast.com.bd');
define('STEADFAST_API_URL', 'https://portal.packzy.com/api/v1');
define('STEADFAST_STATUS_URL', 'https://portal.packzy.com/api/v1');
define('REDX_BASE_URL', 'https://openapi.redx.com.bd/v1.0.0-beta');
define('REDX_ADMIN_URL', 'https://redx.com.bd/api/redx_se/admin');

function getSteadfastData($phone) {
    $url = STEADFAST_BASE_URL . '/user/consignment/getbyphone/' . $phone;
    
    $ch = curl_init();
    
    $headers = [
        'Accept: application/json, text/plain, */*',
        'Content-Type: application/json',
        'Api-Key: ' . STEADFAST_API_KEY,
        'Secret-Key: ' . STEADFAST_SECRET_KEY,
        'X-Requested-With: XMLHttpRequest'
    ];
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error || $httpCode !== 200) {
        return ['error' => $error ?: 'HTTP ' . $httpCode, 'success' => false, 'raw' => $response];
    }
    
    return json_decode($response, true);
}

function getSteadfastStats($phone) {
    $url = STEADFAST_BASE_URL . '/user/consignment/getbyphone/' . $phone;
    
    $ch = curl_init();
    
    $xsrfToken = 'eyJpdiI6ImcwUlFiek5QUjBNZC9DUFNSOW5rSWc9PSIsInZhbHVlIjoiMnowQUloTFF6blR3NXFCV0tHNUNZWWZjbzRKSWhNNG9raGVaZjVQTDk4VW4vOEhCV1RxdnUydy8yM2h4N0o2dGdGc2hiRU5ZaHlzUTc3ODV5VmFrSXVKUFNhRExQc0ZZUXhxSCtoNTlUVkFXWUo2cExqYm1Bdzg0M2tXczdIV0EiLCJtYWMiOiI3ODNlOTI4ZWMwNGQ1NTI1ODU5NmI2ODRhYzM3MzJmMzc5ZDUzZjc4MzU4M2YyMDU0NzdjNDI1NjM2ODc3ZDJiIiwidGFnIjoiIn0%3D';
    
    $headers = [
        'Accept: application/json, text/plain, */*',
        'Accept-Language: en-US,en;q=0.9',
        'Referer: https://steadfast.com.bd/user/add-parcel/regular',
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36',
        'X-Requested-With: XMLHttpRequest',
        'x-csrf-token: ' . STEADFAST_CSRF,
        'x-xsrf-token: ' . $xsrfToken,
        'Cookie: ' . STEADFAST_SESSION_COOKIE
    ];
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    $delivered = 0;
    $cancelled = 0;
    $pending = 0;
    $inTransit = 0;
    
    if ($error || $httpCode !== 200) {
        return [
            'delivered' => $delivered,
            'cancelled' => $cancelled,
            'pending' => $pending,
            'in_transit' => $inTransit,
            'total' => 0,
            'error' => $error ?: 'HTTP ' . $httpCode,
            'raw_response' => $response
        ];
    }
    
    $data = json_decode($response, true);
    
    $delivered = (int)($data['total_delivered'] ?? 0);
    $cancelled = (int)($data['total_cancelled'] ?? 0);
    $pending = (int)($data['total_pending'] ?? 0);
    $inTransit = (int)($data['total_in_transit'] ?? 0);
    $total = $delivered + $cancelled + $pending + $inTransit;
    
    return [
        'delivered' => $delivered,
        'cancelled' => $cancelled,
        'pending' => $pending,
        'in_transit' => $inTransit,
        'total' => $total,
        'raw_response' => $response
    ];
}

function getRedxData($phone) {
    $phoneWithCode = '88' . $phone;
    $url = REDX_BASE_URL . '/parcel/customer-success-return-rate?phoneNumber=' . $phoneWithCode;
    
    $ch = curl_init();
    
    $headers = [
        'Accept: application/json, text/plain, */*',
        'Content-Type: application/json',
        'API-ACCESS-TOKEN: Bearer ' . REDX_API_KEY
    ];
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error || $httpCode !== 200) {
        return ['error' => $error ?: 'HTTP ' . $httpCode, 'success' => false, 'raw' => $response];
    }
    
    return json_decode($response, true);
}

function getRedxStats($phone) {
    $phoneWithCode = '88' . $phone;
    $url = REDX_BASE_URL . '/parcel/customer-success-return-rate?phoneNumber=' . $phoneWithCode;
    
    $ch = curl_init();
    
    $headers = [
        'Accept: application/json, text/plain, */*',
        'Content-Type: application/json',
        'API-ACCESS-TOKEN: Bearer ' . REDX_API_KEY
    ];
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    $delivered = 0;
    $cancelled = 0;
    $pending = 0;
    $inTransit = 0;
    $total = 0;
    
    if ($error || $httpCode !== 200) {
        return [
            'delivered' => $delivered,
            'cancelled' => $cancelled,
            'pending' => $pending,
            'in_transit' => $inTransit,
            'total' => 0,
            'error' => $error ?: 'HTTP ' . $httpCode,
            'raw_response' => $response
        ];
    }
    
    $data = json_decode($response, true);
    
    if (isset($data['data'])) {
        $delivered = (int)($data['data']['deliveredParcels'] ?? 0);
        $total = (int)($data['data']['totalParcels'] ?? 0);
        $cancelled = $total - $delivered;
    }
    
    return [
        'delivered' => $delivered,
        'cancelled' => $cancelled,
        'pending' => $pending,
        'in_transit' => $inTransit,
        'total' => $total,
        'raw_response' => $response
    ];
}

function getRedxStatsByPhone($phone) {
    $phoneWithCode = '88' . $phone;
    $url = REDX_ADMIN_URL . '/parcel/customer-success-return-rate?phoneNumber=' . $phoneWithCode;
    
    $ch = curl_init();
    
    $headers = [
        'Accept: application/json, text/plain, */*',
        'Content-Type: application/json',
        'x-access-token: ' . REDX_ACCESS_TOKEN,
        'Referer: https://redx.com.bd/create-parcel/?type=single',
        'Cookie: ' . REDX_COOKIE
    ];
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    $delivered = 0;
    $cancelled = 0;
    $pending = 0;
    $inTransit = 0;
    $total = 0;
    
    if ($error || $httpCode !== 200) {
        return [
            'delivered' => $delivered,
            'cancelled' => $cancelled,
            'pending' => $pending,
            'in_transit' => $inTransit,
            'total' => 0,
            'error' => $error ?: 'HTTP ' . $httpCode,
            'raw_response' => $response
        ];
    }
    
    $data = json_decode($response, true);
    
    if (isset($data['data'])) {
        $delivered = (int)($data['data']['deliveredParcels'] ?? 0);
        $total = (int)($data['data']['totalParcels'] ?? 0);
        $cancelled = $total - $delivered;
    }
    
    return [
        'delivered' => $delivered,
        'cancelled' => $cancelled,
        'pending' => $pending,
        'in_transit' => $inTransit,
        'total' => $total,
        'raw_response' => $response
    ];
}

function getRedxParcelInfo($trackingId) {
    $url = REDX_BASE_URL . '/parcel/info/' . $trackingId;
    
    $ch = curl_init();
    
    $headers = [
        'Accept: application/json',
        'Content-Type: application/json',
        'API-ACCESS-TOKEN: Bearer ' . REDX_API_KEY
    ];
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error || $httpCode !== 200) {
        return ['error' => $error ?: 'HTTP ' . $httpCode, 'success' => false, 'raw' => $response];
    }
    
    return json_decode($response, true);
}

function getRedxParcelTrack($trackingId) {
    $url = REDX_BASE_URL . '/parcel/track/' . $trackingId;
    
    $ch = curl_init();
    
    $headers = [
        'Accept: application/json',
        'Content-Type: application/json',
        'API-ACCESS-TOKEN: Bearer ' . REDX_API_KEY
    ];
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error || $httpCode !== 200) {
        return ['error' => $error ?: 'HTTP ' . $httpCode, 'success' => false, 'raw' => $response];
    }
    
    return json_decode($response, true);
}

function getRedxAreas() {
    $url = REDX_BASE_URL . '/areas';
    
    $ch = curl_init();
    
    $headers = [
        'Accept: application/json',
        'Content-Type: application/json',
        'API-ACCESS-TOKEN: Bearer ' . REDX_API_KEY
    ];
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error || $httpCode !== 200) {
        return ['error' => $error ?: 'HTTP ' . $httpCode, 'success' => false, 'raw' => $response];
    }
    
    return json_decode($response, true);
}

function getSteadfastStatusById($identifier, $type = 'consignment_id') {
    $typeMap = [
        'consignment_id' => 'consignment',
        'invoice' => 'invoice',
        'tracking_code' => 'tracking_code'
    ];
    $endpoint = $typeMap[$type] ?? 'consignment';
    $url = STEADFAST_STATUS_URL . '/consignment/status/' . $endpoint . '/' . $identifier;
    
    $ch = curl_init();
    
    $headers = [
        'Accept: application/json',
        'Content-Type: application/json',
        'Api-Key: ' . STEADFAST_API_KEY,
        'Secret-Key: ' . STEADFAST_SECRET_KEY
    ];
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error || $httpCode !== 200) {
        return ['error' => $error ?: 'HTTP ' . $httpCode, 'success' => false, 'raw' => $response];
    }
    
    return json_decode($response, true);
}

function getPoliceStations() {
    $url = STEADFAST_API_URL . '/police_stations';
    
    $ch = curl_init();
    
    $headers = [
        'Content-Type: application/json',
        'Api-Key: ' . STEADFAST_API_KEY,
        'Secret-Key: ' . STEADFAST_SECRET_KEY
    ];
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error || $httpCode !== 200) {
        return ['error' => $error ?: 'HTTP ' . $httpCode, 'success' => false, 'raw' => $response];
    }
    
    return json_decode($response, true);
}

if (empty(STEADFAST_SESSION_COOKIE) && (empty(STEADFAST_API_KEY) || empty(STEADFAST_SECRET_KEY))) {
    echo json_encode([
        'error' => 'Missing Steadfast credentials. Set STEADFAST_SESSION_COOKIE or STEADFAST_API_KEY+STEADFAST_SECRET_KEY.',
        'success' => false
    ], JSON_PRETTY_PRINT);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'debug') {
    echo json_encode([
        'steadfast_cookie_loaded' => !empty(STEADFAST_SESSION_COOKIE),
        'steadfast_csrf_loaded' => !empty(STEADFAST_CSRF),
        'steadfast_api_key_loaded' => !empty(STEADFAST_API_KEY),
        'redx_access_token_loaded' => !empty(REDX_ACCESS_TOKEN),
        'redx_cookie_loaded' => !empty(REDX_COOKIE),
        'redx_api_key_loaded' => !empty(REDX_API_KEY),
    ], JSON_PRETTY_PRINT);
    exit;
}

if ($action === 'police_stations') {
    $policeStations = getPoliceStations();
    echo json_encode($policeStations, JSON_PRETTY_PRINT);
    exit;
}

if ($action === 'steadfast_status') {
    $id = $_GET['id'] ?? '';
    $type = $_GET['type'] ?? 'consignment_id';
    if (empty($id)) {
        echo json_encode(['error' => 'Missing id parameter', 'success' => false], JSON_PRETTY_PRINT);
        exit;
    }
    $status = getSteadfastStatusById($id, $type);
    echo json_encode($status, JSON_PRETTY_PRINT);
    exit;
}

if ($action === 'redx_info') {
    $trackingId = $_GET['tracking_id'] ?? '';
    if (empty($trackingId)) {
        echo json_encode(['error' => 'Missing tracking_id parameter', 'success' => false], JSON_PRETTY_PRINT);
        exit;
    }
    $info = getRedxParcelInfo($trackingId);
    echo json_encode($info, JSON_PRETTY_PRINT);
    exit;
}

if ($action === 'redx_track') {
    $trackingId = $_GET['tracking_id'] ?? '';
    if (empty($trackingId)) {
        echo json_encode(['error' => 'Missing tracking_id parameter', 'success' => false], JSON_PRETTY_PRINT);
        exit;
    }
    $track = getRedxParcelTrack($trackingId);
    echo json_encode($track, JSON_PRETTY_PRINT);
    exit;
}

if ($action === 'redx_areas') {
    $areas = getRedxAreas();
    echo json_encode($areas, JSON_PRETTY_PRINT);
    exit;
}

$steadfastData = getSteadfastStats($phone);
$steadfastError = $steadfastData['error'] ?? null;
$delivered = $steadfastData['delivered'] ?? 0;
$cancelled = $steadfastData['cancelled'] ?? 0;
$pending = $steadfastData['pending'] ?? 0;
$inTransit = $steadfastData['in_transit'] ?? 0;
$total = $steadfastData['total'] ?? ($delivered + $cancelled + $pending + $inTransit);

$successRate = ($total > 0) ? ($delivered / $total) * 100 : 0;

$redxData = getRedxStatsByPhone($phone);
$redxError = $redxData['error'] ?? null;
$redxDelivered = $redxData['delivered'] ?? 0;
$redxTotal = $redxData['total'] ?? 0;
$redxCancelled = $redxData['cancelled'] ?? 0;
$redxPending = $redxData['pending'] ?? 0;
$redxInTransit = $redxData['in_transit'] ?? 0;
$redxSuccessRate = ($redxTotal > 0) ? ($redxDelivered / $redxTotal) * 100 : 0;

echo json_encode([
    'phone' => $phone,
    'steadfast' => [
        'delivered' => $delivered,
        'cancelled' => $cancelled,
        'pending' => $pending,
        'in_transit' => $inTransit,
        'total' => $total,
        'success_rate' => round($successRate, 2),
        'error' => $steadfastError
    ],
    'redx' => [
        'phone' => $phone,
        'total' => $redxTotal,
        'delivered' => $redxDelivered,
        'cancelled' => $redxCancelled,
        'pending' => $redxPending,
        'in_transit' => $redxInTransit,
        'success_rate' => round($redxSuccessRate, 2),
        'error' => $redxError
    ],
    'debug' => [
        'steadfast_response' => $steadfastData['raw_response'] ?? null,
        'redx_response' => $redxData['raw_response'] ?? null
    ]
], JSON_PRETTY_PRINT);