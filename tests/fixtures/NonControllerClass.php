<?php

namespace PhpStanReturnTypes\Tests;

// This class should NOT be analyzed if configured with "*Controller" pattern
class NonControllerClass
{
    public function getValue(): int
    {
        return 42;
    }
    
    public function missingReturnType()
    {
        return 10;
    }
}

