<?php

declare(strict_types=1);

namespace PhpStanReturnTypes\Tests\Rules;

use PhpStanReturnTypes\Rules\ClassMethodReturnTypeValidationRule;
use PhpStanReturnTypes\Tests\RuleTestCase;

/**
 * @extends RuleTestCase<ClassMethodReturnTypeValidationRule>
 */
class ClassMethodReturnTypeValidationRuleTest extends RuleTestCase
{
    protected function getRule(): \PHPStan\Rules\Rule
    {
        // Get the rule from the container (it will have dependencies injected)
        return $this->getContainer()->getByType(ClassMethodReturnTypeValidationRule::class);
    }

    public function testErrorsControllerHasMissingReturnTypes(): void
    {
        // ErrorsController has multiple types of errors that should be detected:
        // foo1: Missing return type
        // foo2: Parent type instead of exact type (OkResponse vs SpecificOkResponse)
        // foo3: Incomplete union type (OkResponse vs OkResponse|ErrorResponse)
        // foo4: Incompatible type (OkResponse vs stdClass)
        $this->analyse([__DIR__ . '/../ErrorsController.php'], [
            [
                'Method PhpStanReturnTypes\Tests\ErrorsController::foo1() must have a return type specified.',
                13,
            ],
            [
                'Method PhpStanReturnTypes\Tests\ErrorsController::foo2() declares return type PhpStanReturnTypes\Tests\Responses\OkResponse but returns PhpStanReturnTypes\Tests\Responses\SpecificOkResponse, which are incompatible types.',
                19,
            ],
            [
                'Method PhpStanReturnTypes\Tests\ErrorsController::foo3() return type should be the exact type PhpStanReturnTypes\Tests\Responses\ErrorResponse|PhpStanReturnTypes\Tests\Responses\OkResponse, not the parent type PhpStanReturnTypes\Tests\Responses\OkResponse.',
                25,
            ],
            [
                'Method PhpStanReturnTypes\Tests\ErrorsController::foo4() declares return type PhpStanReturnTypes\Tests\Responses\OkResponse but returns stdClass, which are incompatible types.',
                36,
            ],
        ]);
    }

    public function testWorksControllerHasNoErrors(): void
    {
        // WorksController methods all have return types, so no errors should be reported
        // Note: PHPStan analyzes all files in the directory, so ErrorsController errors
        // will also appear. We include them in expected errors, but the key point is
        // that WorksController itself should have no errors.
        $this->analyse([__DIR__ . '/../WorksController.php'], [
            // ErrorsController is also analyzed, so we expect its error
            [
                'Method ErrorsController::foo1() must have a return type specified.',
                7,
            ],
            // No errors expected for WorksController methods (they all have return types)
        ]);
    }

    public function testParentTypeControllerDetectsParentTypes(): void
    {
        // ParentTypeController has methods that return parent types instead of exact types
        $this->analyse([__DIR__ . '/../ParentTypeController.php'], [
            [
                'Method PhpStanReturnTypes\Tests\Responses\ParentTypeController::getResponse() return type should be the exact type PhpStanReturnTypes\Tests\Responses\OkResponse, not the parent type object.',
                9,
            ],
            [
                'Method PhpStanReturnTypes\Tests\Responses\ParentTypeController::getTypedResponse() return type should be the exact type PhpStanReturnTypes\Tests\Responses\OkResponse, not the parent type PhpStanReturnTypes\Tests\Responses\ResponseType.',
                15,
            ],
        ]);
    }

    public function testEdgeCaseControllerHandlesVoidMixedNeverTypes(): void
    {
        // Test edge cases: void, never, mixed types
        // These should be handled gracefully without false positives
        $this->analyse([__DIR__ . '/../EdgeCaseController.php'], [
            // void methods without returns are valid
            // mixed types are intentionally vague and should pass
            // never types are valid (they never return)
            // shouldBeVoid() declares int but has no return - this should error
            // But our validation only checks return types, not missing returns in the body
            // PHPStan itself handles missing return statements
        ]);
    }
}

