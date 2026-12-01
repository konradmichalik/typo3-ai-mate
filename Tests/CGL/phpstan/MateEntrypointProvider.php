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

namespace KonradMichalik\Typo3AiMate\Cgl\PhpStan;

use ReflectionEnumUnitCase;
use ReflectionMethod;
use ShipMonk\PHPStan\DeadCode\Provider\{ReflectionBasedMemberUsageProvider, VirtualUsageData};

use function str_starts_with;

/**
 * MateEntrypointProvider.
 *
 * Marks what symfony/ai-mate calls through reflection instead of PHP code:
 * methods carrying a Mate attribute, and the cases of the enums that become
 * tool arguments (ArgumentCaster resolves them with tryFrom()).
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class MateEntrypointProvider extends ReflectionBasedMemberUsageProvider
{
    private const ENTRYPOINT_ATTRIBUTES = [
        'Symfony\AI\Mate\Attribute\MateTool',
        'Symfony\AI\Mate\Attribute\MateResource',
        'Symfony\AI\Mate\Attribute\MateResourceTemplate',
    ];

    private const TOOL_ARGUMENT_ENUM_NAMESPACE = 'KonradMichalik\Typo3AiMate\Mcp\Enum\\';

    protected function shouldMarkMethodAsUsed(ReflectionMethod $method): ?VirtualUsageData
    {
        foreach (self::ENTRYPOINT_ATTRIBUTES as $attribute) {
            if ([] !== $method->getAttributes($attribute)) {
                return VirtualUsageData::withNote('Called by symfony/ai-mate as a tool or resource');
            }
        }

        return null;
    }

    protected function shouldMarkEnumCaseAsUsed(ReflectionEnumUnitCase $enumCase): ?VirtualUsageData
    {
        if (str_starts_with($enumCase->getEnum()->getName(), self::TOOL_ARGUMENT_ENUM_NAMESPACE)) {
            return VirtualUsageData::withNote('Resolved from a tool argument by symfony/ai-mate');
        }

        return null;
    }
}
