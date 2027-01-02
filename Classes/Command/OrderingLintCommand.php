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

namespace KonradMichalik\Typo3AiMate\Command;

use ArrayObject;
use KonradMichalik\Typo3AiMate\Service\ServiceTagMap;
use KonradMichalik\Typo3AiMate\Support\{Cast, OrderingLint};
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;
use TYPO3\CMS\Core\EventDispatcher\ListenerProvider;

use function count;

/**
 * OrderingLintCommand.
 *
 * Middleware order comes from the raw `middlewares` container entry, which still holds
 * every before/after of every package. Listener order is resolved while the container is
 * built and only the result reaches the listener provider, so the before/after attributes
 * are read from the tag map and matched against the provider's registry.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-2.0-or-later
 */
#[AsCommand(
    name: 'typo3-ai-mate:ordering:lint',
    description: 'Reports before/after identifiers of middlewares and event listeners that match nothing or that TYPO3 ignores, as JSON.',
)]
final class OrderingLintCommand extends AbstractJsonCommand
{
    private const string LISTENER_TAG = 'event.listener';

    public function __construct(
        private readonly ContainerInterface $container,
        private readonly ListenerProvider $listenerProvider,
        private readonly ServiceTagMap $tagMap,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('strict', null, InputOption::VALUE_NONE, 'Exit with a failure code when a finding exists');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $middlewares = $this->container->get('middlewares');
            $stacks = $middlewares instanceof ArrayObject ? $middlewares->getArrayCopy() : Cast::array($middlewares);
        } catch (Throwable $exception) {
            return $this->emit($output, ['error' => $exception->getMessage()], Command::FAILURE);
        }

        // getAllListenerDefinitions() is marked @internal (debug only) but is the
        // single accessor for the resolved registry; this is a dev-only command.
        $registry = $this->listenerProvider->getAllListenerDefinitions();
        $tagged = $this->tagMap->services(self::LISTENER_TAG);

        $findings = [...OrderingLint::middlewares($stacks), ...OrderingLint::listeners($registry, $tagged)];

        $exitCode = [] !== $findings && true === $input->getOption('strict') ? Command::FAILURE : Command::SUCCESS;

        return $this->emit($output, ['findings' => $findings, 'findingCount' => count($findings)], $exitCode);
    }
}
