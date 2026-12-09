<?php

declare(strict_types=1);

namespace Debi\Tests\Spec;

use Debi\Resource;
use Debi\Util\Util;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Holds every resource class's `@property` list to the fields its OpenAPI
 * schema declares, so IDE completion and the unknown-field warning in
 * {@see \Debi\DebiObject::__get()} reflect what the API actually returns.
 */
final class ResourcePropertiesTest extends TestCase
{
    /** @var array<class-string, string> */
    private const SCHEMAS = [
        Resource\Account::class => 'Account',
        Resource\CreditCardBin::class => 'CreditCardBin',
        Resource\WebhookMessage::class => 'WebhookMessage',
        Resource\BillingPortalConfiguration::class => 'BillingPortalConfiguration',
        Resource\BillingPortalSession::class => 'BillingPortalSession',
        Resource\Customer::class => 'Customer',
        Resource\Event::class => 'Event',
        Resource\Export::class => 'Export',
        Resource\Gateway::class => 'Gateway',
        Resource\Import::class => 'Import',
        Resource\Link::class => 'Link',
        Resource\Mandate::class => 'Mandate',
        Resource\Payment::class => 'Payment',
        Resource\PaymentMethod::class => 'PaymentMethod',
        Resource\Refund::class => 'Refund',
        Resource\Session::class => 'Session',
        Resource\Subscription::class => 'Subscription',
        Resource\WebhookEndpoint::class => 'Webhook',
    ];

    #[Test]
    public function every_hydrated_resource_class_names_its_schema(): void
    {
        $resourceClasses = array_values((new \ReflectionClassConstant(Util::class, 'RESOURCE_MAP'))->getValue());

        $this->assertSame(
            [],
            array_values(array_diff($resourceClasses, array_keys(self::SCHEMAS))),
            'Map these resource classes to their OpenAPI schema in ResourcePropertiesTest::SCHEMAS.',
        );
    }

    /**
     * @return iterable<string, array{class-string, string}>
     */
    public static function resourceProvider(): iterable
    {
        foreach (self::SCHEMAS as $class => $schema) {
            yield $schema => [$class, $schema];
        }
    }

    /**
     * @param class-string $class
     */
    #[Test]
    #[DataProvider('resourceProvider')]
    public function property_list_matches_the_schema_fields(string $class, string $schema): void
    {
        $specFields = SpecContract::schemas()[$schema]['properties'] ?? null;
        $this->assertNotNull($specFields, "The spec has no '{$schema}' schema.");

        $documented = array_keys(self::documentedProperties($class));

        $this->assertSame(
            [[], []],
            [
                array_values(array_diff($specFields, $documented)),
                array_values(array_diff($documented, $specFields)),
            ],
            "{$class} @property list differs from the '{$schema}' schema as [missing, not in spec].",
        );
    }

    /**
     * @param class-string $class
     */
    #[Test]
    #[DataProvider('resourceProvider')]
    public function deprecated_schema_fields_are_documented_as_deprecated(string $class, string $schema): void
    {
        $deprecated = SpecContract::schemas()[$schema]['deprecated'] ?? [];
        $documented = self::documentedProperties($class);

        $undocumented = array_values(array_filter(
            $deprecated,
            static fn (string $field): bool => stripos($documented[$field] ?? '', 'deprecated') === false,
        ));

        $this->assertSame(
            [],
            $undocumented,
            "Mention 'Deprecated' in the @property description of these {$class} fields.",
        );
    }

    /**
     * @param class-string $class
     * @return array<string, string> property name => description after the name
     */
    private static function documentedProperties(string $class): array
    {
        preg_match_all(
            '/@property(?:-read)?\s+[^$\n]*\$(\w+)([^\n]*)/',
            (string) (new \ReflectionClass($class))->getDocComment(),
            $matches,
            PREG_SET_ORDER,
        );

        $properties = [];
        foreach ($matches as $match) {
            $properties[$match[1]] = trim($match[2]);
        }
        return $properties;
    }
}
