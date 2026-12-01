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

namespace KonradMichalik\Typo3AiMate\Tests\Unit\Command;

use KonradMichalik\Typo3AiMate\Command\PageCommand;
use KonradMichalik\Typo3AiMate\Service\{RouteResolver, TypoScriptResolver};
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\TypoScript\{FrontendTypoScriptFactory, IncludeTree\SysTemplateRepository};

/**
 * PageCommandTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class PageCommandTest extends TestCase
{
    #[Test]
    public function matchUserIntPluginsDetectsAListPluginSignature(): void
    {
        $setup = ['tt_content.' => ['list.' => ['20.' => ['news_pi1' => 'USER_INT']]]];
        $contentElements = [
            ['CType' => 'list', 'plugin' => 'news_pi1'],
            ['CType' => 'text', 'plugin' => null],
        ];

        self::assertSame(['news_pi1'], PageCommand::matchUserIntPlugins($setup, $contentElements));
    }

    #[Test]
    public function matchUserIntPluginsDetectsACTypeRenderedAsUserInt(): void
    {
        $setup = ['tt_content.' => ['my_element' => 'USER_INT']];
        $contentElements = [['CType' => 'my_element', 'plugin' => null]];

        self::assertSame(['my_element'], PageCommand::matchUserIntPlugins($setup, $contentElements));
    }

    #[Test]
    public function matchUserIntPluginsDeduplicatesRepeatedSignatures(): void
    {
        $setup = ['tt_content.' => ['list.' => ['20.' => ['news_pi1' => 'USER_INT']]]];
        $contentElements = [
            ['CType' => 'list', 'plugin' => 'news_pi1'],
            ['CType' => 'list', 'plugin' => 'news_pi1'],
        ];

        self::assertSame(['news_pi1'], PageCommand::matchUserIntPlugins($setup, $contentElements));
    }

    #[Test]
    public function matchUserIntPluginsReturnsEmptyWhenNothingIsUncached(): void
    {
        $setup = ['tt_content.' => ['list.' => ['20.' => ['news_pi1' => 'USER']]]];
        $contentElements = [['CType' => 'list', 'plugin' => 'news_pi1']];

        self::assertSame([], PageCommand::matchUserIntPlugins($setup, $contentElements));
    }

    #[Test]
    public function matchUserIntPluginsToleratesAbsentTypoScriptStructures(): void
    {
        self::assertSame([], PageCommand::matchUserIntPlugins([], [['CType' => 'text', 'plugin' => null]]));
    }

    #[Test]
    public function userIntPluginsReportsTheTypoScriptFailureInsteadOfSilentNull(): void
    {
        // Unbooted, the real resolver fails building the rootline before it touches these collaborators.
        $resolver = new TypoScriptResolver(
            (new ReflectionClass(FrontendTypoScriptFactory::class))->newInstanceWithoutConstructor(),
            (new ReflectionClass(SysTemplateRepository::class))->newInstanceWithoutConstructor(),
            (new ReflectionClass(SiteFinder::class))->newInstanceWithoutConstructor(),
            (new ReflectionClass(CacheManager::class))->newInstanceWithoutConstructor(),
        );
        $command = new PageCommand(self::createStub(ConnectionPool::class), (new ReflectionClass(RouteResolver::class))->newInstanceWithoutConstructor(), $resolver);

        // TYPO3 13 builds its Context from this global, which is unset without a booted application.
        $hadExecTime = isset($GLOBALS['EXEC_TIME']);
        $GLOBALS['EXEC_TIME'] ??= time();

        try {
            $result = $command->userIntPlugins(5, []);
        } finally {
            if (!$hadExecTime) {
                unset($GLOBALS['EXEC_TIME']);
            }
        }

        self::assertSame(['user_int_plugins', 'user_int_plugins_error'], array_keys($result));
        $error = $result['user_int_plugins_error'] ?? '';
        self::assertMatchesRegularExpression('/^Could not resolve the TypoScript of page 5 \\([\\w\\\\]+\\)\\.$/', $error);
        // The message can quote a broken site YAML line, so only the class is reported.
        self::assertStringNotContainsString('rootline', $error);
    }
}
