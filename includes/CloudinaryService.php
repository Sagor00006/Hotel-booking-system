<?php
/**
 * CloudinaryService: Signed image upload using plain cURL (no SDK, no local disk writes).
 */

class CloudinaryService
{
    public static function isConfigured(): bool
    {
        return CLOUDINARY_CLOUD_NAME !== ''
            && CLOUDINARY_API_KEY !== ''
            && CLOUDINARY_API_SECRET !== '';
    }

    public static function uploadImage(array $file): string
    {
        if (!self::isConfigured()) {
            throw new RuntimeException('Cloudinary is not configured. Please set CLOUDINARY_* environment variables or paste an image URL.');
        }

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('File upload failed with error code ' . ($file['error'] ?? -1));
        }

        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('Image size must be 5 MB or less.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!in_array($mime, $allowed, true)) {
            throw new InvalidArgumentException('Only JPG, PNG, WebP, or GIF images are allowed.');
        }

        $timestamp = time();
        $folder = 'staysafe';
        $toSign = "folder={$folder}&timestamp={$timestamp}" . CLOUDINARY_API_SECRET;
        $signature = sha1($toSign);

        $url = 'https://api.cloudinary.com/v1_1/' . rawurlencode(CLOUDINARY_CLOUD_NAME) . '/image/upload';
        $postFields = [
            'file'      => new CURLFile($file['tmp_name'], $mime, $file['name']),
            'api_key'   => CLOUDINARY_API_KEY,
            'timestamp' => $timestamp,
            'folder'    => $folder,
            'signature' => $signature,
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($response === false || $httpCode >= 400) {
            error_log("Cloudinary upload failed ({$httpCode}): {$curlErr} {$response}");
            throw new RuntimeException('Cloudinary upload failed. Please try again or paste an image URL.');
        }

        $data = json_decode($response, true);
        if (empty($data['secure_url'])) {
            throw new RuntimeException('Invalid response from Cloudinary.');
        }

        return (string)$data['secure_url'];
    }
}
