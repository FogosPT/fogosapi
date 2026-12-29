<?php

namespace App\Mail;

use App\Tools\DiscordTool;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Log;

/**
 * Tells the ops address that the ANEPC feed stopped updating. Sent once per
 * outage, so a failed delivery is retried before giving up.
 */
class AnepcFeedStale extends Mailable
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param string $since last ANEPC data, Lisbon time, already formatted
     */
    public function __construct(public string $since)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'ANEPC sem atualizar desde '.$this->since);
    }

    public function content(): Content
    {
        return new Content(text: 'emails.anepc-feed-stale');
    }

    /**
     * @return int[] seconds before each retry
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function failed(\Throwable $e): void
    {
        Log::error('ANEPC stale email failed: '.$e->getMessage());
        DiscordTool::postError('Não foi possível enviar o email a avisar que a ANEPC está sem atualizar (ver log)');
    }
}
