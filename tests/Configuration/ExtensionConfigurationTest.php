<?php

declare(strict_types=1);

namespace PhpStanReturnTypes\Tests\Configuration;

use PhpStanReturnTypes\Configuration\ExtensionConfiguration;
use PHPUnit\Framework\TestCase;

class ExtensionConfigurationTest extends TestCase
{
    public function testShouldAnalyzeClassWithEmptyListAnalyzesAll(): void
    {
        $config = new ExtensionConfiguration([], null);
        
        $this->assertTrue($config->shouldAnalyzeClass('AnyClass'));
        $this->assertTrue($config->shouldAnalyzeClass('AnotherClass'));
    }

    public function testShouldAnalyzeClassWithExactMatch(): void
    {
        $config = new ExtensionConfiguration(['MyClass'], null);
        
        $this->assertTrue($config->shouldAnalyzeClass('MyClass'));
        $this->assertFalse($config->shouldAnalyzeClass('OtherClass'));
    }

    public function testShouldAnalyzeClassWithSuffixPattern(): void
    {
        $config = new ExtensionConfiguration(['*Controller'], null);
        
        $this->assertTrue($config->shouldAnalyzeClass('MyController'));
        $this->assertTrue($config->shouldAnalyzeClass('UserController'));
        $this->assertFalse($config->shouldAnalyzeClass('MyService'));
        $this->assertFalse($config->shouldAnalyzeClass('ControllerHelper'));  // Doesn't start with Controller
    }

    public function testShouldAnalyzeClassWithPrefixPattern(): void
    {
        $config = new ExtensionConfiguration(['App\\*'], null);
        
        $this->assertTrue($config->shouldAnalyzeClass('App\\Controllers\\MyController'));
        $this->assertTrue($config->shouldAnalyzeClass('App\\Models\\User'));
        $this->assertFalse($config->shouldAnalyzeClass('Vendor\\Package\\Class'));
    }

    public function testShouldAnalyzeClassWithMultiplePatterns(): void
    {
        $config = new ExtensionConfiguration(['*Controller', 'App\\*'], null);
        
        $this->assertTrue($config->shouldAnalyzeClass('MyController'));
        $this->assertTrue($config->shouldAnalyzeClass('App\\Models\\User'));
        $this->assertFalse($config->shouldAnalyzeClass('OtherService'));
    }

    public function testGetRequiredSubtypeType(): void
    {
        $config1 = new ExtensionConfiguration([], null);
        $this->assertNull($config1->getRequiredSubtypeType());
        
        $config2 = new ExtensionConfiguration([], 'MyInterface');
        $this->assertEquals('MyInterface', $config2->getRequiredSubtypeType());
    }
}

