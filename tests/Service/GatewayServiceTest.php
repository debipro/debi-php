<?php

declare(strict_types=1);

namespace Debi\Tests\Service;

use Debi\Resource\Gateway;
use Debi\Service\GatewayService;
use PHPUnit\Framework\Attributes\Test;

final class GatewayServiceTest extends ServiceTestCase
{
    private const ID = 'GWBZqKYEK7Y2';

    private GatewayService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new GatewayService($this->requestor);
    }

    #[Test]
    public function all_hits_the_collection_endpoint(): void
    {
        $this->queueEmptyList();
        $this->service->all();
        $this->assertCalled('GET', '/v1/gateways');
    }

    #[Test]
    public function retrieve_create_and_update_return_gateways(): void
    {
        $this->queueObject('gateway', self::ID);
        $this->assertInstanceOf(Gateway::class, $this->service->retrieve(self::ID));
        $this->assertCalled('GET', '/v1/gateways/' . self::ID);

        $this->queueObject('gateway', self::ID, 201);
        $this->assertInstanceOf(Gateway::class, $this->service->create(['provider' => 'cbu_galicia']));
        $this->assertCalled('POST', '/v1/gateways');

        $this->queueObject('gateway', self::ID);
        $this->assertInstanceOf(Gateway::class, $this->service->update(self::ID, ['number_bank_retries' => 2]));
        $this->assertCalled('PUT', '/v1/gateways/' . self::ID);
    }

    #[Test]
    public function create_mercado_pago_posts_the_credentials_to_its_own_path(): void
    {
        $this->queueObject('gateway', self::ID, 201);

        $gateway = $this->service->createMercadoPago(['access_token' => 'APP_USR-1', 'public_key' => 'APP_USR-2']);

        $this->assertInstanceOf(Gateway::class, $gateway);
        $this->assertCalled('POST', '/v1/gateways/mercado-pago');
        $this->assertSame('{"access_token":"APP_USR-1","public_key":"APP_USR-2"}', $this->http->lastCall()['body']);
    }

    #[Test]
    public function enable_and_disable_use_action_endpoints(): void
    {
        $this->queueObject('gateway', self::ID);
        $this->service->enable(self::ID);
        $this->assertCalled('POST', '/v1/gateways/' . self::ID . '/actions/enable');

        $this->queueObject('gateway', self::ID);
        $this->service->disable(self::ID);
        $this->assertCalled('POST', '/v1/gateways/' . self::ID . '/actions/disable');
    }
}
