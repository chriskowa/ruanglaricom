<?php

namespace App\Mail\Transport;

use App\Services\SmtpPoolService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class SmtpPoolTransport extends AbstractTransport
{
    public function __construct(protected SmtpPoolService $pool)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $category = SmtpPoolService::currentCategory();
        $candidates = $this->pool->getCandidateAccounts($category);
        $lastError = null;

        foreach ($candidates as $account) {
            try {
                $original = $message->getOriginalMessage();
                $envelope = $message->getEnvelope();

                $fromAddr = trim((string) ($account['from_address'] ?? ''));
                if (! filter_var($fromAddr, FILTER_VALIDATE_EMAIL)) {
                    $fromAddr = trim((string) ($account['username'] ?? ''));
                }

                $sendMessage = clone $original;
                $sendEnvelope = $envelope;

                if ($sendMessage instanceof Email && filter_var($fromAddr, FILTER_VALIDATE_EMAIL)) {
                    $existingFrom = $sendMessage->getFrom();
                    $existingName = ! empty($existingFrom) ? $existingFrom[0]->getName() : '';
                    $fromName = trim((string) ($account['from_name'] ?? ''))
                        ?: ($existingName !== '' ? $existingName : $this->pool->getDefaultFromName());

                    $sendMessage->from(new Address($fromAddr, $fromName));

                    if (empty($sendMessage->getReplyTo())) {
                        $defaultReplyTo = $this->pool->getDefaultReplyTo();
                        if ($defaultReplyTo) {
                            $sendMessage->replyTo($defaultReplyTo);
                        }
                    }

                    $sendEnvelope = new Envelope(new Address($fromAddr), $envelope->getRecipients());
                }

                $transport = $this->pool->buildTransportForAccount($account);
                $transport->send($sendMessage, $sendEnvelope);

                $this->pool->recordSuccess($account['id']);

                return;
            } catch (\Throwable $e) {
                $lastError = $e;
                $this->pool->recordFailure($account['id'], $e->getMessage());
                Log::warning('SmtpPoolTransport failed on account ' . ($account['username'] ?? $account['id']) . ': ' . $e->getMessage());
            }
        }

        // Fallback to .env default SMTP mailer (e.g. DomaiNesia) if enabled
        if ($this->pool->shouldFallbackToEnv()) {
            try {
                $fallbackTransport = Mail::mailer('smtp')->getSymfonyTransport();
                $fallbackTransport->send($message->getOriginalMessage(), $message->getEnvelope());

                return;
            } catch (\Throwable $fallbackEx) {
                Log::error('SmtpPoolTransport .env fallback also failed: ' . $fallbackEx->getMessage());
                throw new TransportException(
                    'Semua akun SMTP Pool gagal/penuh dan fallback .env juga gagal: ' . $fallbackEx->getMessage(),
                    0,
                    $fallbackEx
                );
            }
        }

        if ($lastError) {
            throw new TransportException(
                'Semua akun SMTP Pool gagal mengirim email: ' . $lastError->getMessage(),
                0,
                $lastError
            );
        }

        throw new TransportException('Tidak ada akun SMTP Pool aktif yang tersedia (kuota penuh atau sedang cooldown).');
    }

    public function __toString(): string
    {
        return 'smtp_pool://admin';
    }
}
