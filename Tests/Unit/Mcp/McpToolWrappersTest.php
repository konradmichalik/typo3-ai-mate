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

namespace KonradMichalik\Typo3AiMate\Tests\Unit\Mcp;

use KonradMichalik\Ttt\Assertion\JsonAssertions;
use KonradMichalik\Typo3AiMate\Mate\Typo3CliRunner;
use KonradMichalik\Typo3AiMate\Mcp\{BackendModulesTool, BePermissionsTool, ChangelogSearchTool, CommandsTool, ConfigTool, DbSchemaTool, DeprecationsTool, EventsTool, ExtensionScannerTool, FlexFormTool, FluidNamespacesTool, FluidResolveTool, IconsTool, InfoTool, LabelsTool, LogsTool, MiddlewaresTool, OrderingLintTool, OverridesTool, PageTool, RecordsTool, RenderPageTool, RouteTool, SchedulerTool, ServiceDetailTool, SiteTool, SysLogTool, TcaTool, TsConfigTool, TypoScriptTool, UpgradeCompatibilityTool, UpgradeWizardsTool, ViewHelpersTool};
use KonradMichalik\Typo3AiMate\Mcp\Enum\{ChangelogType, ConfigSection, LogLevel, MiddlewareStack, OutputMode, SysLogType, TsConfigType, TypoScriptType};
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Mate\Encoding\ResponseEncoder;

/**
 * McpToolWrappersTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
final class McpToolWrappersTest extends TestCase
{
    use DecodesResponses;
    use JsonAssertions;

    private string $rootDir;
    private Typo3CliRunner $runner;

    protected function setUp(): void
    {
        $this->rootDir = sys_get_temp_dir().'/typo3-ai-mate-mcp-'.bin2hex(random_bytes(8));
        mkdir($this->rootDir.'/vendor/bin', 0o777, true);
        file_put_contents(
            $this->rootDir.'/vendor/bin/typo3',
            "<?php echo json_encode(['command' => \$argv[1] ?? null, 'args' => array_slice(\$argv, 2)]);",
        );
        $this->runner = new Typo3CliRunner($this->rootDir);
    }

    protected function tearDown(): void
    {
        @unlink($this->rootDir.'/vendor/bin/typo3');
        @rmdir($this->rootDir.'/vendor/bin');
        @rmdir($this->rootDir.'/vendor');
        @rmdir($this->rootDir);
    }

    #[Test]
    public function infoToolCallsTheInfoCommandWithoutArguments(): void
    {
        $result = $this->decode((new InfoTool($this->runner))->dump());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:info:dump');
        self::assertJsonPath($result, 'args', []);
    }

    #[Test]
    public function changelogSearchToolForwardsTheQueryWithDefaultLimit(): void
    {
        $result = $this->decode((new ChangelogSearchTool($this->runner))->search('sys_file_reference'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:changelog:search');
        self::assertJsonPath($result, 'args', ['--limit=10', '--', 'sys_file_reference']);
    }

    #[Test]
    public function changelogSearchToolForwardsTypeVersionAndLimit(): void
    {
        $result = $this->decode((new ChangelogSearchTool($this->runner))->search('CType', ChangelogType::Breaking, '13', 5));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:changelog:search');
        self::assertJsonPath($result, 'args', ['--limit=5', '--type=Breaking', '--core-version=13', '--', 'CType']);
    }

    #[Test]
    public function tcaToolForwardsTheTableArgument(): void
    {
        $result = $this->decode((new TcaTool($this->runner))->dump('tt_content'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:tca:dump');
        self::assertJsonPath($result, 'args', ['--', 'tt_content']);
    }

    #[Test]
    public function tcaToolForwardsTheListFlagWhenNoTableGiven(): void
    {
        $result = $this->decode((new TcaTool($this->runner))->dump());

        self::assertJsonPath($result, 'tables.command', 'typo3-ai-mate:tca:dump');
        self::assertJsonPath($result, 'tables.args', ['--list']);
    }

    #[Test]
    public function tcaToolForwardsTheScopingOptions(): void
    {
        // recordType and fields are the difference between a few hundred bytes
        // and roughly 15 kB on tt_content, so a dropped option is expensive
        // rather than merely wrong.
        $result = $this->decode((new TcaTool($this->runner))->dump('tt_content', recordType: 'textmedia', fields: 'header,bodytext'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:tca:dump');
        self::assertJsonPath($result, 'args', ['--record-type=textmedia', '--fields=header,bodytext', '--', 'tt_content']);
    }

    #[Test]
    public function tcaToolOmitsScopingOptionsThatAreEmpty(): void
    {
        $result = $this->decode((new TcaTool($this->runner))->dump('tt_content', recordType: '', fields: ''));

        self::assertJsonPath($result, 'args', ['--', 'tt_content']);
    }

    #[Test]
    public function pageToolForwardsPageId(): void
    {
        $result = $this->decode((new PageTool($this->runner))->info(5));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:page:info');
        self::assertJsonPath($result, 'args', ['--', '5']);
    }

    #[Test]
    public function pageToolForwardsUrlOption(): void
    {
        $result = $this->decode((new PageTool($this->runner))->info(null, 'https://example.com/path'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:page:info');
        self::assertJsonPath($result, 'args', ['--url=https://example.com/path']);
    }

    #[Test]
    public function typoScriptToolForwardsPageIdTypeAndPath(): void
    {
        $result = $this->decode((new TypoScriptTool($this->runner))->dump(7, TypoScriptType::Constants, 'lib.foo'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:typoscript:dump');
        self::assertJsonPath($result, 'args', ['--type=constants', '--path=lib.foo', '--', '7']);
    }

    #[Test]
    public function typoScriptToolForwardsTheFullFlag(): void
    {
        $result = $this->decode((new TypoScriptTool($this->runner))->dump(7, TypoScriptType::Setup, null, true));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:typoscript:dump');
        self::assertJsonPath($result, 'args', ['--type=setup', '--full', '--', '7']);
    }

    #[Test]
    public function tsConfigToolDefaultsToPageTypeAndForwardsPageId(): void
    {
        $result = $this->decode((new TsConfigTool($this->runner))->dump(3));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:tsconfig:dump');
        self::assertJsonPath($result, 'args', ['--type=page', '--', '3']);
    }

    #[Test]
    public function tsConfigToolForwardsUserTypeUserUidAndPath(): void
    {
        $result = $this->decode((new TsConfigTool($this->runner))->dump(3, TsConfigType::User, 5, 'mod.web_layout'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:tsconfig:dump');
        self::assertJsonPath($result, 'args', ['--type=user', '--user=5', '--path=mod.web_layout', '--', '3']);
    }

    #[Test]
    public function tsConfigToolForwardsTheFullFlag(): void
    {
        $result = $this->decode((new TsConfigTool($this->runner))->dump(3, TsConfigType::Page, null, null, true));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:tsconfig:dump');
        self::assertJsonPath($result, 'args', ['--type=page', '--full', '--', '3']);
    }

    #[Test]
    public function fluidResolveToolForwardsPluginPathTemplateAndFormat(): void
    {
        $result = $this->decode((new FluidResolveTool($this->runner))->resolve(9, 'plugin.tx_news_pi1', 'News/List'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:fluid:resolve');
        self::assertJsonPath($result, 'args', ['--plugin=plugin.tx_news_pi1', '--template=News/List', '--format=html', '--', '9']);
    }

    #[Test]
    public function fluidResolveToolForwardsPartialAndLayoutWithCustomFormat(): void
    {
        $result = $this->decode((new FluidResolveTool($this->runner))->resolve(9, 'page.10', null, 'Header', 'Default', 'xml'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:fluid:resolve');
        self::assertJsonPath($result, 'args', ['--plugin=page.10', '--partial=Header', '--layout=Default', '--format=xml', '--', '9']);
    }

    #[Test]
    public function middlewaresToolForwardsTheStackOption(): void
    {
        $result = $this->decode((new MiddlewaresTool($this->runner))->list(MiddlewareStack::Backend));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:middlewares:list');
        self::assertJsonPath($result, 'args', ['--stack=backend']);
    }

    #[Test]
    public function eventsToolForwardsTheEventFilter(): void
    {
        $result = $this->decode((new EventsTool($this->runner))->list('SomeEvent'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:events:list');
        self::assertJsonPath($result, 'args', ['--event=SomeEvent']);
    }

    #[Test]
    public function orderingLintToolCallsTheLintCommand(): void
    {
        $result = $this->decode((new OrderingLintTool($this->runner))->lint());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:ordering:lint');
        self::assertJsonPath($result, 'args', []);
    }

    #[Test]
    public function serviceToolForwardsTheServiceId(): void
    {
        $result = $this->decode((new ServiceDetailTool($this->runner))->detail('Psr\\Clock\\ClockInterface'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:service:detail');
        self::assertJsonPath($result, 'args', ['--', 'Psr\\Clock\\ClockInterface']);
    }

    #[Test]
    public function serviceToolForwardsATagLookupWithoutAnId(): void
    {
        $result = $this->decode((new ServiceDetailTool($this->runner))->detail(tag: 'event.listener'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:service:detail');
        self::assertJsonPath($result, 'args', ['--tag=event.listener']);
    }

    #[Test]
    public function overridesToolListsEveryXclassByDefault(): void
    {
        $result = $this->decode((new OverridesTool($this->runner))->list());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:overrides:list');
        self::assertJsonPath($result, 'args', []);
    }

    #[Test]
    public function overridesToolForwardsTheClassFilter(): void
    {
        $result = $this->decode((new OverridesTool($this->runner))->list('TYPO3\\CMS\\Core\\Http\\RequestFactory'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:overrides:list');
        self::assertJsonPath($result, 'args', ['--class=TYPO3\\CMS\\Core\\Http\\RequestFactory']);
    }

    #[Test]
    public function commandsToolForwardsThePatternFilter(): void
    {
        $result = $this->decode((new CommandsTool($this->runner))->list('cache'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:commands:list');
        self::assertJsonPath($result, 'args', ['--pattern=cache']);
    }

    #[Test]
    public function commandsToolForwardsTheOwnOnlyFlag(): void
    {
        $result = $this->decode((new CommandsTool($this->runner))->list(null, true));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:commands:list');
        self::assertJsonPath($result, 'args', ['--own-only']);
    }

    #[Test]
    public function commandsToolCallsTheCommandsCommandWithoutOptionsByDefault(): void
    {
        $result = $this->decode((new CommandsTool($this->runner))->list());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:commands:list');
        self::assertJsonPath($result, 'args', []);
    }

    #[Test]
    public function dbSchemaToolForwardsTheTableArgument(): void
    {
        $result = $this->decode((new DbSchemaTool($this->runner))->dump('tt_content'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:db-schema:dump');
        self::assertJsonPath($result, 'args', ['--', 'tt_content']);
    }

    #[Test]
    public function dbSchemaToolForwardsThePatternFilterWhenNoTableGiven(): void
    {
        $result = $this->decode((new DbSchemaTool($this->runner))->dump(null, 'tt_'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:db-schema:dump');
        self::assertJsonPath($result, 'args', ['--pattern=tt_']);
    }

    #[Test]
    public function dbSchemaToolSuppressesThePatternFilterWhenTableIsGiven(): void
    {
        $result = $this->decode((new DbSchemaTool($this->runner))->dump('tt_content', 'tt_'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:db-schema:dump');
        self::assertJsonPath($result, 'args', ['--', 'tt_content']);
    }

    #[Test]
    public function dbSchemaToolListsAllTablesWithoutOptionsByDefault(): void
    {
        $result = $this->decode((new DbSchemaTool($this->runner))->dump());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:db-schema:dump');
        self::assertJsonPath($result, 'args', []);
    }

    #[Test]
    public function configToolDefaultsToTheConfvarsSectionWithoutPath(): void
    {
        $result = $this->decode((new ConfigTool($this->runner))->dump());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:config:dump');
        self::assertJsonPath($result, 'args', ['--section=confvars']);
    }

    #[Test]
    public function configToolForwardsThePathAndSection(): void
    {
        $result = $this->decode((new ConfigTool($this->runner))->dump('my_ext', ConfigSection::Extension));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:config:dump');
        self::assertJsonPath($result, 'args', ['--section=extension', '--path=my_ext']);
    }

    #[Test]
    public function extensionScannerToolForwardsTheExtensionKeyAndDefaultsToSummary(): void
    {
        $result = $this->decode((new ExtensionScannerTool($this->runner))->scan('my_ext'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:upgrade:scan');
        self::assertJsonPath($result, 'args', ['--format=summary', '--', 'my_ext']);
    }

    #[Test]
    public function extensionScannerToolScansAllWhenNoExtensionGiven(): void
    {
        $result = $this->decode((new ExtensionScannerTool($this->runner))->scan());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:upgrade:scan');
        self::assertJsonPath($result, 'args', ['--format=summary']);
    }

    #[Test]
    public function extensionScannerToolForwardsFullModeAndOwnCodeFlag(): void
    {
        $result = $this->decode((new ExtensionScannerTool($this->runner))->scan(null, OutputMode::Full, true));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:upgrade:scan');
        self::assertJsonPath($result, 'args', ['--format=full', '--own-code']);
    }

    #[Test]
    public function upgradeCompatibilityToolForwardsTheTarget(): void
    {
        $result = $this->decode((new UpgradeCompatibilityTool($this->runner))->check('14.3'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:upgrade:compatibility');
        self::assertJsonPath($result, 'args', ['--target=14.3']);
    }

    #[Test]
    public function upgradeWizardsToolCallsTheWizardsCommand(): void
    {
        $result = $this->decode((new UpgradeWizardsTool($this->runner))->list());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:upgrade:wizards');
        self::assertJsonPath($result, 'args', []);
    }

    #[Test]
    public function renderPageToolForwardsThePageIdAndLanguage(): void
    {
        $result = $this->decode((new RenderPageTool($this->runner))->render(5));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:fe:render');
        self::assertJsonPath($result, 'args', ['--language=0', '--', '5']);
    }

    #[Test]
    public function renderPageToolForwardsAnExplicitUrl(): void
    {
        $result = $this->decode((new RenderPageTool($this->runner))->render(null, 'https://example.com/page'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:fe:render');
        self::assertJsonPath($result, 'args', ['--url=https://example.com/page', '--language=0']);
    }

    #[Test]
    public function siteToolListsAllSitesByDefault(): void
    {
        $result = $this->decode((new SiteTool($this->runner))->dump());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:site:dump');
        self::assertJsonPath($result, 'args', []);
    }

    #[Test]
    public function siteToolForwardsTheIdentifierFilter(): void
    {
        $result = $this->decode((new SiteTool($this->runner))->dump('main'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:site:dump');
        self::assertJsonPath($result, 'args', ['--identifier=main']);
    }

    #[Test]
    public function siteToolForwardsThePageIdAndLanguageForUrlMode(): void
    {
        $result = $this->decode((new SiteTool($this->runner))->dump(null, 5, 1));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:site:dump');
        self::assertJsonPath($result, 'args', ['--pageId=5', '--language=1']);
    }

    #[Test]
    public function siteToolPageIdTakesPrecedenceOverIdentifier(): void
    {
        $result = $this->decode((new SiteTool($this->runner))->dump('main', 5));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:site:dump');
        self::assertJsonPath($result, 'args', ['--pageId=5', '--language=0']);
    }

    #[Test]
    public function routeToolForwardsTheUrlAsArgument(): void
    {
        $result = $this->decode((new RouteTool($this->runner))->resolve('/products/widget'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:route:resolve');
        self::assertJsonPath($result, 'args', ['--', '/products/widget']);
    }

    #[Test]
    public function deprecationsToolCallsTheDeprecationsCommand(): void
    {
        $result = $this->decode((new DeprecationsTool($this->runner))->list());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:upgrade:deprecations');
        self::assertJsonPath($result, 'args', ['--limit=30']);
    }

    #[Test]
    public function deprecationsToolForwardsTheLimit(): void
    {
        $result = $this->decode((new DeprecationsTool($this->runner))->list(5));

        self::assertJsonPath($result, 'args', ['--limit=5']);
    }

    #[Test]
    public function schedulerToolListsAllTasksByDefault(): void
    {
        $result = $this->decode((new SchedulerTool($this->runner))->tasks());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:scheduler:tasks');
        self::assertJsonPath($result, 'args', []);
    }

    #[Test]
    public function schedulerToolForwardsTheUid(): void
    {
        $result = $this->decode((new SchedulerTool($this->runner))->tasks(7));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:scheduler:tasks');
        self::assertJsonPath($result, 'args', ['--uid=7']);
    }

    #[Test]
    public function recordsToolForwardsTheTableAndDefaultsToSummary(): void
    {
        $result = $this->decode((new RecordsTool($this->runner))->query('tt_content'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:records:query');
        self::assertJsonPath($result, 'args', ['--limit=25', '--format=summary', '--', 'tt_content']);
    }

    #[Test]
    public function recordsToolForwardsNonEmptyFiltersOnlyAndOmitsTheDefaultFlag(): void
    {
        $result = $this->decode((new RecordsTool($this->runner))->query('tt_content', null, 42, 'CType=text'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:records:query');
        self::assertJsonPath($result, 'args', ['--pid=42', '--where=CType=text', '--limit=25', '--format=summary', '--', 'tt_content']);
    }

    #[Test]
    public function recordsToolForwardsFullModeFieldsOrderAndEnableFieldsFlag(): void
    {
        $result = $this->decode((new RecordsTool($this->runner))->query('pages', 5, null, null, 'uid,title', 10, 'title:desc', OutputMode::Full, true));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:records:query');
        self::assertJsonPath($result, 'args', ['--uid=5', '--fields=uid,title', '--limit=10', '--order-by=title:desc', '--format=full', '--respect-enable-fields', '--', 'pages']);
    }

    #[Test]
    public function bePermissionsToolForwardsTheUserOnly(): void
    {
        $result = $this->decode((new BePermissionsTool($this->runner))->inspect(5));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:be-permissions');
        self::assertJsonPath($result, 'args', ['--user=5']);
    }

    #[Test]
    public function bePermissionsToolForwardsGroupTableAndPage(): void
    {
        $result = $this->decode((new BePermissionsTool($this->runner))->inspect(null, 3, 'tt_content', 42));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:be-permissions');
        self::assertJsonPath($result, 'args', ['--group=3', '--table=tt_content', '--page-id=42']);
    }

    #[Test]
    public function logsSearchForwardsNonEmptyFiltersOnlyAndDefaultsToSummary(): void
    {
        $result = $this->decode((new LogsTool($this->runner))->search('boom', LogLevel::Error));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:logs:search');
        self::assertJsonPath($result, 'args', ['--query=boom', '--level=error', '--limit=50', '--format=summary']);
    }

    #[Test]
    public function logsByLevelForwardsLevelRequestIdAndMode(): void
    {
        $result = $this->decode((new LogsTool($this->runner))->byLevel(LogLevel::Error, 'abc123', 50, OutputMode::Full, '2h'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:logs:search');
        self::assertJsonPath($result, 'args', ['--level=error', '--request-id=abc123', '--limit=50', '--format=full', '--since=2h']);
    }

    #[Test]
    public function logsTailForwardsTheLimitAndDefaultsToSummary(): void
    {
        $result = $this->decode((new LogsTool($this->runner))->tail(10));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:logs:search');
        self::assertJsonPath($result, 'args', ['--limit=10', '--format=summary']);
    }

    #[Test]
    public function sysLogToolForwardsTheDefaultLimitOnlyAndWrapsTheOutputAsUntrusted(): void
    {
        $response = (new SysLogTool($this->runner))->search();
        $result = $this->decode($response);

        self::assertArrayHasKey('untrusted_data', (array) ResponseEncoder::decode($response));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:syslog:search');
        self::assertJsonPath($result, 'args', ['--limit=50']);
    }

    #[Test]
    public function sysLogToolForwardsEveryFilter(): void
    {
        $result = $this->decode((new SysLogTool($this->runner))->search(true, 'tt_content', 12, SysLogType::Db, '65f1a2b3c4d5e', '2h', 10));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:syslog:search');
        self::assertJsonPath($result, 'args', ['--error', '--table=tt_content', '--record-uid=12', '--type=db', '--request-id=65f1a2b3c4d5e', '--since=2h', '--limit=10']);
    }

    #[Test]
    public function flexFormToolForwardsTheTableAndUid(): void
    {
        $result = $this->decode((new FlexFormTool($this->runner))->diff('tt_content', 7));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:flexform:diff');
        self::assertJsonPath($result, 'args', ['--', 'tt_content', '7']);
    }

    #[Test]
    public function flexFormToolForwardsAnExplicitField(): void
    {
        $result = $this->decode((new FlexFormTool($this->runner))->diff('tt_content', 7, 'pi_flexform'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:flexform:diff');
        self::assertJsonPath($result, 'args', ['--field=pi_flexform', '--', 'tt_content', '7']);
    }

    #[Test]
    public function fluidNamespacesToolCallsTheCommandWithoutArguments(): void
    {
        $result = $this->decode((new FluidNamespacesTool($this->runner))->list());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:fluid:namespaces');
        self::assertJsonPath($result, 'args', []);
    }

    #[Test]
    public function backendModulesToolCallsTheCommandWithoutArguments(): void
    {
        $result = $this->decode((new BackendModulesTool($this->runner))->list());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:backend:modules');
        self::assertJsonPath($result, 'args', []);
    }

    #[Test]
    public function iconsToolTakesNoArgumentsByDefault(): void
    {
        $result = $this->decode((new IconsTool($this->runner))->lookup());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:icons:lookup');
        self::assertJsonPath($result, 'args', []);
    }

    #[Test]
    public function iconsToolForwardsTheIdentifiersToCheck(): void
    {
        $result = $this->decode((new IconsTool($this->runner))->lookup('actions-add,actions-edit'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:icons:lookup');
        self::assertJsonPath($result, 'args', ['--identifiers=actions-add,actions-edit']);
    }

    #[Test]
    public function labelsToolTakesNoArgumentsByDefault(): void
    {
        $result = $this->decode((new LabelsTool($this->runner))->lookup());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:labels:lookup');
        self::assertJsonPath($result, 'args', []);
    }

    #[Test]
    public function labelsToolForwardsReferencesLocaleAndExtension(): void
    {
        $result = $this->decode((new LabelsTool($this->runner))->lookup('core.common:cancel', 'de', 'core'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:labels:lookup');
        self::assertJsonPath($result, 'args', ['--references=core.common:cancel', '--locale=de', '--extension=core']);
    }

    #[Test]
    public function viewHelpersToolTakesNoArgumentsByDefault(): void
    {
        $result = $this->decode((new ViewHelpersTool($this->runner))->lookup());

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:fluid:viewhelpers');
        self::assertJsonPath($result, 'args', []);
    }

    #[Test]
    public function viewHelpersToolForwardsNamesAndNamespace(): void
    {
        $result = $this->decode((new ViewHelpersTool($this->runner))->lookup('f:link.page,f:if', 'f'));

        self::assertJsonPath($result, 'command', 'typo3-ai-mate:fluid:viewhelpers');
        self::assertJsonPath($result, 'args', ['--names=f:link.page,f:if', '--namespace=f']);
    }

    #[Test]
    public function migratedToolsReportAnUnsupportedResultWhenTheConsoleIsUnreachable(): void
    {
        $rootDir = sys_get_temp_dir().'/typo3-ai-mate-mcp-failing-'.bin2hex(random_bytes(8));
        mkdir($rootDir.'/vendor/bin', 0o777, true);
        file_put_contents($rootDir.'/vendor/bin/typo3', "<?php fwrite(STDERR, 'boom'); exit(1);");
        $runner = new Typo3CliRunner($rootDir);

        try {
            $result = $this->decode((new IconsTool($runner))->lookup());

            self::assertTrue($result['unsupported'] ?? null);
            self::assertIsString($result['reason'] ?? null);
        } finally {
            @unlink($rootDir.'/vendor/bin/typo3');
            @rmdir($rootDir.'/vendor/bin');
            @rmdir($rootDir.'/vendor');
            @rmdir($rootDir);
        }
    }
}
