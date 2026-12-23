<?php

namespace App\Mail\Transports;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\MessageConverter;
use Throwable;

class BrevoApiTransport extends AbstractTransport
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    public function __construct(private string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new TransportException('BREVO_API_KEY is not configured.');
        }

        $original = $message->getOriginalMessage();
        if (! $original instanceof Message) {
            throw new TransportException('Unsupported raw message format for Brevo API transport.');
        }

        $email = MessageConverter::toEmail($original);

        $fromAddresses = $email->getFrom();
        $sender = $fromAddresses[0] ?? $message->getEnvelope()->getSender();

        $payload = [
            'sender' => $this->formatAddress($sender),
            'to' => array_values(array_map(
                fn (Address $address) => $this->formatAddress($address),
                $email->getTo() ?: $message->getEnvelope()->getRecipients()
            )),
            'subject' => (string) ($email->getSubject() ?? 'Diário Gastronômico'),
        ];

        $cc = $email->getCc();
        if ($cc !== []) {
            $payload['cc'] = array_values(array_map(fn (Address $address) => $this->formatAddress($address), $cc));
        }

        $bcc = $email->getBcc();
        if ($bcc !== []) {
            $payload['bcc'] = array_values(array_map(fn (Address $address) => $this->formatAddress($address), $bcc));
        }

        $replyTo = $email->getReplyTo();
        if ($replyTo !== []) {
            $payload['replyTo'] = $this->formatAddress($replyTo[0]);
        }

        $htmlBody = $email->getHtmlBody();
        if (is_string($htmlBody) && trim($htmlBody) !== '') {
            $payload['htmlContent'] = $htmlBody;
        }

        $textBody = $email->getTextBody();
        if (is_string($textBody) && trim($textBody) !== '') {
            $payload['textContent'] = $textBody;
        }

        if (! isset($payload['htmlContent']) && ! isset($payload['textContent'])) {
            $payload['textContent'] = ' ';
        }

        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->withHeaders([
                    'api-key' => $this->apiKey,
                ])
                ->post(self::ENDPOINT, $payload);
        } catch (Throwable $exception) {
            throw new TransportException(
                'Failed to reach Brevo HTTPS API: '.$exception->getMessage(),
                0,
                $exception
            );
        }

        if ($response->failed()) {
            throw new TransportException(sprintf(
                'Brevo HTTPS API rejected email (HTTP %d): %s',
                $response->status(),
                $response->body()
            ));
        }
    }

    public function __toString(): string
    {
        return 'brevo+api://api.brevo.com';
    }

    /**
     * @return array{email: string, name?: string}
     */
    private function formatAddress(Address $address): array
    {
        $formatted = [
            'email' => $address->getAddress(),
        ];

        if ($address->getName() !== '') {
            $formatted['name'] = $address->getName();
        }

        return $formatted;
    }
}
