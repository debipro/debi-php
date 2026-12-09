<?php

declare(strict_types=1);

namespace Debi\Tests\Service;

use Debi\Resource\Event;
use Debi\Resource\WebhookMessage;
use Debi\Service\EventService;
use PHPUnit\Framework\Attributes\Test;

final class EventServiceTest extends ServiceTestCase
{
    private const ID = 'EV1rRDBDOEJM';

    private EventService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new EventService($this->requestor);
    }

    #[Test]
    public function all_hits_the_collection_endpoint(): void
    {
        $this->queueEmptyList();
        $this->service->all(['type' => 'payment.succeeded']);
        $this->assertCalled('GET', '/v1/events?type=payment.succeeded');
    }

    #[Test]
    public function retrieve_hits_the_singular_endpoint(): void
    {
        $this->queueObject('event', self::ID);
        $this->assertInstanceOf(Event::class, $this->service->retrieve(self::ID));
        $this->assertCalled('GET', '/v1/events/' . self::ID);
    }

    #[Test]
    public function resend_returns_one_webhook_message_per_matching_endpoint(): void
    {
        $this->queueRawList([
            ['id' => 'WM1', 'object' => 'webhook-message', 'status' => 'pending'],
            ['id' => 'WM2', 'object' => 'webhook-message', 'status' => 'pending'],
        ]);

        $messages = $this->service->resend(self::ID);

        $this->assertCount(2, $messages);
        $this->assertContainsOnlyInstancesOf(WebhookMessage::class, $messages);
        $this->assertSame('WM2', $messages[1]->id);
        $this->assertCalled('POST', '/v1/events/' . self::ID . '/actions/resend');
    }
}
