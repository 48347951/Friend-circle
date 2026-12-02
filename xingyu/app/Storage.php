<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

class Storage
{
    public const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
    public const VIDEO_MIMES = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/quicktime' => 'mov',
    ];

    public static function storageConfig(): array
    {
        $raw = (string)setting('storage_config', '{}');
        $cfg = json_decode($raw, true);
        return is_array($cfg) ? $cfg : [];
    }

    public static function driver(): string
    {
        return (string)setting('storage_driver', 'local');
    }

    public static function upload(array $file, string $kind = 'image'): array
    {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('未接收到上传文件');
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('文件上传失败，错误码 ' . $file['error']);
        }
        $size = (int)($file['size'] ?? 0);
        $maxMb = (int)setting('max_upload_mb', '200');
        if ($size <= 0) { throw new RuntimeException('文件为空'); }
        if ($size > $maxMb * 1024 * 1024) { throw new RuntimeException('文件超过 ' . $maxMb . 'MB 限制'); }
        $mime = self::detectMime($file['tmp_name']);
        $allowed = $kind === 'video' ? self::VIDEO_MIMES : self::IMAGE_MIMES;
        if (!isset($allowed[$mime])) {
            throw new RuntimeException('不支持的文件类型: ' . $mime);
        }
        $ext = $allowed[$mime];
        $key = 'uploads/' . date('Y/m') . '/' . bin2hex(random_bytes(10)) . '.' . $ext;
        $url = self::put($file['tmp_name'], $key, $mime);
        return ['path' => $url, 'type' => $kind === 'video' ? 'video' : 'image'];
    }

    public static function detectMime(string $path): string
    {
        if (class_exists('finfo')) {
            $fi = new finfo(FILEINFO_MIME_TYPE);
            return (string)$fi->file($path);
        }
        return 'application/octet-stream';
    }

    public static function uploadAny(array $file): array
    {
        $mime = self::detectMime((string)($file['tmp_name'] ?? ''));
        $kind = isset(self::VIDEO_MIMES[$mime]) ? 'video' : 'image';
        return self::upload($file, $kind);
    }

    public static function put(string $tmp, string $key, string $mime): string
    {
        if (self::driver() === 's3') {
            return self::putS3($tmp, $key, $mime);
        }
        $target = XY_PUBLIC . '/' . $key;
        $dir = dirname($target);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new RuntimeException('无法创建上传目录');
        }
        $moved = is_uploaded_file($tmp) ? move_uploaded_file($tmp, $target) : copy($tmp, $target);
        if (!$moved) { throw new RuntimeException('保存文件失败，请检查目录权限'); }
        return '/' . $key;
    }

    public static function test(): array
    {
        $body = 'xingyu-storage-test-' . date('c');
        $key = 'uploads/_test/' . bin2hex(random_bytes(6)) . '.txt';
        $url = self::putString($body, $key, 'text/plain');
        return ['driver' => self::driver(), 'url' => $url];
    }

    public static function putString(string $body, string $key, string $mime): string
    {
        if (self::driver() === 's3') {
            return self::putS3String($body, $key, $mime);
        }
        $target = XY_PUBLIC . '/' . $key;
        $dir = dirname($target);
        if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
        if (file_put_contents($target, $body) === false) {
            throw new RuntimeException('写入测试文件失败');
        }
        return '/' . $key;
    }

    private static function putS3(string $tmp, string $key, string $mime): string
    {
        return self::putS3String(file_get_contents($tmp), $key, $mime);
    }

    private static function putS3String(string $body, string $key, string $mime): string
    {
        $cfg = self::storageConfig();
        $endpoint = rtrim((string)($cfg['endpoint'] ?? ''), '/');
        $bucket = (string)($cfg['bucket'] ?? '');
        $region = (string)($cfg['region'] ?? 'us-east-1');
        $access = (string)($cfg['access_key'] ?? '');
        $secret = (string)($cfg['secret_key'] ?? '');
        $pathStyle = !empty($cfg['path_style']);
        if ($endpoint === '' || $bucket === '' || $access === '' || $secret === '') {
            throw new RuntimeException('S3 存储配置不完整');
        }
        $u = parse_url($endpoint);
        if (!$u || empty($u['host'])) { throw new RuntimeException('存储 Endpoint 无效'); }
        $scheme = $u['scheme'] ?? 'https';
        $host = $u['host'];
        $port = isset($u['port']) ? ':' . $u['port'] : '';
        $basePath = rtrim($u['path'] ?? '', '/');
        $uriPath = $basePath . '/' . ($pathStyle ? $bucket . '/' : '') . ltrim($key, '/');
        $hostHeader = $pathStyle ? $host . $port : $bucket . '.' . $host . $port;
        $url = $scheme . '://' . $hostHeader . $uriPath;

        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $payloadHash = hash('sha256', $body);
        $canonicalHeaders = "host:" . $hostHeader . "\n" .
            "x-amz-content-sha256:" . $payloadHash . "\n" .
            "x-amz-date:" . $amzDate . "\n";
        $signedHeaders = 'host;x-amz-content-sha256;x-amz-date';
        $canonicalRequest = "PUT\n" . $uriPath . "\n\n" . $canonicalHeaders . "\n" . $signedHeaders . "\n" . $payloadHash;
        $scope = $dateStamp . '/' . $region . '/s3/aws4_request';
        $stringToSign = "AWS4-HMAC-SHA256\n" . $amzDate . "\n" . $scope . "\n" . hash('sha256', $canonicalRequest);
        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $secret, true);
        $kRegion = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', 's3', $kRegion, true);
        $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
        $signature = hash_hmac('sha256', $stringToSign, $kSigning);
        $authorization = 'AWS4-HMAC-SHA256 Credential=' . $access . '/' . $scope .
            ', SignedHeaders=' . $signedHeaders . ', Signature=' . $signature;

        $headers = [
            'Host: ' . $hostHeader,
            'x-amz-date: ' . $amzDate,
            'x-amz-content-sha256: ' . $payloadHash,
            'Authorization: ' . $authorization,
            'Content-Type: ' . $mime,
            'Content-Length: ' . strlen($body),
        ];
        $ch = curl_init($url);
        if ($ch === false) { throw new RuntimeException('无法初始化 cURL'); }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false || $code < 200 || $code >= 300) {
            throw new RuntimeException('上传到对象存储失败: HTTP ' . $code . ' ' . ($err ?: substr((string)$resp, 0, 200)));
        }
        $publicBase = rtrim((string)($cfg['public_base'] ?? ''), '/');
        if ($publicBase !== '') { return $publicBase . '/' . ltrim($key, '/'); }
        return $url;
    }
}
