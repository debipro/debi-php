<?php

declare(strict_types=1);

namespace Debi\Tests\Spec;

/**
 * The slice of the published Debi OpenAPI spec this SDK is held to, as
 * written by `composer spec:sync` into openapi-contract.json.
 */
final class SpecContract
{
    /** @var array{operations: array<string, array{method: string, path: string, deprecated?: bool}>, schemas: array<string, array{properties: list<string>, deprecated?: list<string>}>}|null */
    private static ?array $contract = null;

    /**
     * @return array<string, array{method: string, path: string, deprecated?: bool}>
     */
    public static function operations(): array
    {
        return self::load()['operations'];
    }

    /**
     * @return array<string, array{properties: list<string>, deprecated?: list<string>}>
     */
    public static function schemas(): array
    {
        return self::load()['schemas'];
    }

    /**
     * @return array{operations: array<string, array{method: string, path: string, deprecated?: bool}>, schemas: array<string, array{properties: list<string>, deprecated?: list<string>}>}
     */
    private static function load(): array
    {
        return self::$contract ??= json_decode(
            (string) file_get_contents(__DIR__ . '/openapi-contract.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
    }
}
