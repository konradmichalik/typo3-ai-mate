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

use KonradMichalik\Typo3AiMate\Support\ReadableFile;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ReadableFileTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class ReadableFileTest extends TestCase
{
    #[Test]
    public function contentsReturnsTheFileBody(): void
    {
        self::assertSame(file_get_contents(__FILE__), ReadableFile::contents(__FILE__));
    }

    #[Test]
    public function contentsReturnsNullForMissingFileAndDirectory(): void
    {
        self::assertNull(ReadableFile::contents(__DIR__.'/missing.txt'));
        self::assertNull(ReadableFile::contents(__DIR__));
    }

    #[Test]
    public function openReturnsAHandleOrNull(): void
    {
        $handle = ReadableFile::open(__FILE__);
        self::assertIsResource($handle);
        self::assertSame("<?php\n", fgets($handle));
        fclose($handle);

        self::assertNull(ReadableFile::open(__DIR__.'/missing.txt'));
        self::assertNull(ReadableFile::open(__DIR__));
    }
}
