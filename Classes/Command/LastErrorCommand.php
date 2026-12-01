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

use KonradMichalik\Typo3AiMate\Command\Support\{LastErrorFormatter, LastErrorSelector, LogFileReader};
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Core\Environment;

/**
 * LastErrorCommand.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
#[AsCommand(
    name: 'typo3-ai-mate:logs:last-error',
    description: 'Return the most recent error-level TYPO3 log entry as JSON.',
)]
final class LastErrorCommand extends AbstractJsonCommand
{
    private readonly LogFileReader $reader;

    public function __construct()
    {
        parent::__construct();
        $this->reader = new LogFileReader();
    }

    protected function configure(): void
    {
        $this->addOption('full', null, InputOption::VALUE_NONE, 'Return the complete message and every stack frame instead of the capped versions');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $truncated = false;
        $entry = LastErrorSelector::select($this->entries($truncated));

        $payload = null === $entry ? ['found' => false] : LastErrorFormatter::format($entry, true === $input->getOption('full'));
        if ($truncated) {
            $payload['_truncated'] = true;
        }

        return $this->emit($output, $payload);
    }

    /**
     * Entries of every log file, read one file at a time. $truncated is only
     * final once the generator is consumed.
     *
     * @return iterable<array<string, mixed>>
     */
    private function entries(bool &$truncated): iterable
    {
        $files = glob(Environment::getVarPath().'/log/typo3_*.log') ?: [];
        sort($files);
        foreach ($files as $file) {
            $result = $this->reader->read($file);
            $truncated = $truncated || $result['truncated'];
            yield from $result['entries'];
        }
    }
}
