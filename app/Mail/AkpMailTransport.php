<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Mengirim email lewat layanan AKP Mail (mail-server-AKP): POST {MAILSVC_URL}/api/v1/emails dengan token aplikasi.
 * Dipakai dengan MAIL_MAILER=akpmail; Mailable Laravel biasa tidak perlu diubah.
 */
class AkpMailTransport extends AbstractTransport
{
    public function __construct(private string $url, private string $token)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        /** @var Email $email */
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $to = array_map(fn (Address $a) => $a->getAddress(), $email->getTo());

        $res = Http::withToken($this->token)->acceptJson()->timeout(15)->post(rtrim($this->url, '/').'/api/v1/emails', [
            'to' => $to,
            'subject' => (string) $email->getSubject(),
            'html' => (string) ($email->getHtmlBody() ?? nl2br(e((string) $email->getTextBody()))),
        ]);

        if (! $res->successful()) {
            throw new TransportException('AKP Mail menolak: HTTP '.$res->status().' '.mb_substr($res->body(), 0, 200));
        }
    }

    public function __toString(): string
    {
        return 'akpmail';
    }
}
