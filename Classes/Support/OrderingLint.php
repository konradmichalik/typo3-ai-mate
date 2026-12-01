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
 *
 * @phpstan-type Finding array{kind: string, scope: string, identifier: string, relation: string, reference: string}
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class OrderingLint
{
    private const RELATIONS = ['before', 'after'];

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
                foreach (self::dangling($middlewares, $configuration) as [$relation, $reference]) {
                    $findings[] = self::finding('middleware', Cast::string($stack), Cast::string($identifier), $relation, $reference);
                }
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
                $findings[] = self::finding('listener', (string) $event, $identifier, $relation, $reference);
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
    private static function finding(string $kind, string $scope, string $identifier, string $relation, string $reference): array
    {
        return ['kind' => $kind, 'scope' => $scope, 'identifier' => $identifier, 'relation' => $relation, 'reference' => $reference];
    }
}
