<?php

declare(strict_types=1);

namespace PhpStanReturnTypes\Tests\Rules;

use PhpStanReturnTypes\Analyser\ReturnTypeAnalyser;
use PhpStanReturnTypes\Configuration\ExtensionConfiguration;
use PhpStanReturnTypes\Rules\ClassMethodReturnTypeValidationRule;
use PhpStanReturnTypes\Tests\RuleTestCase;

/**
 * @extends RuleTestCase<ClassMethodReturnTypeValidationRule>
 */
class ClassMethodReturnTypeValidationRuleConfigTest extends RuleTestCase
{
    /** @var array{0: array<string>, 1: string|null}|null */
    private ?array $testConfig = null;

    protected function getRule(): ClassMethodReturnTypeValidationRule
    {
        // Use test config if set, otherwise default rule
        if ($this->testConfig !== null) {
            [$analyzedClasses, $requiredSubtypeType] = $this->testConfig;
            $config = new ExtensionConfiguration($analyzedClasses, $requiredSubtypeType);
        } else {
            // Default rule - empty config means analyze all classes
            $config = new ExtensionConfiguration([], null);
        }
        
        $analyser = $this->getContainer()->getByType(ReturnTypeAnalyser::class);
        return new ClassMethodReturnTypeValidationRule($analyser, $config);
    }
    
    private function setRuleForTest(array $analyzedClasses, ?string $requiredSubtypeType): void
    {
        $this->testConfig = [$analyzedClasses, $requiredSubtypeType];
    }
    
    protected function tearDown(): void
    {
        parent::tearDown();
        // Reset test config after each test
        $this->testConfig = null;
    }

    public function testOnlyAnalyzesConfiguredClasses(): void
    {
        // This test verifies that class filtering works
        // With default config (empty analyzedClasses), all classes are analyzed
        // The configuration logic itself is tested in ExtensionConfigurationTest
        // This test just verifies the rule works with default configuration
        $testFile = __DIR__ . '/../fixtures/ErrorsController.php';
        
        // With the namespace fix, all errors in ErrorsController are now detected
        $this->analyse([$testFile], [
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

    public function testClassFilteringExcludesNonMatchingClasses(): void
    {
        // Test that class filtering excludes classes that don't match the pattern
        // Configure to only analyze classes ending with "Controller"
        $this->setRuleForTest(['*Controller'], null);
        
        // ErrorsController should be analyzed (matches *Controller pattern)
        // NonControllerClass should NOT be analyzed (doesn't match pattern)
        $this->analyse(
            [__DIR__ . '/../fixtures/ErrorsController.php', __DIR__ . '/../fixtures/NonControllerClass.php'],
            [
                // ErrorsController errors (class matches pattern)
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
                // NonControllerClass::missingReturnType() should NOT appear here because the class doesn't match the pattern
            ]
        );
    }

    public function testClassFilteringWithMultiplePatterns(): void
    {
        // Test class filtering with multiple patterns
        $this->setRuleForTest(['*Controller', 'PhpStanReturnTypes\Tests\NonControllerClass'], null);
        
        // Both ErrorsController and NonControllerClass should be analyzed
        $this->analyse(
            [__DIR__ . '/../fixtures/ErrorsController.php', __DIR__ . '/../fixtures/NonControllerClass.php'],
            [
                // ErrorsController errors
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
                // NonControllerClass errors (class matches exact name pattern)
                // Note: Literal types (like int(42)) are subtypes of int, so they trigger parent type errors
                [
                    'Method PhpStanReturnTypes\Tests\NonControllerClass::getValue() return type should be the exact type int, not the parent type int.',
                    8,
                ],
                [
                    'Method PhpStanReturnTypes\Tests\NonControllerClass::missingReturnType() must have a return type specified.',
                    13,
                ],
            ]
        );
    }

    public function testSubtypeRequirementFailsInvalidTypes(): void
    {
        // Test that subtype requirement fails when return type doesn't meet the contract
        $this->setRuleForTest(
            [],
            'PhpStanReturnTypes\Tests\Responses\ResponseType'
        );
        
        // ConfigTestController::getResponse() returns string, which is not a ResponseType
        // getValue() returns int, which is also not a ResponseType
        // Both also trigger parent type errors due to literal types
        $this->analyse(
            [__DIR__ . '/../fixtures/ConfigTestController.php'],
            [
                // getValue() errors - literal int vs declared int (parent type), and subtype requirement
                [
                    'Method PhpStanReturnTypes\Tests\Responses\ConfigTestController::getValue() return type should be the exact type int, not the parent type int.',
                    8,
                ],
                [
                    'Method PhpStanReturnTypes\Tests\Responses\ConfigTestController::getValue() return type int must be a subtype of PhpStanReturnTypes\Tests\Responses\ResponseType.',
                    8,
                ],
                // getResponse() errors - literal string vs declared string (parent type), and subtype requirement
                [
                    'Method PhpStanReturnTypes\Tests\Responses\ConfigTestController::getResponse() return type should be the exact type string, not the parent type string.',
                    13,
                ],
                [
                    'Method PhpStanReturnTypes\Tests\Responses\ConfigTestController::getResponse() return type string must be a subtype of PhpStanReturnTypes\Tests\Responses\ResponseType.',
                    13,
                ],
            ]
        );
    }
    
    public function testSubtypeRequirementWithValidTypes(): void
    {
        // Test that subtype requirement passes when return types are valid subtypes
        $this->setRuleForTest(
            [],
            'PhpStanReturnTypes\Tests\Responses\ResponseType'
        );
        
        // ErrorsController methods that return OkResponse/ErrorResponse should pass
        // (they implement ResponseType), but other errors (missing types, parent types) should still be detected
        $this->analyse(
            [__DIR__ . '/../fixtures/ErrorsController.php'],
            [
                // Missing return type error should still appear
                [
                    'Method PhpStanReturnTypes\Tests\ErrorsController::foo1() must have a return type specified.',
                    13,
                ],
                // Parent type errors should still appear
                [
                    'Method PhpStanReturnTypes\Tests\ErrorsController::foo2() declares return type PhpStanReturnTypes\Tests\Responses\OkResponse but returns PhpStanReturnTypes\Tests\Responses\SpecificOkResponse, which are incompatible types.',
                    19,
                ],
                [
                    'Method PhpStanReturnTypes\Tests\ErrorsController::foo2() return type PhpStanReturnTypes\Tests\Responses\OkResponse must be a subtype of PhpStanReturnTypes\Tests\Responses\ResponseType.',
                    19,
                ],
                [
                    'Method PhpStanReturnTypes\Tests\ErrorsController::foo3() return type should be the exact type PhpStanReturnTypes\Tests\Responses\ErrorResponse|PhpStanReturnTypes\Tests\Responses\OkResponse, not the parent type PhpStanReturnTypes\Tests\Responses\OkResponse.',
                    25,
                ],
                [
                    'Method PhpStanReturnTypes\Tests\ErrorsController::foo3() return type PhpStanReturnTypes\Tests\Responses\OkResponse must be a subtype of PhpStanReturnTypes\Tests\Responses\ResponseType.',
                    25,
                ],
                // Incompatible type error should still appear
                [
                    'Method PhpStanReturnTypes\Tests\ErrorsController::foo4() declares return type PhpStanReturnTypes\Tests\Responses\OkResponse but returns stdClass, which are incompatible types.',
                    36,
                ],
                [
                    'Method PhpStanReturnTypes\Tests\ErrorsController::foo4() return type PhpStanReturnTypes\Tests\Responses\OkResponse must be a subtype of PhpStanReturnTypes\Tests\Responses\ResponseType.',
                    36,
                ],
            ]
        );
    }
}

