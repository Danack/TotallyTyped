<?php

declare(strict_types=1);

namespace PhpStanReturnTypes\Rules;

use PhpParser\Node;
use PhpStanReturnTypes\Analyser\ReturnTypeAnalyser;
use PhpStanReturnTypes\Configuration\ExtensionConfiguration;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\VerbosityLevel;

/**
 * @implements Rule<Node\Stmt\ClassMethod>
 */
class ClassMethodReturnTypeValidationRule implements Rule
{
    private ReturnTypeAnalyser $analyser;
    private ExtensionConfiguration $config;

    public function __construct(ReturnTypeAnalyser $analyser, ExtensionConfiguration $config)
    {
        $this->analyser = $analyser;
        $this->config = $config;
    }

    public function getNodeType(): string
    {
        return Node\Stmt\ClassMethod::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];

        // Check if this class should be analyzed
        $classReflection = $scope->getClassReflection();
        if ($classReflection === null) {
            return [];
        }

        $className = $classReflection->getName();
        if (!$this->config->shouldAnalyzeClass($className)) {
            return [];
        }

        // Skip magic methods and constructors (they have special rules)
        $methodName = $node->name->toLowerString();
        if ($methodName === '__construct' || $methodName === '__destruct') {
            return [];
        }

        // Check if return type is specified
        if ($node->returnType === null) {
            $className = $scope->getClassReflection()?->getName() ?? 'class';
            $errors[] = RuleErrorBuilder::message(sprintf(
                'Method %s::%s() must have a return type specified.',
                $className,
                $node->name->name
            ))
                ->line($node->getStartLine())
                ->build();
            return $errors;
        }

        // Get declared return type
        $declaredType = $this->analyser->getDeclaredReturnType($node, $scope);
        if ($declaredType === null) {
            // This shouldn't happen if returnType is not null, but handle it anyway
            return $errors;
        }

        // Skip validation for mixed types - they're intentionally vague
        if ($this->analyser->isMixedType($declaredType)) {
            return $errors;
        }

        // Skip validation for never types - they never return normally
        if ($this->analyser->isNeverType($declaredType)) {
            return $errors;
        }

        // Get inferred return type and compare
        $inferredType = $this->analyser->getInferredReturnType($node, $scope);
        if ($inferredType !== null) {
            // Special handling for void types
            if ($this->analyser->isVoidType($declaredType)) {
                // Void functions should not return values
                // If inferred type is not null, there's a return value which is an error
                // This is handled by PHPStan itself, so we can skip here
                return $errors;
            }

            // Check if declared is a parent type (handles unions, child classes, etc.)
            if ($this->analyser->isParentType($declaredType, $inferredType)) {
                // Types are compatible, but declared is a parent type (not exact)
                $className = $scope->getClassReflection()?->getName() ?? 'class';
                $errors[] = RuleErrorBuilder::message(sprintf(
                    'Method %s::%s() return type should be the exact type %s, not the parent type %s.',
                    $className,
                    $node->name->name,
                    $inferredType->describe(VerbosityLevel::typeOnly()),
                    $declaredType->describe(VerbosityLevel::typeOnly())
                ))
                    ->line($node->getStartLine())
                    ->build();
            } elseif (!$declaredType->isSuperTypeOf($inferredType)->yes()) {
                // Types are incompatible - declared cannot accept inferred
                $className = $scope->getClassReflection()?->getName() ?? 'class';
                $errors[] = RuleErrorBuilder::message(sprintf(
                    'Method %s::%s() declares return type %s but returns %s, which are incompatible types.',
                    $className,
                    $node->name->name,
                    $declaredType->describe(VerbosityLevel::typeOnly()),
                    $inferredType->describe(VerbosityLevel::typeOnly())
                ))
                    ->line($node->getStartLine())
                    ->build();
            }
        }

        // Check contract validation: return type must be a subtype of required type
        $requiredSubtype = $this->config->getRequiredSubtypeType();
        if ($requiredSubtype !== null && $declaredType !== null) {
            if (!$this->analyser->isSubtypeOf($declaredType, $requiredSubtype, $scope)) {
                $className = $scope->getClassReflection()?->getName() ?? 'class';
                $errors[] = RuleErrorBuilder::message(sprintf(
                    'Method %s::%s() return type %s must be a subtype of %s.',
                    $className,
                    $node->name->name,
                    $declaredType->describe(VerbosityLevel::typeOnly()),
                    $requiredSubtype
                ))
                    ->line($node->getStartLine())
                    ->build();
            }
        }

        return $errors;
    }
}

