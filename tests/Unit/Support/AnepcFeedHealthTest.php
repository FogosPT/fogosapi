<?php

namespace Tests\Unit\Support;

use App\Mail\AnepcFeedStale;
use App\Support\AnepcFeedHealth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AnepcFeedHealthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-10-26 15:00:00', 'Europe/Lisbon'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** @test */
    public function it_is_stale_before_any_snapshot_is_recorded(): void
    {
        $this->assertTrue(AnepcFeedHealth::isStale());
    }

    /** @test */
    public function it_is_fresh_when_data_dos_dados_is_recent(): void
    {
        AnepcFeedHealth::record([
            ['Numero' => '1', 'DataDosDados' => $this->ms('2026-10-26 14:40:00')],
            ['Numero' => '2', 'DataDosDados' => $this->ms('2026-10-26 14:55:00')],
        ]);

        $this->assertFalse(AnepcFeedHealth::isStale());
        $this->assertSame('2026-10-26 14:55', AnepcFeedHealth::lastDataAt()->format('Y-m-d H:i'));
    }

    /** @test */
    public function it_is_stale_when_the_feed_is_frozen(): void
    {
        AnepcFeedHealth::record([
            ['Numero' => '1', 'DataDosDados' => $this->ms('2026-10-25 01:58:00')],
        ]);

        $this->assertTrue(AnepcFeedHealth::isStale());
        $this->assertNotNull(Cache::get(AnepcFeedHealth::STALE_SINCE));
    }

    /** @test */
    public function it_recovers_when_fresh_data_arrives(): void
    {
        AnepcFeedHealth::record([
            ['Numero' => '1', 'DataDosDados' => $this->ms('2026-10-25 01:58:00')],
        ]);
        $this->assertTrue(AnepcFeedHealth::isStale());

        AnepcFeedHealth::record([
            ['Numero' => '1', 'DataDosDados' => $this->ms('2026-10-26 14:58:00')],
        ]);

        $this->assertFalse(AnepcFeedHealth::isStale());
        $this->assertNull(Cache::get(AnepcFeedHealth::STALE_SINCE));
    }

    /** @test */
    public function it_falls_back_to_payload_hash_without_data_dos_dados(): void
    {
        $payload = [['Numero' => '1', 'EstadoOcorrencia' => 'Em Curso']];

        AnepcFeedHealth::record($payload);
        $this->assertFalse(AnepcFeedHealth::isStale());

        Carbon::setTestNow(Carbon::now()->addMinutes(45));
        AnepcFeedHealth::record($payload);
        $this->assertTrue(AnepcFeedHealth::isStale());

        AnepcFeedHealth::record([['Numero' => '1', 'EstadoOcorrencia' => 'Em Resolução']]);
        $this->assertFalse(AnepcFeedHealth::isStale());
    }

    /** @test */
    public function it_emails_once_per_outage(): void
    {
        Mail::fake();
        config(['services.anepc.alert_email' => 'ops@example.com']);
        $frozen = [['Numero' => '1', 'DataDosDados' => $this->ms('2026-10-26 14:00:00')]];

        AnepcFeedHealth::record($frozen);
        AnepcFeedHealth::record($frozen);

        Mail::assertQueuedCount(1);
        Mail::assertQueued(AnepcFeedStale::class, function (AnepcFeedStale $mail) {
            $mail->assertHasSubject('ANEPC sem atualizar desde 26-10-2026 14:00');
            $mail->assertSeeInText('26-10-2026 14:00');

            return $mail->hasTo('ops@example.com');
        });

        // Recovery sends nothing; the next outage emails again.
        AnepcFeedHealth::record([['Numero' => '1', 'DataDosDados' => $this->ms('2026-10-26 14:58:00')]]);
        Mail::assertQueuedCount(1);

        Carbon::setTestNow(Carbon::now()->addHour());
        AnepcFeedHealth::recordFailure();
        Mail::assertQueuedCount(2);
    }

    /** @test */
    public function a_failing_feed_only_alerts_after_the_stale_window(): void
    {
        Mail::fake();
        config(['services.anepc.alert_email' => 'ops@example.com']);
        AnepcFeedHealth::record([['Numero' => '1', 'DataDosDados' => $this->ms('2026-10-26 14:58:00')]]);

        AnepcFeedHealth::recordFailure();
        Mail::assertNothingQueued();

        Carbon::setTestNow(Carbon::now()->addMinutes(45));
        AnepcFeedHealth::recordFailure();
        Mail::assertQueuedCount(1);
    }

    /** @test */
    public function a_failure_on_a_cold_cache_waits_for_the_stale_window(): void
    {
        Mail::fake();
        config(['services.anepc.alert_email' => 'ops@example.com']);

        AnepcFeedHealth::recordFailure();
        $this->assertTrue(AnepcFeedHealth::isStale());
        Mail::assertNothingQueued();

        Carbon::setTestNow(Carbon::now()->addMinutes(45));
        AnepcFeedHealth::recordFailure();
        AnepcFeedHealth::recordFailure();

        Mail::assertQueuedCount(1);
        Mail::assertQueued(AnepcFeedStale::class, fn (AnepcFeedStale $mail) => $mail->since === '26-10-2026 15:00');
    }

    /** @test */
    public function it_does_not_email_without_an_address(): void
    {
        Mail::fake();
        config(['services.anepc.alert_email' => null]);

        AnepcFeedHealth::record([['Numero' => '1', 'DataDosDados' => $this->ms('2026-10-26 14:00:00')]]);

        $this->assertNotNull(Cache::get(AnepcFeedHealth::STALE_SINCE));
        Mail::assertNothingQueued();
    }

    /** @test */
    public function the_cloudflare_mailer_is_registered(): void
    {
        config(['cloudflare-mail.account_id' => 'acc', 'cloudflare-mail.api_token' => 'token']);

        $this->assertSame('cloudflare', (string) Mail::mailer('cloudflare')->getSymfonyTransport());
    }

    private function ms(string $lisbonTime): int
    {
        return Carbon::parse($lisbonTime, 'Europe/Lisbon')->getTimestampMs();
    }
}
