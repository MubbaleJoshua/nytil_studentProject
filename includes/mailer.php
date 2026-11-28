<?php
/**
 * NYTIL Mailer & Outgoing SMTP Dispatcher
 * Pure PHP RFC 5321 / RFC 4954 Socket Implementation
 * Southern Range Nyanza Limited (NYTIL)
 */

class NytilMailer {

    /**
     * Get SMTP configuration from site_settings table with defaults
     */
    public static function getConfig() {
        return [
            'enabled'    => (get_setting('smtp_enabled', '1') === '1'),
            'host'       => get_setting('smtp_host', 'smtp.gmail.com'),
            'port'       => (int)get_setting('smtp_port', '587'),
            'crypto'     => strtolower(get_setting('smtp_crypto', 'tls')), // 'tls', 'ssl', 'none'
            'user'       => get_setting('smtp_user', ''),
            'pass'       => get_setting('smtp_pass', ''),
            'from_email' => get_setting('smtp_from_email', 'sales@nytil.co.ug'),
            'from_name'  => get_setting('smtp_from_name', 'Southern Range Nyanza Limited (NYTIL)'),
            'timeout'    => (int)get_setting('smtp_timeout', '5'),
        ];
    }

    /**
     * Send email via configured SMTP with fallback to local mail() / persistent outbox log
     * 
     * @param string $to_email Recipient email address
     * @param string $to_name  Recipient display name
     * @param string $subject  Email subject
     * @param string $html_body HTML formatted body
     * @param string $plain_text Plain text body
     * @return array ['success' => bool, 'mode' => string, 'message' => string]
     */
    public static function send($to_email, $to_name, $subject, $html_body, $plain_text = '') {
        $config = self::getConfig();
        $transcript = [];
        $error_msg = '';

        if (empty($plain_text)) {
            $plain_text = trim(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $html_body)));
        }

        $sent_via_smtp = false;

        // If SMTP is enabled and host is specified
        if ($config['enabled'] && !empty($config['host'])) {
            // Attempt SMTP dispatch
            $smtp_result = self::dispatchSmtp(
                $config,
                $to_email,
                $to_name,
                $subject,
                $html_body,
                $plain_text,
                $transcript,
                $error_msg
            );

            if ($smtp_result) {
                $sent_via_smtp = true;
            }
        }

        // If SMTP wasn't attempted or failed, try standard mail()
        $sent_via_php_mail = false;
        if (!$sent_via_smtp) {
            $headers  = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "From: {$config['from_name']} <{$config['from_email']}>\r\n";
            $headers .= "Reply-To: {$config['from_email']}\r\n";
            $headers .= "X-Mailer: NYTIL-Web/2.0 PHP/" . phpversion();
            $sent_via_php_mail = @mail($to_email, $subject, $html_body, $headers);
        }

        // Log to outbox log file
        $mode = $sent_via_smtp ? 'SMTP_DELIVERED' : ($sent_via_php_mail ? 'PHP_MAIL_DISPATCHED' : 'LOGGED_TO_OUTBOX');
        self::logOutbox($mode, $to_email, $to_name, $subject, $plain_text, $error_msg);

        if ($sent_via_smtp) {
            return [
                'success' => true,
                'mode' => 'SMTP',
                'message' => 'Email successfully transmitted via SMTP (' . $config['host'] . ':' . $config['port'] . ').'
            ];
        }

        if ($sent_via_php_mail) {
            return [
                'success' => true,
                'mode' => 'PHP_MAIL',
                'message' => 'Dispatched via server MTA.'
            ];
        }

        return [
            'success' => false,
            'mode' => 'OUTBOX_SAVED',
            'message' => !empty($error_msg) ? $error_msg : 'Message saved to local outbox log. Outgoing SMTP credentials required for external inboxes.'
        ];
    }

    /**
     * Raw RFC 5321 / RFC 4954 SMTP Client
     */
    protected static function dispatchSmtp($config, $to_email, $to_name, $subject, $html_body, $plain_text, &$transcript, &$error_msg) {
        $host = $config['host'];
        $port = $config['port'];
        $crypto = $config['crypto'];
        $timeout = $config['timeout'] ?: 15;

        $target = ($crypto === 'ssl') ? "ssl://$host:$port" : "tcp://$host:$port";

        $errno = 0;
        $errstr = '';
        if ($crypto === 'ssl') {
            $socket = @fsockopen("ssl://$host", $port, $errno, $errstr, $timeout);
        } else {
            $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);
        }

        if (!$socket) {
            $error_msg = "Could not connect to SMTP host $host:$port ($errstr)";
            $transcript[] = "CONNECT_ERROR: $error_msg";
            return false;
        }

        stream_set_timeout($socket, $timeout);

        // 1. Read greeting
        $reply = self::readReply($socket);
        $transcript[] = "< " . $reply;
        if (substr($reply, 0, 3) !== '220') {
            $error_msg = "Invalid SMTP banner: $reply";
            fclose($socket);
            return false;
        }

        // 2. EHLO
        $reply = self::sendCommand($socket, "EHLO nytil.co.ug", $transcript);
        if (substr($reply, 0, 3) !== '250') {
            $reply = self::sendCommand($socket, "HELO nytil.co.ug", $transcript);
        }

        // 3. STARTTLS if required
        if ($crypto === 'tls') {
            $reply = self::sendCommand($socket, "STARTTLS", $transcript);
            if (substr($reply, 0, 3) === '220') {
                $crypto_method = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $crypto_method |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }
                $crypto_ok = @stream_socket_enable_crypto($socket, true, $crypto_method);
                if (!$crypto_ok) {
                    $error_msg = "TLS cryptographic handshake failed with $host";
                    $transcript[] = "TLS_HANDSHAKE_ERROR";
                    fclose($socket);
                    return false;
                }
                $transcript[] = "TLS Handshake Established.";
                // Re-send EHLO after TLS
                $reply = self::sendCommand($socket, "EHLO nytil.co.ug", $transcript);
            } else {
                $error_msg = "STARTTLS rejected: $reply";
                fclose($socket);
                return false;
            }
        }

        // 4. Authenticate if username is provided
        if (!empty($config['user'])) {
            $reply = self::sendCommand($socket, "AUTH LOGIN", $transcript);
            if (substr($reply, 0, 3) === '334') {
                // Send username
                $reply = self::sendCommand($socket, base64_encode($config['user']), $transcript, true);
                if (substr($reply, 0, 3) === '334') {
                    // Send password
                    $reply = self::sendCommand($socket, base64_encode($config['pass']), $transcript, true);
                    if (substr($reply, 0, 3) !== '235') {
                        $error_msg = "SMTP Authentication Failed for {$config['user']}: $reply";
                        self::sendCommand($socket, "QUIT", $transcript);
                        fclose($socket);
                        return false;
                    }
                } else {
                    $error_msg = "SMTP User Rejected: $reply";
                    fclose($socket);
                    return false;
                }
            } elseif (substr($reply, 0, 3) !== '250') {
                $error_msg = "AUTH LOGIN not supported by server: $reply";
                fclose($socket);
                return false;
            }
        }

        // 5. MAIL FROM
        $from_address = !empty($config['user']) ? $config['user'] : $config['from_email'];
        $reply = self::sendCommand($socket, "MAIL FROM:<" . $from_address . ">", $transcript);
        if (substr($reply, 0, 3) !== '250') {
            $error_msg = "MAIL FROM rejected: $reply";
            fclose($socket);
            return false;
        }

        // 6. RCPT TO
        $reply = self::sendCommand($socket, "RCPT TO:<" . $to_email . ">", $transcript);
        if (substr($reply, 0, 3) !== '250' && substr($reply, 0, 3) !== '251') {
            $error_msg = "Recipient <$to_email> rejected: $reply";
            fclose($socket);
            return false;
        }

        // 7. DATA
        $reply = self::sendCommand($socket, "DATA", $transcript);
        if (substr($reply, 0, 3) !== '354') {
            $error_msg = "DATA command rejected: $reply";
            fclose($socket);
            return false;
        }

        // 8. Assemble MIME Multipart Message
        $boundary = "----=_NYTIL_BOUNDARY_" . md5(uniqid(microtime(true), true));
        $date = date('r');
        $msg_id = "<" . time() . "." . bin2hex(random_bytes(8)) . "@nytil.co.ug>";
        $encoded_subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encoded_from = '=?UTF-8?B?' . base64_encode($config['from_name']) . '?= <' . $config['from_email'] . '>';
        $encoded_to = '=?UTF-8?B?' . base64_encode($to_name) . '?= <' . $to_email . '>';

        $headers = [];
        $headers[] = "Date: $date";
        $headers[] = "From: $encoded_from";
        $headers[] = "Reply-To: <" . $config['from_email'] . ">";
        $headers[] = "To: $encoded_to";
        $headers[] = "Message-ID: $msg_id";
        $headers[] = "Subject: $encoded_subject";
        $headers[] = "MIME-Version: 1.0";
        $headers[] = "Content-Type: multipart/alternative; boundary=\"$boundary\"";
        $headers[] = "X-Mailer: NYTIL Operational System";

        $body  = implode("\r\n", $headers) . "\r\n\r\n";
        
        // Plain text part
        $body .= "--$boundary\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($plain_text)) . "\r\n";

        // HTML part
        $body .= "--$boundary\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($html_body)) . "\r\n";

        // Final boundary
        $body .= "--$boundary--\r\n";
        $body .= "\r\n.\r\n";

        fputs($socket, $body);

        $reply = self::readReply($socket);
        $transcript[] = "< " . $reply;

        if (substr($reply, 0, 3) !== '250') {
            $error_msg = "Data sending failed: $reply";
            fclose($socket);
            return false;
        }

        // 9. QUIT
        self::sendCommand($socket, "QUIT", $transcript);
        fclose($socket);

        return true;
    }

    /**
     * Send command and return response
     */
    protected static function sendCommand($socket, $cmd, &$transcript, $mask_log = false) {
        $transcript[] = "> " . ($mask_log ? "********" : $cmd);
        fputs($socket, $cmd . "\r\n");
        $reply = self::readReply($socket);
        $transcript[] = "< " . $reply;
        return $reply;
    }

    /**
     * Read complete multi-line SMTP reply
     */
    protected static function readReply($socket) {
        $data = "";
        while (!feof($socket)) {
            $line = fgets($socket, 1024);
            if ($line === false) break;
            $data .= $line;
            // In RFC 5321: the last line has code followed by space or newline
            if (strlen($line) >= 4 && substr($line, 3, 1) === ' ') {
                break;
            }
            if (strlen($line) >= 3 && strlen(trim($line)) === 3) {
                break;
            }
        }
        return trim($data);
    }

    /**
     * Record to persistent outbox log file
     */
    public static function logOutbox($status, $to_email, $to_name, $subject, $body_snippet, $details = '') {
        $log_dir = APP_PATH . '/logs';
        if (!is_dir($log_dir)) {
            @mkdir($log_dir, 0777, true);
        }
        $log_file = $log_dir . '/outbox_emails.log';
        $log_entry = sprintf(
            "[%s] STATUS: %s | TO: %s <%s> | SUBJECT: %s\n%sBODY SNIPPET:\n%s\n%s\n\n",
            date('Y-m-d H:i:s'),
            $status,
            $to_name,
            $to_email,
            $subject,
            !empty($details) ? "DIAGNOSTICS: $details\n" : "",
            substr(trim($body_snippet), 0, 300) . (strlen($body_snippet) > 300 ? "..." : ""),
            str_repeat('=', 80)
        );
        @file_put_contents($log_file, $log_entry, FILE_APPEND);
    }

    /**
     * Diagnostic testing tool for admin dashboard
     */
    public static function testConnection($to_email) {
        $config = self::getConfig();
        $transcript = [];
        $error_msg = '';

        $test_subject = "NYTIL SMTP Connection Test - " . date('Y-m-d H:i:s');
        $test_body = "<p>This is a live test email sent from the NYTIL Operational Administration Dashboard.</p><p>If you received this message, your outbound SMTP configuration is 100% operational!</p>";
        $plain_text = "This is a live test email sent from the NYTIL Operational Administration Dashboard. If you received this, your SMTP configuration is operational.";

        $success = self::dispatchSmtp(
            $config,
            $to_email,
            'Test Recipient',
            $test_subject,
            $test_body,
            $plain_text,
            $transcript,
            $error_msg
        );

        return [
            'success' => $success,
            'error'   => $error_msg,
            'transcript' => $transcript
        ];
    }
}
