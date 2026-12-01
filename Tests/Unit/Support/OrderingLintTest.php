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

namespace KonradMichalik\Typo3AiMate\Tests\Unit\Support;

use KonradMichalik\Typo3AiMate\Support\OrderingLint;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * OrderingLintTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class OrderingLintTest extends TestCase
{
    #[Test]
    public function reportsMiddlewareReferencesThatMatchNoMiddlewareOfTheStack(): void
    {
        $findings = OrderingLint::middlewares([
            'frontend' => [
                'core/a' => ['target' => 'A'],
                'ext/b' => ['target' => 'B', 'before' => ['core/a', 'core/gone'], 'after' => ['core/missing']],
            ],
        ]);

        self::assertSame([
            ['kind' => 'middleware', 'scope' => 'frontend', 'identifier' => 'ext/b', 'relation' => 'before', 'reference' => 'core/gone', 'reason' => 'no-match'],
            ['kind' => 'middleware', 'scope' => 'frontend', 'identifier' => 'ext/b', 'relation' => 'after', 'reference' => 'core/missing', 'reason' => 'no-match'],
        ], $findings);
    }

    #[Test]
    public function aMiddlewareOfAnotherStackDoesNotSatisfyAReference(): void
    {
        $findings = OrderingLint::middlewares([
            'frontend' => ['fe/a' => ['target' => 'A', 'after' => ['be/b']]],
            'backend' => ['be/b' => ['target' => 'B']],
        ]);

        self::assertCount(1, $findings);
        self::assertSame('frontend', $findings[0]['scope']);
        self::assertSame('be/b', $findings[0]['reference']);
    }

    #[Test]
    public function aDisabledMiddlewareStillSatisfiesAReference(): void
    {
        $findings = OrderingLint::middlewares([
            'frontend' => [
                'core/a' => ['target' => 'A', 'disabled' => true],
                'ext/b' => ['target' => 'B', 'after' => ['core/a']],
            ],
        ]);

        self::assertSame([], $findings);
    }

    #[Test]
    public function reportsAMiddlewareReferenceGivenAsStringBecauseTypo3DropsIt(): void
    {
        $findings = OrderingLint::middlewares([
            'frontend' => [
                'core/a' => ['target' => 'A'],
                'ext/b' => ['target' => 'B', 'before' => 'core/a', 'after' => ' core/a, core/gone '],
            ],
        ]);

        self::assertSame([
            ['kind' => 'middleware', 'scope' => 'frontend', 'identifier' => 'ext/b', 'relation' => 'before', 'reference' => 'core/a', 'reason' => 'not-a-list'],
            ['kind' => 'middleware', 'scope' => 'frontend', 'identifier' => 'ext/b', 'relation' => 'after', 'reference' => 'core/a, core/gone', 'reason' => 'not-a-list'],
        ], $findings);
    }

    #[Test]
    public function ignoresMalformedMiddlewareEntries(): void
    {
        $findings = OrderingLint::middlewares([
            'frontend' => ['a' => 'not-an-array', 'b' => ['before' => ' ', 'after' => [1, null]]],
        ]);

        self::assertSame([], $findings);
    }

    #[Test]
    public function reportsListenerReferencesThatMatchNoListenerOfTheSameEvent(): void
    {
        $registry = [
            'Event\\One' => ['listener-a' => ['service' => 'svc.a'], 'listener-b' => ['service' => 'svc.b']],
            'Event\\Two' => ['listener-c' => ['service' => 'svc.c']],
        ];
        $tagged = [
            $this->tagged('svc.b', ['identifier' => 'listener-b', 'after' => 'listener-a,gone-one', 'before' => 'listener-c']),
        ];

        self::assertSame([
            ['kind' => 'listener', 'scope' => 'Event\\One', 'identifier' => 'listener-b', 'relation' => 'before', 'reference' => 'listener-c', 'reason' => 'no-match'],
            ['kind' => 'listener', 'scope' => 'Event\\One', 'identifier' => 'listener-b', 'relation' => 'after', 'reference' => 'gone-one', 'reason' => 'no-match'],
        ], OrderingLint::listeners($registry, $tagged));
    }

    #[Test]
    public function aListenerWithoutExplicitIdentifierIsKnownByItsServiceId(): void
    {
        $registry = ['Event\\One' => ['svc.a' => ['service' => 'svc.a'], 'svc.b' => ['service' => 'svc.b']]];
        $tagged = [$this->tagged('svc.b', ['after' => 'svc.a', 'before' => 'svc.gone'])];

        $findings = OrderingLint::listeners($registry, $tagged);

        self::assertCount(1, $findings);
        self::assertSame('svc.b', $findings[0]['identifier']);
        self::assertSame('svc.gone', $findings[0]['reference']);
    }

    #[Test]
    public function aListenerRegisteredForSeveralEventsIsCheckedPerEvent(): void
    {
        $registry = [
            'Event\\One' => ['svc.a' => ['service' => 'svc.a'], 'svc.b' => ['service' => 'svc.b']],
            'Event\\Two' => ['svc.b' => ['service' => 'svc.b']],
        ];
        $tagged = [$this->tagged('svc.b', ['after' => 'svc.a'])];

        $findings = OrderingLint::listeners($registry, $tagged);

        self::assertCount(1, $findings);
        self::assertSame('Event\\Two', $findings[0]['scope']);
    }

    #[Test]
    public function aTagEntryWithAnExplicitEventIsOnlyCheckedForThatEvent(): void
    {
        $registry = [
            'Event\\One' => ['svc.b' => ['service' => 'svc.b']],
            'Event\\Two' => ['svc.b' => ['service' => 'svc.b']],
        ];
        $tagged = [$this->tagged('svc.b', ['event' => 'Event\\One', 'after' => 'gone'])];

        self::assertSame(['Event\\One'], array_column(OrderingLint::listeners($registry, $tagged), 'scope'));
    }

    #[Test]
    public function aTagEntryIsOnlyCheckedForTheEventsItsMethodIsRegisteredFor(): void
    {
        $registry = [
            'Event\\A' => ['svc.other' => ['service' => 'svc.other', 'method' => null], 'svc.b' => ['service' => 'svc.b', 'method' => 'onA']],
            'Event\\B' => ['svc.b' => ['service' => 'svc.b', 'method' => 'onB']],
        ];
        $tagged = [[
            'id' => 'svc.b',
            'class' => 'Some\\Class',
            'public' => true,
            'attributes' => [['method' => 'onA', 'before' => 'svc.other'], ['method' => 'onB']],
        ]];

        self::assertSame([], OrderingLint::listeners($registry, $tagged));
    }

    #[Test]
    public function aTagEntryWithoutMethodMatchesARegistryEntryWithoutMethod(): void
    {
        $registry = [
            'Event\\A' => ['svc.b' => ['service' => 'svc.b', 'method' => null]],
            'Event\\B' => ['svc.b' => ['service' => 'svc.b', 'method' => 'onB']],
        ];
        $tagged = [$this->tagged('svc.b', ['after' => 'gone'])];

        self::assertSame(['Event\\A'], array_column(OrderingLint::listeners($registry, $tagged), 'scope'));
    }

    #[Test]
    public function aTaggedServiceThatIsNotInTheRegistryIsSkipped(): void
    {
        self::assertSame([], OrderingLint::listeners([], [$this->tagged('svc.x', ['after' => 'gone'])]));
    }

    #[Test]
    public function acceptsReferencesGivenAsLists(): void
    {
        $registry = ['Event\\One' => ['svc.b' => ['service' => 'svc.b']]];
        $tagged = [$this->tagged('svc.b', ['after' => ['gone-one', ' gone-two ']])];

        self::assertSame(['gone-one', 'gone-two'], array_column(OrderingLint::listeners($registry, $tagged), 'reference'));
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @return array{id: string, class: string, public: bool, attributes: list<array<string, mixed>>}
     */
    private function tagged(string $id, array $attributes): array
    {
        return ['id' => $id, 'class' => 'Some\\Class', 'public' => true, 'attributes' => [$attributes]];
    }
}
