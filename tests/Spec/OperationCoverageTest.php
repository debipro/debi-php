<?php

declare(strict_types=1);

namespace Debi\Tests\Spec;

use Debi\DebiClient;
use Debi\HttpClient\Response;
use Debi\Tests\Support\FakeHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Holds the SDK to every operation in the published OpenAPI spec: each
 * `operationId` must map to an SDK method, and calling that method must send
 * the spec's HTTP method to the spec's path.
 */
final class OperationCoverageTest extends TestCase
{
    private const API_BASE = 'https://api.example.test';
    private const ID = 'id_123';

    /**
     * @return array<string, \Closure(DebiClient): mixed>
     */
    private static function sdkMethods(): array
    {
        $id = self::ID;

        return [
            'AccountGetAccount' => fn (DebiClient $debi) => $debi->account->retrieve(),
            'AccountGetAvailablePaymentMethods' => fn (DebiClient $debi) => $debi->account->availablePaymentMethods(),
            'AccountUpdateAccount' => fn (DebiClient $debi) => $debi->account->update([]),

            'BillingPortalConfigurationsCreate' => fn (DebiClient $debi) => $debi->billingPortalConfigurations->create([]),
            'BillingPortalConfigurationsList' => fn (DebiClient $debi) => $debi->billingPortalConfigurations->all(),
            'BillingPortalConfigurationsRetrieve' => fn (DebiClient $debi) => $debi->billingPortalConfigurations->retrieve($id),
            'BillingPortalConfigurationsUpdate' => fn (DebiClient $debi) => $debi->billingPortalConfigurations->update($id, []),
            'BillingPortalSessionsCreate' => fn (DebiClient $debi) => $debi->billingPortalSessions->create([]),

            'CustomersArchiveCustomer' => fn (DebiClient $debi) => $debi->customers->archive($id),
            'CustomersCreateCustomer' => fn (DebiClient $debi) => $debi->customers->create([]),
            'CustomersGetCustomer' => fn (DebiClient $debi) => $debi->customers->retrieve($id),
            'CustomersGetCustomers' => fn (DebiClient $debi) => $debi->customers->all(),
            'CustomersRestoreCustomer' => fn (DebiClient $debi) => $debi->customers->restore($id),
            'CustomersSearch' => fn (DebiClient $debi) => $debi->customers->search([]),
            'CustomersUpdateCustomer' => fn (DebiClient $debi) => $debi->customers->update($id, []),
            'listCustomerPaymentMethods' => fn (DebiClient $debi) => $debi->customers->paymentMethods($id),

            'EventsGetEvent' => fn (DebiClient $debi) => $debi->events->retrieve($id),
            'EventsResendEvent' => fn (DebiClient $debi) => $debi->events->resend($id),
            'GetEvents' => fn (DebiClient $debi) => $debi->events->all(),

            'createExport' => fn (DebiClient $debi) => $debi->exports->create([]),
            'listExports' => fn (DebiClient $debi) => $debi->exports->all(),
            'retrieveExport' => fn (DebiClient $debi) => $debi->exports->retrieve($id),

            'GatewaysCreateGateway' => fn (DebiClient $debi) => $debi->gateways->create([]),
            'GatewaysCreateMercadoPagoGateway' => fn (DebiClient $debi) => $debi->gateways->createMercadoPago([]),
            'GatewaysGetGateway' => fn (DebiClient $debi) => $debi->gateways->retrieve($id),
            'GatewaysUpdateGateway' => fn (DebiClient $debi) => $debi->gateways->update($id, []),
            'GetGateways' => fn (DebiClient $debi) => $debi->gateways->all(),
            'disableGateway' => fn (DebiClient $debi) => $debi->gateways->disable($id),
            'enableGateway' => fn (DebiClient $debi) => $debi->gateways->enable($id),

            'GetImports' => fn (DebiClient $debi) => $debi->imports->all(),
            'ImportsCancelImport' => fn (DebiClient $debi) => $debi->imports->cancel($id),
            'ImportsGetImport' => fn (DebiClient $debi) => $debi->imports->retrieve($id),
            'ImportsProcessImport' => fn (DebiClient $debi) => $debi->imports->process($id),
            'ImportsListImportRows' => fn (DebiClient $debi) => $debi->imports->rows($id),
            'PostImport' => fn (DebiClient $debi) => $debi->imports->create([]),

            'LinksCreateLink' => fn (DebiClient $debi) => $debi->links->create([]),
            'LinksDeleteLink' => fn (DebiClient $debi) => $debi->links->delete($id),
            'LinksGetLink' => fn (DebiClient $debi) => $debi->links->retrieve($id),
            'LinksGetLinks' => fn (DebiClient $debi) => $debi->links->all(),
            'LinksSendToCustomers' => fn (DebiClient $debi) => $debi->links->sendToCustomers($id),
            'LinksUpdateLink' => fn (DebiClient $debi) => $debi->links->update($id, []),

            'GetMandates' => fn (DebiClient $debi) => $debi->mandates->all(),
            'MandatesGetMandate' => fn (DebiClient $debi) => $debi->mandates->retrieve($id),
            'MandatesPostMandate' => fn (DebiClient $debi) => $debi->mandates->create([]),
            'MandatesRestoreMandate' => fn (DebiClient $debi) => $debi->mandates->restore($id),
            'MandatesRevokeMandate' => fn (DebiClient $debi) => $debi->mandates->revoke($id),
            'MandatesSearch' => fn (DebiClient $debi) => $debi->mandates->search([]),
            'MandatesUpdateMandate' => fn (DebiClient $debi) => $debi->mandates->update($id, []),

            'PaymentMethodsCreatePaymentMethod' => fn (DebiClient $debi) => $debi->paymentMethods->create([]),
            'PaymentMethodsGetPaymentMethod' => fn (DebiClient $debi) => $debi->paymentMethods->retrieve($id),
            'PaymentMethodsGetPaymentMethods' => fn (DebiClient $debi) => $debi->paymentMethods->all(),
            'PaymentMethodsLookupCreditCardBin' => fn (DebiClient $debi) => $debi->paymentMethods->lookupBin('450799'),
            'PaymentMethodsSearch' => fn (DebiClient $debi) => $debi->paymentMethods->search([]),
            'attachPaymentMethodToCustomer' => fn (DebiClient $debi) => $debi->paymentMethods->attach($id, 'CS_123'),
            'detachPaymentMethodFromCustomer' => fn (DebiClient $debi) => $debi->paymentMethods->detach($id),

            'PaymentsCancelPayment' => fn (DebiClient $debi) => $debi->payments->cancel($id),
            'PaymentsCreatePayment' => fn (DebiClient $debi) => $debi->payments->create([]),
            'PaymentsGetPayment' => fn (DebiClient $debi) => $debi->payments->retrieve($id),
            'PaymentsGetPayments' => fn (DebiClient $debi) => $debi->payments->all(),
            'PaymentsRetryPayment' => fn (DebiClient $debi) => $debi->payments->retry($id),
            'PaymentsSearch' => fn (DebiClient $debi) => $debi->payments->search([]),
            'PaymentsStopAutoRetryingPayment' => fn (DebiClient $debi) => $debi->payments->stopAutoRetrying($id),
            'PaymentsUpdatePayment' => fn (DebiClient $debi) => $debi->payments->update($id, []),
            'confirmPayment' => fn (DebiClient $debi) => $debi->payments->confirm($id),
            'getPaymentTransaction' => fn (DebiClient $debi) => $debi->payments->transaction($id),
            'getPaymentTransactionMatchCandidates' => fn (DebiClient $debi) => $debi->payments->transactionMatchCandidates($id),
            'matchPaymentTransaction' => fn (DebiClient $debi) => $debi->payments->transactionMatch($id, []),

            'RefundsCreateRefund' => fn (DebiClient $debi) => $debi->refunds->create([]),
            'RefundsGetRefund' => fn (DebiClient $debi) => $debi->refunds->retrieve($id),
            'RefundsGetRefunds' => fn (DebiClient $debi) => $debi->refunds->all(),

            'SessionsCreateSession' => fn (DebiClient $debi) => $debi->sessions->create([]),
            'SessionsGetSession' => fn (DebiClient $debi) => $debi->sessions->retrieve($id),

            'SubscriptionsCancelSubscription' => fn (DebiClient $debi) => $debi->subscriptions->cancel($id),
            'SubscriptionsCreateSubscription' => fn (DebiClient $debi) => $debi->subscriptions->create([]),
            'SubscriptionsGetSubscription' => fn (DebiClient $debi) => $debi->subscriptions->retrieve($id),
            'SubscriptionsGetSubscriptions' => fn (DebiClient $debi) => $debi->subscriptions->all(),
            'SubscriptionsPauseSubscription' => fn (DebiClient $debi) => $debi->subscriptions->pause($id),
            'SubscriptionsResumeSubscription' => fn (DebiClient $debi) => $debi->subscriptions->resume($id),
            'SubscriptionsSearch' => fn (DebiClient $debi) => $debi->subscriptions->search([]),
            'SubscriptionsUpdateSubscription' => fn (DebiClient $debi) => $debi->subscriptions->update($id, []),

            'WebhooksCreateWebhook' => fn (DebiClient $debi) => $debi->webhookEndpoints->create([]),
            'WebhooksDeleteWebhook' => fn (DebiClient $debi) => $debi->webhookEndpoints->delete($id),
            'WebhooksGetWebhook' => fn (DebiClient $debi) => $debi->webhookEndpoints->retrieve($id),
            'WebhooksGetWebhookMessages' => fn (DebiClient $debi) => $debi->webhookEndpoints->messages($id),
            'WebhooksResendWebhookMessage' => fn (DebiClient $debi) => $debi->webhookEndpoints->resendMessage($id),
            'WebhooksGetWebhooks' => fn (DebiClient $debi) => $debi->webhookEndpoints->all(),
            'WebhooksUpdateWebhook' => fn (DebiClient $debi) => $debi->webhookEndpoints->update($id, []),
        ];
    }

    #[Test]
    public function every_spec_operation_has_an_sdk_method(): void
    {
        $specOperations = array_keys(SpecContract::operations());
        $sdkOperations = array_keys(self::sdkMethods());

        $missing = array_values(array_diff($specOperations, $sdkOperations));
        $removed = array_values(array_diff($sdkOperations, $specOperations));

        $this->assertSame(
            [[], []],
            [$missing, $removed],
            "Spec operations without an SDK method:\n  " . implode("\n  ", $missing)
            . "\nSDK methods for operations no longer in the spec:\n  " . implode("\n  ", $removed),
        );
    }

    /**
     * @return iterable<string, array{string, \Closure(DebiClient): mixed}>
     */
    public static function sdkMethodProvider(): iterable
    {
        foreach (self::sdkMethods() as $operationId => $call) {
            yield $operationId => [$operationId, $call];
        }
    }

    /**
     * @param \Closure(DebiClient): mixed $call
     */
    #[Test]
    #[DataProvider('sdkMethodProvider')]
    public function sdk_method_sends_the_spec_operation(string $operationId, \Closure $call): void
    {
        $operation = SpecContract::operations()[$operationId] ?? null;
        if ($operation === null) {
            $this->markTestSkipped("{$operationId} is not in the spec; reported by every_spec_operation_has_an_sdk_method.");
        }

        $http = (new FakeHttpClient())
            ->queue(new Response(200, '{"data":[]}', []))
            ->queue(new Response(200, '{"data":[]}', []));
        $debi = new DebiClient(['api_key' => 'sk_test', 'api_base' => self::API_BASE, 'http_client' => $http]);

        try {
            $call($debi);
        } catch (\TypeError|\UnexpectedValueException) {
            // Only the outgoing request matters here; the stubbed response
            // does not hydrate into every method's return type.
        }

        $request = $http->calls[0];
        $this->assertSame(
            [$operation['method'], self::API_BASE . str_replace('{id}', self::ID, $operation['path'])],
            [$request['method'], strtok($request['url'], '?')],
            "{$operationId} must send {$operation['method']} {$operation['path']}.",
        );
    }
}
