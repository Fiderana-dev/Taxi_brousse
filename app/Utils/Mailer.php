<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Simulated mail transport: writes messages to app/log/mail.log.
 *
 * No SMTP is configured in this project. The log stays outside public/ and is
 * the only place where reset/verification links are stored.
 */
final class Mailer
{
    /** @var string */
    private $logPath;

    public function __construct(string $logPath)
    {
        $this->logPath = $logPath;
        $dir = dirname($logPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        if (!file_exists($logPath)) {
            file_put_contents($logPath, '');
            chmod($logPath, 0600);
        }
    }

    public function send(string $to, string $subject, string $body): void
    {
        $entry = '[' . date('c') . ']' . PHP_EOL
            . 'To: ' . $to . PHP_EOL
            . 'Subject: ' . $subject . PHP_EOL
            . $body . PHP_EOL
            . '---' . PHP_EOL;

        file_put_contents($this->logPath, $entry, FILE_APPEND | LOCK_EX);
    }
}
