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

use KonradMichalik\Ttt\Attribute\{FreezeTime, WithEnvironment};
use KonradMichalik\Ttt\Fixture\LogFixtures;
use KonradMichalik\Typo3AiMate\Command\RenderPageCommand;
use KonradMichalik\Typo3AiMate\Service\SiteUrlResolver;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\{ResponseInterface, StreamInterface, UriInterface};
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Routing\RouterInterface;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;

use function sprintf;

/**
 * RenderPageCommandTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
#[WithEnvironment]
#[FreezeTime('now')]
final class RenderPageCommandTest extends TestCase
{
    #[Test]
    public function newEntriesSinceKeepsOnlyEntriesAtOrAfterTheBoundary(): void
    {
        $command = new RenderPageCommand(new SiteUrlResolver(self::createStub(SiteFinder::class)), self::createStub(RequestFactory::class));
        $boundary = strtotime('Mon, 15 Jun 2026 16:00:00 +0200');

        $entries = $command->newEntriesSince([
            ['time' => 'Mon, 15 Jun 2026 15:59:59 +0200', 'message' => 'before'],
            ['time' => 'Mon, 15 Jun 2026 16:00:01 +0200', 'message' => 'after'],
        ], $boundary);

        self::assertCount(1, $entries);
        self::assertSame('after', $entries[0]['message']);
    }

    #[Test]
    public function executeRendersTheResolvedUrlAndReportsStatusAndNewLogs(): void
    {
        LogFixtures::write(Environment::getVarPath().'/log/typo3_test.log', [
            'Sun, 17 Jun 2035 10:00:00 +0200 [WARNING] request="r1" component="TYPO3.CMS.deprecations": Something is deprecated',
            'Mon, 15 Jun 2020 10:00:00 +0200 [INFO] request="r0" component="TYPO3.CMS.Core": Ancient unrelated entry',
        ]);

        $tester = new CommandTester(new RenderPageCommand(
            $this->siteUrlResolverReturning('https://example.test/the-page'),
            $this->requestFactoryReturning(200, 4321),
        ));
        $exitCode = $tester->execute(['pageId' => 5]);

        self::assertSame(0, $exitCode);
        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        self::assertSame('https://example.test/the-page', $result['url']);
        self::assertSame(5, $result['pageId']);
        self::assertSame(200, $result['status']);
        self::assertSame(4321, $result['bytes']);

        $logs = $result['logs'];
        self::assertIsArray($logs);
        // The far-future entry is captured (and deduplicated); the 2020 entry is excluded by the boundary.
        self::assertSame(1, $logs['totalMatched']);
        self::assertSame(1, $logs['distinct']);
        $entries = $logs['entries'];
        self::assertIsArray($entries);
        $first = $entries[0];
        self::assertIsArray($first);
        self::assertSame('Something is deprecated', $first['message']);
        self::assertSame(1, $first['count']);
    }

    #[Test]
    public function executeIgnoresLogFilesOlderThanTheBoundary(): void
    {
        // The far-future entry would pass the timestamp filter, so only the
        // file mtime check keeps a stale file from being read at all.
        $stale = Environment::getVarPath().'/log/typo3_stale.log';
        LogFixtures::write($stale, [
            'Sun, 17 Jun 2035 10:00:00 +0200 [WARNING] request="r1" component="TYPO3.CMS.Core": From a stale file',
        ]);
        touch($stale, time() - 100000);
        LogFixtures::write(Environment::getVarPath().'/log/typo3_fresh.log', [
            'Sun, 17 Jun 2035 10:00:00 +0200 [WARNING] request="r2" component="TYPO3.CMS.Core": From a fresh file',
        ]);

        $tester = new CommandTester(new RenderPageCommand(
            $this->siteUrlResolverReturning('https://example.test/the-page'),
            $this->requestFactoryReturning(200, 1),
        ));
        $tester->execute(['pageId' => 5]);

        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        $logs = $result['logs'];
        self::assertIsArray($logs);
        self::assertSame(1, $logs['totalMatched']);
        $entries = $logs['entries'];
        self::assertIsArray($entries);
        $first = $entries[0];
        self::assertIsArray($first);
        self::assertSame('From a fresh file', $first['message']);
    }

    #[Test]
    public function executeFlagsLogsAsTruncatedWhenAFileExceedsTheTailWindow(): void
    {
        $lines = [];
        for ($i = 0; $i < 12000; ++$i) {
            $lines[] = sprintf('Sun, 17 Jun 2035 10:00:00 +0200 [WARNING] request="r%d" component="TYPO3.CMS.Core": Noisy %s', $i, str_repeat('x', 60));
        }
        LogFixtures::write(Environment::getVarPath().'/log/typo3_big.log', $lines);

        $tester = new CommandTester(new RenderPageCommand(
            $this->siteUrlResolverReturning('https://example.test/the-page'),
            $this->requestFactoryReturning(200, 1),
        ));
        $tester->execute(['pageId' => 5]);

        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        $logs = $result['logs'];
        self::assertIsArray($logs);
        self::assertTrue($logs['_truncated']);
    }

    #[Test]
    public function executeResolvesARelativeUrlAgainstTheSiteBase(): void
    {
        $tester = new CommandTester(new RenderPageCommand(
            $this->siteUrlResolverWithBase('https://example.test/'),
            $this->requestFactoryReturning(200, 10),
        ));
        $tester->execute(['--url' => '/some/path']);

        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        self::assertSame('https://example.test/some/path', $result['url']);
        self::assertSame(200, $result['status']);
    }

    #[Test]
    public function executeFailsWhenNeitherPageIdNorUrlIsGiven(): void
    {
        $tester = new CommandTester(new RenderPageCommand(
            new SiteUrlResolver(self::createStub(SiteFinder::class)),
            self::createStub(RequestFactory::class),
        ));
        $exitCode = $tester->execute([]);

        self::assertSame(1, $exitCode);
        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        self::assertArrayHasKey('error', $result);
    }

    #[Test]
    public function executeReportsARequestErrorWithoutAborting(): void
    {
        $requestFactory = self::createStub(RequestFactory::class);
        $requestFactory->method('request')->willThrowException(new RuntimeException('Connection refused'));

        $tester = new CommandTester(new RenderPageCommand($this->siteUrlResolverWithBase('https://example.test/'), $requestFactory));
        $exitCode = $tester->execute(['--url' => 'https://example.test/']);

        self::assertSame(0, $exitCode);
        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        self::assertSame(0, $result['status']);
        self::assertSame('Connection refused', $result['requestError']);
    }

    #[Test]
    public function executeRejectsAnAbsoluteUrlWhoseHostIsNotAConfiguredSite(): void
    {
        $tester = new CommandTester(new RenderPageCommand(
            $this->siteUrlResolverWithBase('https://example.test/'),
            $this->requestFactoryReturning(200, 10),
        ));
        $exitCode = $tester->execute(['--url' => 'http://169.254.169.254/latest/meta-data/']);

        self::assertSame(1, $exitCode);
        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        self::assertArrayHasKey('error', $result);
        self::assertIsString($result['error']);
        self::assertStringContainsString('not among the configured site bases', $result['error']);
    }

    #[Test]
    public function executeFailsWhenNoSiteConfigurationExistsForThePage(): void
    {
        $siteFinder = self::createStub(SiteFinder::class);
        $siteFinder->method('getSiteByPageId')->willThrowException(new RuntimeException('no site'));

        $tester = new CommandTester(new RenderPageCommand(new SiteUrlResolver($siteFinder), self::createStub(RequestFactory::class)));
        $exitCode = $tester->execute(['pageId' => 5]);

        self::assertSame(1, $exitCode);
        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        self::assertIsString($result['error']);
        self::assertStringContainsString('no site configuration', $result['error']);
    }

    #[Test]
    public function executeFailsForARelativeUrlWhenNoSiteHasAnAbsoluteBase(): void
    {
        $tester = new CommandTester(new RenderPageCommand(
            $this->siteUrlResolverWithBase('/'),
            self::createStub(RequestFactory::class),
        ));
        $exitCode = $tester->execute(['--url' => '/some/path']);

        self::assertSame(1, $exitCode);
        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        self::assertIsString($result['error']);
        self::assertStringContainsString('needs a site base', $result['error']);
    }

    #[Test]
    public function executeFailsForARelativeUrlWhenSitesCannotBeLoaded(): void
    {
        $siteFinder = self::createStub(SiteFinder::class);
        $siteFinder->method('getAllSites')->willThrowException(new RuntimeException('sites unavailable'));

        $tester = new CommandTester(new RenderPageCommand(new SiteUrlResolver($siteFinder), self::createStub(RequestFactory::class)));
        $exitCode = $tester->execute(['--url' => '/some/path']);

        self::assertSame(1, $exitCode);
        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        self::assertIsString($result['error']);
        self::assertStringContainsString('needs a site base', $result['error']);
    }

    #[Test]
    public function executeRejectsAnAbsoluteUrlWhenSitesCannotBeLoaded(): void
    {
        $siteFinder = self::createStub(SiteFinder::class);
        $siteFinder->method('getAllSites')->willThrowException(new RuntimeException('sites unavailable'));

        $tester = new CommandTester(new RenderPageCommand(new SiteUrlResolver($siteFinder), self::createStub(RequestFactory::class)));
        $exitCode = $tester->execute(['--url' => 'https://example.test/']);

        self::assertSame(1, $exitCode);
        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        self::assertIsString($result['error']);
        self::assertStringContainsString('not among the configured site bases', $result['error']);
    }

    #[Test]
    public function executeRejectsAnAbsoluteUrlWithoutAHost(): void
    {
        $tester = new CommandTester(new RenderPageCommand(
            $this->siteUrlResolverWithBase('https://example.test/'),
            self::createStub(RequestFactory::class),
        ));
        $exitCode = $tester->execute(['--url' => 'file:///etc/passwd']);

        self::assertSame(1, $exitCode);
        $result = json_decode($tester->getDisplay(), true);
        self::assertIsArray($result);
        self::assertIsString($result['error']);
        self::assertStringContainsString('not among the configured site bases', $result['error']);
    }

    private function siteUrlResolverReturning(string $url): SiteUrlResolver
    {
        $uri = self::createStub(UriInterface::class);
        $uri->method('__toString')->willReturn($url);
        $router = self::createStub(RouterInterface::class);
        $router->method('generateUri')->willReturn($uri);
        $site = self::createStub(Site::class);
        $site->method('getRouter')->willReturn($router);
        $siteFinder = self::createStub(SiteFinder::class);
        $siteFinder->method('getSiteByPageId')->willReturn($site);

        return new SiteUrlResolver($siteFinder);
    }

    private function siteUrlResolverWithBase(string $base): SiteUrlResolver
    {
        $uri = self::createStub(UriInterface::class);
        $uri->method('__toString')->willReturn($base);
        $site = self::createStub(Site::class);
        $site->method('getBase')->willReturn($uri);
        $siteFinder = self::createStub(SiteFinder::class);
        $siteFinder->method('getAllSites')->willReturn(['example' => $site]);

        return new SiteUrlResolver($siteFinder);
    }

    private function requestFactoryReturning(int $status, int $bytes): RequestFactory
    {
        $body = self::createStub(StreamInterface::class);
        $body->method('getSize')->willReturn($bytes);
        $response = self::createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn($status);
        $response->method('getBody')->willReturn($body);
        $requestFactory = self::createStub(RequestFactory::class);
        $requestFactory->method('request')->willReturn($response);

        return $requestFactory;
    }
}
