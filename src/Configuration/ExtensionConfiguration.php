<?php

declare(strict_types=1);

namespace PhpStanReturnTypes\Configuration;

/**
 * Configuration for the totally-typed extension.
 */
class ExtensionConfiguration
{
    /**
     * @param array<string> $analyzedClasses List of class names (or patterns) to analyze
     * @param string|null $requiredSubtypeType Return types must be a subtype of this type (class or interface name)
     */
    public function __construct(
        private array $analyzedClasses = [],
        private ?string $requiredSubtypeType = null
    ) {
    }

    /**
     * Check if a class should be analyzed.
     *
     * @param string $className Fully qualified class name
     * @return bool True if the class should be analyzed
     */
    public function shouldAnalyzeClass(string $className): bool
    {
        // Always exclude the extension's own namespace to prevent self-analysis
        if (str_starts_with($className, 'PhpStanReturnTypes\\')) {
            // Only analyze test classes in the extension's namespace
            if (str_starts_with($className, 'PhpStanReturnTypes\\Tests\\')) {
                // If no classes specified, analyze test classes
                if (empty($this->analyzedClasses)) {
                    return true;
                }
            } else {
                // Exclude extension's own source code (non-test classes)
                return false;
            }
        }
        
        // If no classes specified, analyze all classes
        if (empty($this->analyzedClasses)) {
            return true;
        }

        // Check if class name matches any pattern
        foreach ($this->analyzedClasses as $pattern) {
            // Support exact match
            if ($className === $pattern) {
                return true;
            }
            
            // Support suffix match (e.g., "*Controller" matches "MyController")
            if (str_ends_with($pattern, '*')) {
                $prefix = substr($pattern, 0, -1);
                if (str_starts_with($className, $prefix)) {
                    return true;
                }
            }
            
            // Support prefix match (e.g., "App\\*" matches "App\\Controllers\\MyController")
            if (str_starts_with($pattern, '*')) {
                $suffix = substr($pattern, 1);
                if (str_ends_with($className, $suffix)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Get the required subtype type that all return types must implement/extend.
     *
     * @return string|null The required type name, or null if not configured
     */
    public function getRequiredSubtypeType(): ?string
    {
        return $this->requiredSubtypeType;
    }
}

