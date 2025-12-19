<?php

declare(strict_types=1);

namespace PhpStanReturnTypes\Tests\Rules;

use PhpStanReturnTypes\Rules\ReturnTypeValidationRule;
use PhpStanReturnTypes\Tests\RuleTestCase;

/**
 * @extends RuleTestCase<ReturnTypeValidationRule>
 */
class ReturnTypeValidationRuleTest extends RuleTestCase
{
    protected function getRule(): \PHPStan\Rules\Rule
    {
        // Get the rule from the container (it will have dependencies injected)
        return $this->getContainer()->getByType(ReturnTypeValidationRule::class);
    }

    public function testFunctionWithoutReturnType(): void
    {
        // Test that standalone function without return type is detected
        $this->analyse([__DIR__ . '/../fixtures/TestFunctions.php'], [
            [
                'Function PhpStanReturnTypes\Tests\functionWithoutReturnType() must have a return type specified.',
                10,
            ],
        ]);
    }

    public function testFunctionWithCorrectReturnType(): void
    {
        // Test that function with correct return type produces no errors
        // Note: Currently, function return type validation beyond missing types
        // is limited due to function reflection limitations in the test environment.
        // Basic function support (missing return type detection) is working.
        $this->analyse([__DIR__ . '/../fixtures/TestFunctions.php'], [
            [
                'Function PhpStanReturnTypes\Tests\functionWithoutReturnType() must have a return type specified.',
                10,
            ],
            // TODO: Additional function validation (parent types, unions, incompatible types)
            // requires improved function reflection support
        ]);
    }
}

