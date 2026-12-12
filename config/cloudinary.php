<?php
require_once __DIR__ . '/env.php';

function cloudinaryRequest($action, $params, $file = null) {
    $cloud = getenv('CLOUDINARY_CLOUD_NAME');
    $key = getenv('CLOUDINARY_API_KEY');
    $secret = getenv('CLOUDINARY_API_SECRET');

    if (!$cloud || !$key || !$secret) {
        throw new Exception('Cloudinary credentials are missing.');
    }

    $params['timestamp'] = time();
    ksort($params);

    $signature = [];
    foreach ($params as $name => $value) {
        $signature[] = "$name=$value";
    }

    $params['signature'] = sha1(implode('&', $signature) . $secret);
    $params['api_key'] = $key;

    if ($file !== null) {
        $params['file'] = $file;
    }

    $curl = curl_init("https://api.cloudinary.com/v1_1/$cloud/image/$action");

    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $params,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);

    $response = curl_exec($curl);
    $error = curl_error($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($response === false) {
        throw new Exception($error);
    }

    $result = json_decode($response, true);

    if ($status !== 200 || !is_array($result) || isset($result['error'])) {
        throw new Exception($result['error']['message'] ?? 'Cloudinary request failed.');
    }

    return $result;
}

function uploadImage($file) {
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new Exception('Invalid image upload.');
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('Image must not exceed 5MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];

    if (!in_array($mime, $allowed, true)) {
        throw new Exception('Only JPG, PNG and WebP images are allowed.');
    }

    $result = cloudinaryRequest('upload', [
        'public_id' => 'library/books/' . bin2hex(random_bytes(16))
    ], new CURLFile($file['tmp_name'], $mime));

    return [
        'url' => $result['secure_url'],
        'public_id' => $result['public_id']
    ];
}

function deleteImage($public_id) {
    return cloudinaryRequest('destroy', [
        'public_id' => $public_id,
        'invalidate' => 'true'
    ]);
}