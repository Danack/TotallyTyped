<?php

declare(strict_types=1);

namespace PhpStanReturnTypes\Analyser;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\FunctionReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\UnionType;
use PHPStan\Type\VerbosityLevel;

/**
 * Helper class to analyze return types in functions and methods.
 */
class ReturnTypeAnalyser
{
    private ReflectionProvider $reflectionProvider;

    public function __construct(ReflectionProvider $reflectionProvider)
    {
        $this->reflectionProvider = $reflectionProvider;
    }

    /**
     * Get the actual return type inferred by PHPStan from the function body.
     * This analyzes the function body directly to find all return statements
     * and determine what types are actually returned.
     *
     * @param Node\Stmt\Function_|Node\Stmt\ClassMethod $node
     * @param Scope $scope
     * @return Type|null The inferred return type, or null if unable to determine
     */
    public function getInferredReturnType(Node $node, Scope $scope): ?Type
    {
        // Analyze the function body to find all return statements
        // and get the types of what's actually returned
        $returnTypes = [];
        
        if ($node->stmts === null) {
            return null;
        }
        
        $this->findReturnTypes($node->stmts, $scope, $returnTypes);
        
        if (empty($returnTypes)) {
            // No return statements found - could be void or implicit return
            // Check if the function has a void return type declared
            if ($node->returnType !== null) {
                $declaredType = $this->getDeclaredReturnType($node, $scope);
                if ($declaredType !== null) {
                    // If void is declared and there are no returns, that's correct
                    // Return null to indicate we can't infer a type (it's void)
                    return null;
                }
            }
            return null;
        }
        
        // Combine all return types into a union type
        if (count($returnTypes) === 1) {
            return $returnTypes[0];
        }
        
        // Multiple return types - create a union type
        // Remove duplicates and create a proper union
        $uniqueTypes = [];
        foreach ($returnTypes as $type) {
            // Check if this type is already in the union
            $isDuplicate = false;
            foreach ($uniqueTypes as $existingType) {
                if ($type->equals($existingType)) {
                    $isDuplicate = true;
                    break;
                }
            }
            if (!$isDuplicate) {
                $uniqueTypes[] = $type;
            }
        }
        
        if (count($uniqueTypes) === 1) {
            return $uniqueTypes[0];
        }
        
        // Create a union type using PHPStan's UnionType
        return new UnionType($uniqueTypes);
    }
    
    /**
     * Recursively find all return statements and collect their types.
     *
     * @param Node\Stmt[] $stmts
     * @param Scope $scope
     * @param Type[] $returnTypes
     */
    private function findReturnTypes(array $stmts, Scope $scope, array &$returnTypes): void
    {
        foreach ($stmts as $stmt) {
            if ($stmt instanceof Node\Stmt\Return_) {
                if ($stmt->expr !== null) {
                    $type = $scope->getType($stmt->expr);
                    $returnTypes[] = $type;
                }
                // Implicit return (no expression) - void
                continue;
            }
            
            // Recursively search in control structures
            if ($stmt instanceof Node\Stmt\If_) {
                $this->findReturnTypes($stmt->stmts, $scope, $returnTypes);
                foreach ($stmt->elseifs as $elseif) {
                    $this->findReturnTypes($elseif->stmts, $scope, $returnTypes);
                }
                if ($stmt->else !== null) {
                    $this->findReturnTypes($stmt->else->stmts, $scope, $returnTypes);
                }
            } elseif ($stmt instanceof Node\Stmt\Foreach_) {
                if ($stmt->stmts !== null) {
                    $this->findReturnTypes($stmt->stmts, $scope, $returnTypes);
                }
            } elseif ($stmt instanceof Node\Stmt\For_) {
                if ($stmt->stmts !== null) {
                    $this->findReturnTypes($stmt->stmts, $scope, $returnTypes);
                }
            } elseif ($stmt instanceof Node\Stmt\While_) {
                if ($stmt->stmts !== null) {
                    $this->findReturnTypes($stmt->stmts, $scope, $returnTypes);
                }
            } elseif ($stmt instanceof Node\Stmt\Do_) {
                if ($stmt->stmts !== null) {
                    $this->findReturnTypes($stmt->stmts, $scope, $returnTypes);
                }
            } elseif ($stmt instanceof Node\Stmt\Switch_) {
                foreach ($stmt->cases as $case) {
                    if ($case->stmts !== null) {
                        $this->findReturnTypes($case->stmts, $scope, $returnTypes);
                    }
                }
            } elseif ($stmt instanceof Node\Stmt\TryCatch) {
                if ($stmt->stmts !== null) {
                    $this->findReturnTypes($stmt->stmts, $scope, $returnTypes);
                }
                foreach ($stmt->catches as $catch) {
                    if ($catch->stmts !== null) {
                        $this->findReturnTypes($catch->stmts, $scope, $returnTypes);
                    }
                }
                if ($stmt->finally !== null && $stmt->finally->stmts !== null) {
                    $this->findReturnTypes($stmt->finally->stmts, $scope, $returnTypes);
                }
            }
        }
    }

    /**
     * Get the declared return type from the function/method signature.
     *
     * @param Node\Stmt\Function_|Node\Stmt\ClassMethod $node
     * @param Scope $scope
     * @return Type|null The declared return type, or null if not specified
     */
    public function getDeclaredReturnType(Node $node, Scope $scope): ?Type
    {
        if ($node->returnType === null) {
            return null;
        }

        // Use PHPStan's function/method reflection to get the declared return type
        // This is the most reliable way to get the type as PHPStan has already resolved it
        try {
            if ($node instanceof Node\Stmt\ClassMethod) {
                $classReflection = $scope->getClassReflection();
                if ($classReflection === null) {
                    return null;
                }
                
                $methodName = $node->name->toString();
                if (!$classReflection->hasMethod($methodName)) {
                    return null;
                }
                
                $methodReflection = $classReflection->getMethod($methodName, $scope);
                // Get the return type from the method's variants
                $variants = $methodReflection->getVariants();
                if (empty($variants)) {
                    return null;
                }
                // Use the first variant's return type (most common case)
                return $variants[0]->getReturnType();
            }
            
            // Handle function case - use reflection provider
            if ($node instanceof Node\Stmt\Function_) {
                // Convert Identifier to Name for function reflection
                $functionName = $node->name->toString();
                $namespaceName = $scope->getNamespace();
                $functionNameNode = $namespaceName !== null && $namespaceName !== ''
                    ? new Node\Name($namespaceName . '\\' . $functionName)
                    : new Node\Name($functionName);
                
                if (!$this->reflectionProvider->hasFunction($functionNameNode, $scope)) {
                    return null;
                }
                
                $functionReflection = $this->reflectionProvider->getFunction($functionNameNode, $scope);
                $variants = $functionReflection->getVariants();
                if (empty($variants)) {
                    return null;
                }
                // Use the first variant's return type (most common case)
                return $variants[0]->getReturnType();
            }
            
            return null;
        } catch (\Throwable $e) {
            // If we can't get the reflection, return null
            return null;
        }
    }

    /**
     * Check if a type is mixed (intentionally vague, should not be validated for exactness).
     *
     * @param Type $type
     * @return bool True if the type is mixed
     */
    public function isMixedType(Type $type): bool
    {
        // Check if the type description is "mixed"
        // Mixed types are intentionally vague and should not be validated for exactness
        return $type->describe(VerbosityLevel::typeOnly()) === 'mixed';
    }

    /**
     * Check if a type is void.
     *
     * @param Type $type
     * @return bool True if the type is void
     */
    public function isVoidType(Type $type): bool
    {
        // Check if the type description is "void"
        return $type->describe(VerbosityLevel::typeOnly()) === 'void';
    }

    /**
     * Check if a type is never.
     *
     * @param Type $type
     * @return bool True if the type is never
     */
    public function isNeverType(Type $type): bool
    {
        // Check if the type description is "never"
        return $type->describe(VerbosityLevel::typeOnly()) === 'never';
    }

    /**
     * Check if the inferred type is incompatible with the declared type (not a subtype).
     * This checks if the inferred type cannot be assigned to the declared type.
     *
     * @param Type $declaredType
     * @param Type $inferredType
     * @return bool True if types are incompatible (inferred is NOT a subtype of declared)
     */
    public function isIncompatibleType(Type $declaredType, Type $inferredType): bool
    {
        // Types are incompatible if declared type cannot accept the inferred type
        // This happens when inferred is NOT a subtype of declared
        // If declared accepts inferred, they're compatible (even if not exact)
        return !$declaredType->isSuperTypeOf($inferredType)->yes();
    }

    /**
     * Check if the declared return type is a parent/super type of the inferred type.
     * Also checks for incompatible types and incomplete union types.
     *
     * @param Type $declaredType
     * @param Type $inferredType
     * @return bool True if declared type should be reported as an error (parent, incompatible, or incomplete)
     */
    public function isParentType(Type $declaredType, Type $inferredType): bool
    {
        // If types are equal, not a parent - this is correct
        if ($declaredType->equals($inferredType)) {
            return false;
        }
        
        // Note: Incompatible types are now handled separately via isIncompatibleType()
        // So we assume types are compatible here (inferred is a subtype of declared)
        
        // Special handling when inferred is a union type
        if ($inferredType instanceof UnionType) {
            // If declared is also a union, check if it's a supertype (more general)
            if ($declaredType instanceof UnionType) {
                // Check if declared union accepts all of inferred union
                return $declaredType->isSuperTypeOf($inferredType)->yes();
            }
            
            // Declared is a single type, inferred is a union
            // Check if all union members are covered by declared type
            $allCovered = true;
            foreach ($inferredType->getTypes() as $unionMemberType) {
                if (!$declaredType->isSuperTypeOf($unionMemberType)->yes()) {
                    // Some type in the union is not covered - incompatible
                    return true;
                }
            }
            
            // All union members are subtypes of declared type
            // But if there are multiple members and declared is a single type,
            // then the declared type is incomplete (e.g., OkResponse when OkResponse|ErrorResponse is returned)
            // OR the declared type is a parent of all members (e.g., ResponseType when OkResponse|ErrorResponse is returned)
            // In both cases, we want to report it because it's not the exact/lead type
            
            // If declared exactly matches one union member, but there are others,
            // the declared type is incomplete (missing return paths)
            $matchesExactlyOne = false;
            foreach ($inferredType->getTypes() as $unionMemberType) {
                if ($declaredType->equals($unionMemberType)) {
                    $matchesExactlyOne = true;
                    break;
                }
            }
            
            // If there are multiple types in the union, and declared matches exactly one,
            // then it's incomplete (should be the full union)
            if ($matchesExactlyOne && count($inferredType->getTypes()) > 1) {
                return true;
            }
            
            // If declared doesn't match any union member exactly, it's a parent type
            // (e.g., ResponseType when OkResponse|ErrorResponse is returned)
            if (!$matchesExactlyOne) {
                return true;
            }
            
            // Single member union that matches - should have been caught by equals() check above
            // But handle it anyway
            return false;
        }
        
        // Inferred is a single type, declared is a union
        // Check if inferred is a subtype of declared
        if ($declaredType instanceof UnionType) {
            // Declared is a union, inferred is a single type
            // Check if inferred matches any member of the union exactly
            foreach ($declaredType->getTypes() as $declaredMemberType) {
                if ($inferredType->equals($declaredMemberType)) {
                    // Matches exactly - this is correct (though could be more specific)
                    return false;
                }
            }
            // Inferred is compatible with union but doesn't match exactly
            // This could be a parent type issue (e.g., OkResponse|ErrorResponse when SpecificOkResponse is returned)
            // Or it could be correct if the inferred type is a subtype of a union member
            // For now, if it's a subtype of the union, we'll allow it (it's covered)
            // But we want exact matches, so let's check if it's a subtype of any member
            $isSubtypeOfAny = false;
            foreach ($declaredType->getTypes() as $declaredMemberType) {
                if ($declaredMemberType->isSuperTypeOf($inferredType)->yes()) {
                    $isSubtypeOfAny = true;
                    break;
                }
            }
            // If it's a subtype, the declared union is a parent type (should be the exact type)
            return $isSubtypeOfAny;
        }
        
        // Both are single types
        // Check if declaredType is a supertype of inferredType (more general)
        // For example: object is a parent of OkResponse, OkResponse is a parent of SpecificOkResponse
        // If declared accepts inferred but they're not equal, then declared is a parent type
        if ($declaredType->isSuperTypeOf($inferredType)->yes()) {
            return true;
        }
        
        // Not a parent type relationship
        return false;
    }

    /**
     * Get the "lead" type - the most specific type that can be returned.
     * For union types, this returns the union (which is already the most specific combination).
     * For single types, returns the type as-is.
     *
     * @param Type $type
     * @return Type The lead type
     */
    public function getLeadType(Type $type): Type
    {
        // For union types, the union itself is the most specific representation
        // of all possible return types
        if ($type instanceof UnionType) {
            return $type;
        }
        
        // For single types, return as-is
        // The type is already the most specific type
        return $type;
    }

    /**
     * Check if a type is a subtype of the specified class or interface.
     *
     * @param Type $type The type to check
     * @param string $requiredTypeName The required class or interface name (fully qualified)
     * @param Scope $scope The current scope
     * @return bool True if the type is a subtype of the required type
     */
    public function isSubtypeOf(Type $type, string $requiredTypeName, Scope $scope): bool
    {
        // Create an ObjectType for the required type
        $requiredType = new ObjectType($requiredTypeName);
        
        // Check if the given type is a subtype of the required type
        // This means the type must implement or extend the required type
        return $requiredType->isSuperTypeOf($type)->yes();
    }
}

