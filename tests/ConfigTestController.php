<?php

namespace PhpStanReturnTypes\Tests\Responses;

// This controller should only be analyzed if configured
class ConfigTestController
{
    public function getValue(): int
    {
        return 42;
    }
    
    public function getResponse(): string  // Should fail if requiredSubtypeType is ResponseType
    {
        return "test";
    }
}

