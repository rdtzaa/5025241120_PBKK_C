<?php

namespace App\Services;

/**
 * Pengiriman email (FR-050). Bila SMTP belum dikonfigurasi di .env, email tidak dikirim
 * dan method mengembalikan false sehingga pemanggil bisa memberi umpan balik yang jujur.
 */
class Mailer
{
    public function configured(): bool
    {
        $config = config('Email');

        return $config->protocol === 'smtp' && ! empty($config->SMTPHost);
    }

    /**
     * @param list<array{content:string,name:string,mime:string}> $attachments
     */
    public function send(string $to, string $subject, string $html, array $attachments = []): bool
    {
        if (! $this->configured()) {
            log_message('info', "Email ke {$to} tidak dikirim (SMTP belum dikonfigurasi): {$subject}");

            return false;
        }

        try {
            $config = config('Email');
            $email  = service('email', null, false);
            $email->setMailType('html');
            $email->setFrom($config->fromEmail ?: 'no-reply@tiketin.local', $config->fromName ?: 'TIKETIN');
            $email->setTo($to);
            $email->setSubject($subject);
            $email->setMessage($html);
            foreach ($attachments as $a) {
                $email->attach($a['content'], 'attachment', $a['name'], $a['mime']);
            }

            return $email->send(false);
        } catch (\Throwable $e) {
            log_message('error', 'Email gagal: ' . $e->getMessage());

            return false;
        }
    }
}
