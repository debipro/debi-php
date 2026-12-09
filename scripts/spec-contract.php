<?php

declare(strict_types=1);

/*
 * Reduce the published Debi OpenAPI spec to the contract this SDK is tested
 * against: every operation (method + path) and every resource schema's field
 * names. Written to tests/Spec/openapi-contract.json, which the tests in
 * tests/Spec compare the SDK against.
 *
 *     php scripts/spec-contract.php sync [--ref=main] [--from=path/to/spec1.json]
 *     php scripts/spec-contract.php check [--ref=main]
 *
 * `sync` rewrites the committed contract. `check` exits 1 when the published
 * spec no longer matches it, without writing anything.
 */

const REPOSITORY = 'debipro/openapi';
const SPEC_PATH = 'openapi/spec1.json';
const CONTRACT_FILE = __DIR__ . '/../tests/Spec/openapi-contract.json';
const HTTP_METHODS = ['get', 'post', 'put', 'patch', 'delete'];

exit(main($argv));

/**
 * @param list<string> $argv
 */
function main(array $argv): int
{
    $command = $argv[1] ?? '';
    $options = parseOptions(array_slice($argv, 2));

    if (!in_array($command, ['sync', 'check'], true)) {
        fwrite(STDERR, "Usage: php scripts/spec-contract.php sync|check [--ref=main] [--from=spec1.json]\n");
        return 2;
    }

    if (isset($options['from'])) {
        $source = ['file' => basename($options['from'])];
        $spec = decode(readFrom($options['from']));
    } else {
        $commit = resolveCommit($options['ref'] ?? 'main');
        $source = ['repository' => REPOSITORY, 'commit' => $commit];
        $spec = decode(readFrom('https://raw.githubusercontent.com/' . REPOSITORY . "/{$commit}/" . SPEC_PATH));
    }

    $contract = ['source' => $source + ['spec_version' => $spec['info']['version'] ?? null]] + extractContract($spec);

    if ($command === 'sync') {
        file_put_contents(CONTRACT_FILE, encode($contract));
        fwrite(STDOUT, 'Wrote ' . realpath(CONTRACT_FILE) . "\n");
        return 0;
    }

    $committed = decode(readFrom(CONTRACT_FILE));
    $differences = describeDifferences($committed, $contract);
    if ($differences === []) {
        fwrite(STDOUT, "The SDK contract matches the published spec.\n");
        return 0;
    }

    fwrite(STDOUT, "The published spec changed since the SDK contract was synced:\n\n");
    foreach ($differences as $line) {
        fwrite(STDOUT, "  {$line}\n");
    }
    fwrite(STDOUT, "\nRun `composer spec:sync`, then make tests/Spec pass.\n");
    return 1;
}

/**
 * @param array<string,mixed> $spec
 * @return array{operations: array<string, array<string,mixed>>, schemas: array<string, array<string,mixed>>}
 */
function extractContract(array $spec): array
{
    $operations = [];
    foreach ($spec['paths'] ?? [] as $path => $pathItem) {
        foreach ($pathItem as $method => $operation) {
            if (!in_array($method, HTTP_METHODS, true)) {
                continue;
            }
            $id = $operation['operationId'] ?? strtoupper($method) . ' ' . $path;
            $operations[$id] = ['method' => strtoupper($method), 'path' => $path]
                + (!empty($operation['deprecated']) ? ['deprecated' => true] : []);
        }
    }
    ksort($operations);

    $schemas = [];
    foreach ($spec['components']['schemas'] ?? [] as $name => $schema) {
        // Upper-case names are the resource schemas; the lower-case ones are
        // shared field fragments and response wrappers.
        if (!ctype_upper(substr((string) $name, 0, 1)) || !is_array($schema['properties'] ?? null)) {
            continue;
        }
        $properties = array_keys($schema['properties']);
        sort($properties);
        $deprecated = array_keys(array_filter(
            $schema['properties'],
            static fn (mixed $property): bool => is_array($property) && !empty($property['deprecated']),
        ));
        sort($deprecated);
        $schemas[$name] = ['properties' => $properties] + ($deprecated !== [] ? ['deprecated' => $deprecated] : []);
    }
    ksort($schemas);

    return ['operations' => $operations, 'schemas' => $schemas];
}

/**
 * @param array<string,mixed> $before
 * @param array<string,mixed> $after
 * @return list<string>
 */
function describeDifferences(array $before, array $after): array
{
    $lines = [];
    foreach (['operations', 'schemas'] as $section) {
        $old = $before[$section] ?? [];
        $new = $after[$section] ?? [];
        foreach (array_diff_key($new, $old) as $key => $_) {
            $lines[] = "+ {$section}.{$key}";
        }
        foreach (array_diff_key($old, $new) as $key => $_) {
            $lines[] = "- {$section}.{$key}";
        }
        foreach (array_intersect_key($new, $old) as $key => $value) {
            if ($value === $old[$key]) {
                continue;
            }
            if ($section === 'operations') {
                $lines[] = "~ operations.{$key}: " . json_encode($old[$key]) . ' => ' . json_encode($value);
                continue;
            }
            foreach (['properties', 'deprecated'] as $list) {
                foreach (array_diff($value[$list] ?? [], $old[$key][$list] ?? []) as $field) {
                    $lines[] = "+ schemas.{$key}.{$list}: {$field}";
                }
                foreach (array_diff($old[$key][$list] ?? [], $value[$list] ?? []) as $field) {
                    $lines[] = "- schemas.{$key}.{$list}: {$field}";
                }
            }
        }
    }
    return $lines;
}

function resolveCommit(string $ref): string
{
    $sha = trim(readFrom(
        'https://api.github.com/repos/' . REPOSITORY . '/commits/' . rawurlencode($ref),
        ['Accept: application/vnd.github.sha'],
    ));
    if (preg_match('/^[0-9a-f]{40}$/', $sha) !== 1) {
        throw new RuntimeException("Could not resolve '{$ref}' in " . REPOSITORY . ".");
    }
    return $sha;
}

/**
 * @param list<string> $headers
 */
function readFrom(string $location, array $headers = []): string
{
    $context = stream_context_create(['http' => [
        'header' => array_merge(['User-Agent: debi-php-spec-contract'], $headers),
        'timeout' => 30,
    ]]);
    $contents = @file_get_contents($location, false, $context);
    if ($contents === false) {
        throw new RuntimeException("Could not read {$location}.");
    }
    return $contents;
}

/**
 * @return array<string,mixed>
 */
function decode(string $json): array
{
    $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($decoded)) {
        throw new RuntimeException('Expected a JSON object.');
    }
    return $decoded;
}

/**
 * @param array<string,mixed> $contract
 */
function encode(array $contract): string
{
    return json_encode($contract, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
}

/**
 * @param list<string> $arguments
 * @return array<string,string>
 */
function parseOptions(array $arguments): array
{
    $options = [];
    foreach ($arguments as $argument) {
        if (preg_match('/^--([a-z]+)=(.+)$/', $argument, $match) === 1) {
            $options[$match[1]] = $match[2];
        }
    }
    return $options;
}
