<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

class Mailer
{
    private static string $lastError = '';

    public static function lastError(): string
    {
        return self::$lastError;
    }

    public static function configured(): bool
    {
        return trim((string)setting('smtp_host', '')) !== '';
    }

    public static function send(string $to, string $subject, string $html): bool
    {
        self::$lastError = '';
        $host = trim((string)setting('smtp_host', ''));
        if ($host === '') {
            self::$lastError = 'SMTP 未配置';
            return false;
        }
        $port = (int)setting('smtp_port', '465');
        $secure = (string)setting('smtp_secure', 'ssl');
        $user = (string)setting('smtp_user', '');
        $pass = (string)setting('smtp_pass', '');
        $from = (string)setting('smtp_from', $user);
        $fromName = (string)setting('smtp_from_name', setting('site_name', '星屿社区'));
        if ($from === '') { $from = $user; }

        $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
        $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            self::$lastError = "连接 SMTP 失败: {$errstr} ({$errno})";
            return false;
        }
        stream_set_timeout($fp, 15);
        try {
            self::expect($fp, [220]);
            self::cmd($fp, 'EHLO ' . (gethostname() ?: 'localhost'), [250]);
            if ($secure === 'tls') {
                self::cmd($fp, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('TLS 握手失败');
                }
                self::cmd($fp, 'EHLO ' . (gethostname() ?: 'localhost'), [250]);
            }
            if ($user !== '') {
                self::cmd($fp, 'AUTH LOGIN', [334]);
                self::cmd($fp, base64_encode($user), [334]);
                self::cmd($fp, base64_encode($pass), [235]);
            }
            self::cmd($fp, 'MAIL FROM:<' . $from . '>', [250]);
            self::cmd($fp, 'RCPT TO:<' . $to . '>', [250, 251]);
            self::cmd($fp, 'DATA', [354]);
            $headers = [
                'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>',
                'To: <' . $to . '>',
                'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                'Date: ' . date('r'),
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '>',
            ];
            $data = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($html), 76, "\r\n");
            fwrite($fp, $data . "\r\n.\r\n");
            self::expect($fp, [250]);
            self::cmd($fp, 'QUIT', [221], false);
            fclose($fp);
            return true;
        } catch (Throwable $e) {
            self::$lastError = $e->getMessage();
            @fclose($fp);
            return false;
        }
    }

    private static function cmd($fp, string $cmd, array $expect, bool $check = true): string
    {
        fwrite($fp, $cmd . "\r\n");
        if (!$check) { return ''; }
        return self::expect($fp, $expect);
    }

    private static function expect($fp, array $codes): string
    {
        $lines = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $lines .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') {
                $code = (int)substr($line, 0, 3);
                if (!in_array($code, $codes, true)) {
                    throw new RuntimeException('SMTP 返回: ' . trim($line));
                }
                return $lines;
            }
        }
        throw new RuntimeException('SMTP 连接中断');
    }
}
