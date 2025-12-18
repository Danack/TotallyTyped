<?php

declare(strict_types=1);

namespace PhpStanReturnTypes\Tests;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase as PHPStanRuleTestCase;

/**
 * @template TRule of Rule
 * @extends PHPStanRuleTestCase<TRule>
 */
abstract class RuleTestCase extends PHPStanRuleTestCase
{
    public static function getAdditionalConfigFiles(): array
    {
        return [
            __DIR__ . '/../extension.neon',
        ];
    }
}

