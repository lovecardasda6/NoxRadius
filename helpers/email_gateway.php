<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/db_helper.php';

if (!function_exists('email_gateway_config')) {
    function email_gateway_config(): ?array
    {
        return db_fetch_one(
            'SELECT * FROM email_gateway_config WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1'
        );
    }
}

if (!function_exists('email_gateway_config_save')) {
    function email_gateway_config_save(array $data): int
    {
        $existing = email_gateway_config();

        if ($existing) {
            db_update('email_gateway_config', [
                'gateway_name'    => $data['gateway_name'] ?? 'SMTP Gateway',
                'smtp_host'       => $data['smtp_host'] ?? '',
                'smtp_port'       => (int) ($data['smtp_port'] ?? 587),
                'smtp_encryption' => $data['smtp_encryption'] ?? 'tls',
                'smtp_username'   => $data['smtp_username'] ?? '',
                'smtp_password'   => $data['smtp_password'] ?? '',
                'from_email'      => $data['from_email'] ?? '',
                'from_name'       => $data['from_name'] ?? '',
                'is_active'       => isset($data['is_active']) && (int) $data['is_active'] === 1 ? 1 : 0,
            ], 'id = :id AND deleted_at IS NULL', ['id' => (int) $existing['id']]);

            return (int) $existing['id'];
        }

        return db_insert('email_gateway_config', [
            'gateway_name'    => $data['gateway_name'] ?? 'SMTP Gateway',
            'smtp_host'       => $data['smtp_host'] ?? '',
            'smtp_port'       => (int) ($data['smtp_port'] ?? 587),
            'smtp_encryption' => $data['smtp_encryption'] ?? 'tls',
            'smtp_username'   => $data['smtp_username'] ?? '',
            'smtp_password'   => $data['smtp_password'] ?? '',
            'from_email'      => $data['from_email'] ?? '',
            'from_name'       => $data['from_name'] ?? '',
            'is_active'       => isset($data['is_active']) && (int) $data['is_active'] === 1 ? 1 : 0,
        ]);
    }
}

if (!function_exists('email_gateway_send')) {
    function email_gateway_send(string $to, string $subject, string $htmlBody, ?int $userId = null, array $attachments = []): array
    {
        $config = email_gateway_config();

        if (!$config || (int) $config['is_active'] !== 1) {
            return ['success' => false, 'error' => 'Email gateway is not configured or inactive.'];
        }

        if (empty($config['smtp_host'])) {
            return ['success' => false, 'error' => 'SMTP host is not configured.'];
        }

        $fromEmail  = $config['from_email'] ?: $config['smtp_username'];
        $fromName   = $config['from_name'] ?: (function_exists('company_name') ? company_name() : 'NoxRadius');
        $host       = $config['smtp_host'];
        $port       = (int) $config['smtp_port'];
        $encryption = strtolower($config['smtp_encryption'] ?? 'tls');
        $username   = $config['smtp_username'] ?? '';
        $password   = $config['smtp_password'] ?? '';

        $errno  = 0;
        $errstr = '';
        $timeout = 10;

        $protocol      = ($encryption === 'ssl') ? 'ssl://' : '';
        $remoteAddress = $protocol . $host . ':' . $port;

        $fp = @stream_socket_client($remoteAddress, $errno, $errstr, $timeout);
        if (!$fp) {
            _email_gateway_log($to, $subject, $htmlBody, 'failed', $userId, null, "Connection failed: $errstr ($errno)");
            return ['success' => false, 'error' => "Connection failed: $errstr"];
        }

        stream_set_timeout($fp, $timeout);

        $response = _email_smtp_read($fp);
        $bannerCode = (int) substr($response, 0, 3);
        if ($bannerCode !== 220) {
            fclose($fp);
            _email_gateway_log($to, $subject, $htmlBody, 'failed', $userId, null, "Banner error: $response");
            return ['success' => false, 'error' => "Banner error: $response"];
        }

        _email_smtp_write($fp, 'EHLO noxradius.local');
        $response = _email_smtp_read_multiline($fp);
        $code = (int) substr($response, 0, 3);
        if ($code !== 250) {
            fclose($fp);
            _email_gateway_log($to, $subject, $htmlBody, 'failed', $userId, null, "EHLO failed: $response");
            return ['success' => false, 'error' => "EHLO failed: $response"];
        }

        if ($encryption === 'tls' && $port !== 465) {
            if (stripos($response, 'STARTTLS') !== false) {
                _email_smtp_write($fp, 'STARTTLS');
                $response = _email_smtp_read($fp);
                $code = (int) substr($response, 0, 3);
                if ($code !== 220) {
                    fclose($fp);
                    _email_gateway_log($to, $subject, $htmlBody, 'failed', $userId, null, "STARTTLS rejected: $response");
                    return ['success' => false, 'error' => "STARTTLS rejected: $response"];
                }
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    fclose($fp);
                    _email_gateway_log($to, $subject, $htmlBody, 'failed', $userId, null, 'TLS handshake failed');
                    return ['success' => false, 'error' => 'TLS handshake failed'];
                }
                _email_smtp_write($fp, 'EHLO noxradius.local');
                $response = _email_smtp_read_multiline($fp);
                $code = (int) substr($response, 0, 3);
                if ($code !== 250) {
                    fclose($fp);
                    _email_gateway_log($to, $subject, $htmlBody, 'failed', $userId, null, "EHLO after STARTTLS failed: $response");
                    return ['success' => false, 'error' => "EHLO after STARTTLS failed: $response"];
                }
            }
        }

        if (!empty($username) && !empty($password)) {
            _email_smtp_write($fp, 'AUTH LOGIN');
            $response = _email_smtp_read($fp);
            $code = (int) substr($response, 0, 3);
            if ($code !== 334) {
                fclose($fp);
                _email_gateway_log($to, $subject, $htmlBody, 'failed', $userId, null, "AUTH LOGIN rejected: $response");
                return ['success' => false, 'error' => "AUTH LOGIN rejected: $response"];
            }

            _email_smtp_write($fp, base64_encode($username));
            $response = _email_smtp_read($fp);
            $code = (int) substr($response, 0, 3);
            if ($code !== 334) {
                fclose($fp);
                _email_gateway_log($to, $subject, $htmlBody, 'failed', $userId, null, "Username rejected: $response");
                return ['success' => false, 'error' => "Username rejected: $response"];
            }

            _email_smtp_write($fp, base64_encode($password));
            $response = _email_smtp_read($fp);
            $code = (int) substr($response, 0, 3);
            if ($code !== 235) {
                fclose($fp);
                _email_gateway_log($to, $subject, $htmlBody, 'failed', $userId, null, "Authentication failed: $response");
                return ['success' => false, 'error' => "Authentication failed: $response"];
            }
        }

        _email_smtp_write($fp, 'MAIL FROM:<' . $fromEmail . '>');
        $response = _email_smtp_read($fp);
        $code = (int) substr($response, 0, 3);
        if ($code !== 250) {
            fclose($fp);
            _email_gateway_log($to, $subject, $htmlBody, 'failed', $userId, null, "MAIL FROM failed: $response");
            return ['success' => false, 'error' => "MAIL FROM failed: $response"];
        }

        _email_smtp_write($fp, 'RCPT TO:<' . $to . '>');
        $response = _email_smtp_read($fp);
        $code = (int) substr($response, 0, 3);
        if ($code !== 250 && $code !== 251) {
            fclose($fp);
            _email_gateway_log($to, $subject, $htmlBody, 'failed', $userId, null, "RCPT TO failed: $response");
            return ['success' => false, 'error' => "RCPT TO failed: $response"];
        }

        _email_smtp_write($fp, 'DATA');
        $response = _email_smtp_read($fp);
        $code = (int) substr($response, 0, 3);
        if ($code !== 354) {
            fclose($fp);
            _email_gateway_log($to, $subject, $htmlBody, 'failed', $userId, null, "DATA rejected: $response");
            return ['success' => false, 'error' => "DATA rejected: $response"];
        }

        // Build MIME message — multipart/mixed when attachments are present.
        $hasAttachments = !empty($attachments);
        $boundary = 'NX_' . bin2hex(random_bytes(16));

        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "From: " . $fromName . " <" . $fromEmail . ">\r\n";
        $headers .= "To: <" . $to . ">\r\n";
        $headers .= "Subject: " . $subject . "\r\n";
        $headers .= "Date: " . date('r') . "\r\n";
        $headers .= "X-Mailer: NoxRadius-EmailGateway/1.0\r\n";

        if ($hasAttachments) {
            $headers .= "Content-Type: multipart/mixed; boundary=\"" . $boundary . "\"\r\n";
            $headers .= "\r\n";

            // HTML body part
            $bodyPart  = "--" . $boundary . "\r\n";
            $bodyPart .= "Content-Type: text/html; charset=UTF-8\r\n";
            $bodyPart .= "Content-Transfer-Encoding: 7bit\r\n";
            $bodyPart .= "\r\n";
            $bodyPart .= $htmlBody . "\r\n";

            // Attachment parts
            foreach ($attachments as $filePath) {
                $absPath = $filePath;
                if (!str_starts_with($filePath, '/') && !preg_match('/^[A-Z]:\\\\/i', $filePath)) {
                    $absPath = __DIR__ . '/../' . $filePath;
                }
                if (!is_file($absPath)) {
                    continue;
                }
                $fileName = basename($absPath);
                $fileData = file_get_contents($absPath);
                $fileSize = strlen($fileData);
                $encoded  = chunk_split(base64_encode($fileData));

                $bodyPart .= "\r\n--" . $boundary . "\r\n";
                $bodyPart .= "Content-Type: application/pdf; name=\"" . $fileName . "\"\r\n";
                $bodyPart .= "Content-Transfer-Encoding: base64\r\n";
                $bodyPart .= "Content-Disposition: attachment; filename=\"" . $fileName . "\"\r\n";
                $bodyPart .= "Content-Length: " . $fileSize . "\r\n";
                $bodyPart .= "\r\n";
                $bodyPart .= $encoded;
            }

            $bodyPart .= "\r\n--" . $boundary . "--\r\n";
            $fullMessage = $headers . $bodyPart . "\r\n.\r\n";
        } else {
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "Content-Transfer-Encoding: 7bit\r\n";
            $headers .= "\r\n";
            $fullMessage = $headers . $htmlBody . "\r\n.\r\n";
        }

        _email_smtp_write($fp, $fullMessage, true);

        $response = _email_smtp_read($fp);
        $code = (int) substr($response, 0, 3);
        if ($code !== 250) {
            fclose($fp);
            _email_gateway_log($to, $subject, $htmlBody, 'failed', $userId, null, "Message rejected: $response");
            return ['success' => false, 'error' => "Message rejected: $response"];
        }

        _email_smtp_write($fp, 'QUIT');
        fclose($fp);

        _email_gateway_log($to, $subject, $htmlBody, 'sent', $userId, 'Message sent successfully.', null);

        return ['success' => true];
    }
}

if (!function_exists('_email_smtp_read')) {
    function _email_smtp_read($fp): string
    {
        $response = '';
        while (true) {
            $line = fgets($fp, 512);
            if ($line === false) {
                break;
            }
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $response;
    }
}

if (!function_exists('_email_smtp_read_multiline')) {
    function _email_smtp_read_multiline($fp): string
    {
        $response = '';
        stream_set_timeout($fp, 10);
        while (!feof($fp)) {
            $line = fgets($fp, 512);
            if ($line === false) {
                break;
            }
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $response;
    }
}

if (!function_exists('_email_smtp_write')) {
    function _email_smtp_write($fp, string $data, bool $raw = false): void
    {
        if ($raw) {
            fwrite($fp, $data);
        } else {
            fwrite($fp, $data . "\r\n");
        }
    }
}

if (!function_exists('_email_gateway_log')) {
    function _email_gateway_log(string $to, string $subject, string $body, string $status, ?int $userId, ?string $response, ?string $error): void
    {
        try {
            db_insert('email_logs', [
                'recipient_email' => $to,
                'subject'         => $subject,
                'body'            => $body,
                'status'          => $status,
                'sent_by'         => $userId,
                'response'        => $response,
                'error_message'   => $error,
            ]);
        } catch (\Throwable $e) {
            error_log('Email log insert failed: ' . $e->getMessage());
        }
    }
}
