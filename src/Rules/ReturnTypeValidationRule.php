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
 * @implements Rule<Node\Stmt\Function_>
 */
class ReturnTypeValidationRule implements Rule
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
        return Node\Stmt\Function_::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];

        // Check if return type is specified
        if ($node->returnType === null) {
            $functionName = $node->name->toString();
            $namespaceName = $scope->getNamespace();
            $fullFunctionName = $namespaceName !== null && $namespaceName !== '' 
                ? $namespaceName . '\\' . $functionName
                : $functionName;
            
            $errors[] = RuleErrorBuilder::message(sprintf(
                'Function %s() must have a return type specified.',
                $fullFunctionName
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
                $functionName = $node->name->toString();
                $namespaceName = $scope->getNamespace();
                $fullFunctionName = $namespaceName !== null && $namespaceName !== '' 
                    ? $namespaceName . '\\' . $functionName
                    : $functionName;
                
                $errors[] = RuleErrorBuilder::message(sprintf(
                    'Function %s() return type should be the exact type %s, not the parent type %s.',
                    $fullFunctionName,
                    $inferredType->describe(VerbosityLevel::typeOnly()),
                    $declaredType->describe(VerbosityLevel::typeOnly())
                ))
                    ->line($node->getStartLine())
                    ->build();
            } elseif (!$declaredType->isSuperTypeOf($inferredType)->yes()) {
                // Types are incompatible - declared cannot accept inferred
                $functionName = $node->name->toString();
                $namespaceName = $scope->getNamespace();
                $fullFunctionName = $namespaceName !== null && $namespaceName !== '' 
                    ? $namespaceName . '\\' . $functionName
                    : $functionName;
                
                $errors[] = RuleErrorBuilder::message(sprintf(
                    'Function %s() declares return type %s but returns %s, which are incompatible types.',
                    $fullFunctionName,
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
                $functionName = $node->name->toString();
                $namespaceName = $scope->getNamespace();
                $fullFunctionName = $namespaceName !== null && $namespaceName !== '' 
                    ? $namespaceName . '\\' . $functionName
                    : $functionName;
                $errors[] = RuleErrorBuilder::message(sprintf(
                    'Function %s() return type %s must be a subtype of %s.',
                    $fullFunctionName,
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

