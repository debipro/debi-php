<?php

declare(strict_types=1);

namespace Debi\Tests\Service;

use Debi\HttpClient\Response;
use Debi\Resource\Account;
use Debi\Service\AccountService;
use PHPUnit\Framework\Attributes\Test;

final class AccountServiceTest extends ServiceTestCase
{
    private AccountService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AccountService($this->requestor);
    }

    #[Test]
    public function retrieve_hydrates_the_account(): void
    {
        $this->queueObject('account', 'AC123', extra: ['name' => 'Acme']);

        $account = $this->service->retrieve();

        $this->assertInstanceOf(Account::class, $account);
        $this->assertSame('Acme', $account->name);
        $this->assertCalled('GET', '/v1/account');
    }

    #[Test]
    public function update_puts_the_params_and_accepts_an_empty_204(): void
    {
        $this->http->queue(new Response(204, '', []));

        $this->service->update(['name' => 'Acme SA']);

        $this->assertCalled('PUT', '/v1/account');
        $this->assertSame('{"name":"Acme SA"}', $this->http->lastCall()['body']);
    }

    #[Test]
    public function available_payment_methods_are_keyed_by_type(): void
    {
        $this->queueRaw(['card' => ['enabled' => true], 'cbu' => ['enabled' => false]]);

        $methods = $this->service->availablePaymentMethods();

        $this->assertTrue($methods->card->enabled);
        $this->assertCalled('GET', '/v1/account/payment_methods');
    }
}
