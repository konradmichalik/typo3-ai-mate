<?php

declare(strict_types=1);

/*
 * This file is part of the "typo3_ai_mate" TYPO3 CMS extension.
 *
 * (c) 2026 Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\Typo3AiMate\Support;

use function array_filter;
use function array_key_exists;
use function array_map;
use function array_values;
use function explode;
use function is_array;
use function is_string;
use function trim;

/**
 * OrderingLint.
 *
 * TYPO3 silently drops a before/after identifier that matches nothing, so the ordering
 * constraint vanishes. This finds those references. Middlewares are ordered per stack and
 * listeners per event, hence a reference only counts when it matches inside the same group.
 * A middleware before/after given as string instead of a list is dropped entirely by
 * DependencyOrderingService, so it is reported as a whole.
 *
 * @phpstan-type Finding array{kind: string, scope: string, identifier: string, relation: string, reference: string, reason: string}
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class OrderingLint
{
    private const array RELATIONS = ['before', 'after'];

    private const string NO_MATCH = 'no-match';

    private const string NOT_A_LIST = 'not-a-list';

    /**
     * @param array<array-key, mixed> $stacks stack => middleware identifier => raw configuration
     *
     * @return list<Finding>
     */
    public static function middlewares(array $stacks): array
    {
        $findings = [];
        foreach ($stacks as $stack => $middlewares) {
            $middlewares = Cast::array($middlewares);
            foreach ($middlewares as $identifier => $configuration) {
                $findings = [...$findings, ...self::middlewareFindings($middlewares, Cast::string($stack), Cast::string($identifier), Cast::array($configuration))];
            }
        }

        return $findings;
    }

    /**
     * @param array<array-key, mixed> $registry event => listener identifier => definition (the listener provider's registry)
     * @param list<array<mixed>>      $tagged   services carrying the event.listener tag, as recorded by the service tag map
     *
     * @return list<Finding>
     */
    public static function listeners(array $registry, array $tagged): array
    {
        $findings = [];
        foreach ($tagged as $service) {
            $serviceId = Cast::string($service['id'] ?? '');
            foreach (Cast::array($service['attributes'] ?? []) as $attributes) {
                $findings = [...$findings, ...self::listenerFindings($registry, $serviceId, Cast::array($attributes))];
            }
        }

        return $findings;
    }

    /**
     * @param array<array-key, mixed> $middlewares
     * @param array<array-key, mixed> $configuration
     *
     * @return list<Finding>
     */
    private static function middlewareFindings(array $middlewares, string $stack, string $identifier, array $configuration): array
    {
        $findings = [];
        foreach (self::RELATIONS as $relation) {
            $value = $configuration[$relation] ?? null;
            if (is_string($value) && '' !== trim($value)) {
                $findings[] = self::finding('middleware', $stack, $identifier, $relation, trim($value), self::NOT_A_LIST);
            }
        }
        // DependencyOrderingService::prepareDependencies() replaces a non-array before/after with [].
        foreach (self::dangling($middlewares, array_filter($configuration, is_array(...))) as [$relation, $reference]) {
            $findings[] = self::finding('middleware', $stack, $identifier, $relation, $reference, self::NO_MATCH);
        }

        return $findings;
    }

    /**
     * @param array<array-key, mixed> $registry
     * @param array<array-key, mixed> $attributes
     *
     * @return list<Finding>
     */
    private static function listenerFindings(array $registry, string $serviceId, array $attributes): array
    {
        $findings = [];
        $identifier = Cast::string($attributes['identifier'] ?? '') ?: $serviceId;
        $declaredEvent = $attributes['event'] ?? null;
        foreach (self::listenersOf($registry, $identifier, $serviceId, $attributes['method'] ?? null) as $event => $listeners) {
            if (is_string($declaredEvent) && '' !== $declaredEvent && $declaredEvent !== (string) $event) {
                continue;
            }
            foreach (self::dangling($listeners, $attributes) as [$relation, $reference]) {
                $findings[] = self::finding('listener', (string) $event, $identifier, $relation, $reference, self::NO_MATCH);
            }
        }

        return $findings;
    }

    /**
     * The events in which this tag entry is registered. One service may register several methods
     * under the same identifier, one per event, so the method has to match as well. TYPO3 stores
     * the tag's method as is, null when the tag has none.
     *
     * @param array<array-key, mixed> $registry
     *
     * @return array<array-key, array<array-key, mixed>>
     */
    private static function listenersOf(array $registry, string $identifier, string $serviceId, mixed $method): array
    {
        $events = [];
        foreach ($registry as $event => $listeners) {
            $listeners = Cast::array($listeners);
            $definition = $listeners[$identifier] ?? null;
            if (is_array($definition)
                && Cast::string($definition['service'] ?? '') === $serviceId
                && ($definition['method'] ?? null) === $method) {
                $events[$event] = $listeners;
            }
        }

        return $events;
    }

    /**
     * @param array<array-key, mixed> $known identifiers of the group the entry is ordered in
     *
     * @return list<array{0: string, 1: string}> relation and reference
     */
    private static function dangling(array $known, mixed $configuration): array
    {
        $dangling = [];
        foreach (self::references($configuration) as $relation => $references) {
            foreach ($references as $reference) {
                if (!array_key_exists($reference, $known)) {
                    $dangling[] = [$relation, $reference];
                }
            }
        }

        return $dangling;
    }

    /**
     * @return array<string, list<string>>
     */
    private static function references(mixed $configuration): array
    {
        $configuration = Cast::array($configuration);
        $references = [];
        foreach (self::RELATIONS as $relation) {
            $value = $configuration[$relation] ?? [];
            $items = is_string($value) ? explode(',', $value) : Cast::array($value);
            $references[$relation] = array_values(array_filter(
                array_map(static fn (mixed $item): string => is_string($item) ? trim($item) : '', $items),
                static fn (string $item): bool => '' !== $item,
            ));
        }

        return $references;
    }

    /**
     * @return Finding
     */
    private static function finding(string $kind, string $scope, string $identifier, string $relation, string $reference, string $reason): array
    {
        return ['kind' => $kind, 'scope' => $scope, 'identifier' => $identifier, 'relation' => $relation, 'reference' => $reference, 'reason' => $reason];
    }
}
