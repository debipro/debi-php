<?php

declare(strict_types=1);

namespace Debi\Tests\Service;

use Debi\DebiClient;
use Debi\HttpClient\Response;
use Debi\Resource\Customer;
use Debi\Resource\Gateway;
use Debi\Resource\Mandate;
use Debi\Resource\Payment;
use Debi\Resource\Subscription;
use Debi\Tests\Support\FakeHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * State-machine actions (`POST /v1/{resource}/{id}/actions/{verb}`) answer with
 * `{"message": "..."}` or an empty 202, never with the resource. The action has
 * been applied by then, so the SDK must still hand back the declared resource.
 */
final class ActionResponseTest extends TestCase
{
    private const API_BASE = 'https://api.example.test';
    private const ID = 'id_123';

    /**
     * @return iterable<string, array{\Closure(DebiClient): mixed, string, string, class-string, Response}>
     */
    public static function actionProvider(): iterable
    {
        $message = new Response(200, '{"message":"Done successfully"}', []);
        $accepted = new Response(202, '', []);

        yield 'subscriptions.cancel' => [fn (DebiClient $debi) => $debi->subscriptions->cancel(self::ID, ['idempotency_key' => 'idem_1']), 'subscriptions', 'subscription', Subscription::class, $message];
        yield 'subscriptions.pause' => [fn (DebiClient $debi) => $debi->subscriptions->pause(self::ID, ['idempotency_key' => 'idem_1']), 'subscriptions', 'subscription', Subscription::class, $message];
        yield 'subscriptions.resume' => [fn (DebiClient $debi) => $debi->subscriptions->resume(self::ID, ['idempotency_key' => 'idem_1']), 'subscriptions', 'subscription', Subscription::class, $message];
        yield 'payments.confirm' => [fn (DebiClient $debi) => $debi->payments->confirm(self::ID, ['idempotency_key' => 'idem_1']), 'payments', 'payment', Payment::class, $message];
        yield 'payments.cancel' => [fn (DebiClient $debi) => $debi->payments->cancel(self::ID, ['idempotency_key' => 'idem_1']), 'payments', 'payment', Payment::class, $message];
        yield 'payments.retry' => [fn (DebiClient $debi) => $debi->payments->retry(self::ID, ['idempotency_key' => 'idem_1']), 'payments', 'payment', Payment::class, $message];
        yield 'payments.stopAutoRetrying' => [fn (DebiClient $debi) => $debi->payments->stopAutoRetrying(self::ID, ['idempotency_key' => 'idem_1']), 'payments', 'payment', Payment::class, $message];
        yield 'customers.archive' => [fn (DebiClient $debi) => $debi->customers->archive(self::ID, ['idempotency_key' => 'idem_1']), 'customers', 'customer', Customer::class, $message];
        yield 'customers.restore' => [fn (DebiClient $debi) => $debi->customers->restore(self::ID, ['idempotency_key' => 'idem_1']), 'customers', 'customer', Customer::class, $message];
        yield 'gateways.enable' => [fn (DebiClient $debi) => $debi->gateways->enable(self::ID, ['idempotency_key' => 'idem_1']), 'gateways', 'gateway', Gateway::class, $message];
        yield 'gateways.disable' => [fn (DebiClient $debi) => $debi->gateways->disable(self::ID, ['idempotency_key' => 'idem_1']), 'gateways', 'gateway', Gateway::class, $message];
        yield 'mandates.revoke' => [fn (DebiClient $debi) => $debi->mandates->revoke(self::ID, ['idempotency_key' => 'idem_1']), 'mandates', 'mandate', Mandate::class, $accepted];
        yield 'mandates.restore' => [fn (DebiClient $debi) => $debi->mandates->restore(self::ID, ['idempotency_key' => 'idem_1']), 'mandates', 'mandate', Mandate::class, $accepted];
    }

    /**
     * @param \Closure(DebiClient): mixed $call
     * @param class-string                $expected
     */
    #[Test]
    #[DataProvider('actionProvider')]
    public function action_returns_the_resource_when_the_api_answers_without_it(
        \Closure $call,
        string $path,
        string $object,
        string $expected,
        Response $actionResponse,
    ): void {
        $http = (new FakeHttpClient())
            ->queue($actionResponse)
            ->queue(new Response(200, json_encode(['data' => ['id' => self::ID, 'object' => $object]], JSON_THROW_ON_ERROR), []));
        $debi = new DebiClient(['api_key' => 'sk_test', 'api_base' => self::API_BASE, 'http_client' => $http]);

        $result = $call($debi);

        $this->assertInstanceOf($expected, $result);
        $this->assertSame(self::ID, $result->id);
        $this->assertCount(2, $http->calls);
        $this->assertSame('POST', $http->calls[0]['method']);
        $this->assertSame('GET', $http->calls[1]['method']);
        $this->assertSame(self::API_BASE . "/v1/{$path}/" . self::ID, $http->calls[1]['url']);
        $this->assertArrayNotHasKey('Idempotency-Key', $http->calls[1]['headers']);
    }

    #[Test]
    public function action_returns_the_resource_the_api_sends_without_refetching(): void
    {
        $http = (new FakeHttpClient())
            ->queue(new Response(200, json_encode(['data' => ['id' => self::ID, 'object' => 'subscription', 'status' => 'paused']], JSON_THROW_ON_ERROR), []));
        $debi = new DebiClient(['api_key' => 'sk_test', 'api_base' => self::API_BASE, 'http_client' => $http]);

        $subscription = $debi->subscriptions->pause(self::ID);

        $this->assertInstanceOf(Subscription::class, $subscription);
        $this->assertSame('paused', $subscription->status);
        $this->assertCount(1, $http->calls);
    }
}
