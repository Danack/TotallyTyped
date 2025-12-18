<?php

namespace PhpStanReturnTypes\Tests;

// Controller to test edge cases: void, never, mixed types
class EdgeCaseController
{
    // Method with void return type - should be valid if no returns
    public function voidMethod(): void
    {
        // No return statement - this is correct for void
    }
    
    // Method with void return type but has return statement - should be invalid
    public function voidMethodWithReturn(): void
    {
        return; // Explicit void return is actually OK
    }
    
    // Method with mixed return type - mixed is intentionally vague, so this should pass
    public function mixedMethod(): mixed
    {
        return rand(0, 1) ? "string" : 42;
    }
    
    // Method that should be void but declares int - invalid
    public function shouldBeVoid(): int
    {
        // No return statement but declares int
    }
    
    // Method with never return type - never means it never returns (throws, exits, etc.)
    public function neverMethod(): never
    {
        throw new \Exception("Never returns");
    }
}

