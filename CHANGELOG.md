# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Initial release of PHPStan Return Types Extension

## [0.1.0] - 2025-12-18

### Added
- **Return Type Presence Validation**: Detects when methods and functions are missing return type declarations
- **Exact Type Validation**: Validates that declared return types are the exact (lead) type, not a parent/super type
- **Contract Validation**: Configurable subtype requirement validation to ensure return types meet specified contracts/interfaces
- **Class Filtering**: Configuration option to analyze only specific classes using patterns (e.g., `*Controller`, `App\*`)
- **Union Type Support**: Proper detection of incomplete union types when declared type doesn't match all possible return paths
- **Edge Case Handling**: Appropriate skipping of validation for `void`, `never`, and `mixed` return types
- **Comprehensive Test Suite**: 17 tests covering all validation rules, edge cases, and configuration options
- **GitHub Actions CI**: Automated testing on PHP 8.1, 8.2, 8.3, 8.4, and 8.5
- **Full Documentation**: README with examples, configuration guide, and test coverage documentation

### Features

#### Return Type Presence Validation
- Detects missing return types for both class methods and standalone functions
- Provides clear error messages indicating which methods/functions need return types

#### Exact Type Validation  
- Identifies when a declared return type is a parent/super type instead of the exact inferred type
- Handles inheritance hierarchies correctly
- Detects incomplete union types (e.g., declaring `OkResponse` when `OkResponse|ErrorResponse` is returned)
- Provides detailed error messages showing both declared and inferred types

#### Contract Validation
- Configurable `requiredSubtypeType` option to enforce that all return types implement/extend a specific interface or class
- Validates both class methods and functions
- Integrates seamlessly with other validation rules

#### Configuration
- `analyzedClasses`: Array of class names or patterns to analyze (empty array analyzes all classes)
  - Supports suffix patterns: `*Controller`
  - Supports prefix patterns: `App\*`
  - Supports exact class names
- `requiredSubtypeType`: Optional fully qualified class/interface name that return types must be a subtype of

### Technical Details
- Built for PHPStan ^1.10
- Requires PHP ^8.1
- Uses PHPStan's reflection API for accurate type resolution
- Leverages PHPStan's type system for robust type inference and comparison
- Follows PHPStan extension best practices

### Documentation
- Comprehensive README with installation and usage instructions
- Detailed configuration guide (README_CONFIGURATION.md)
- Test coverage documentation (TEST_COVERAGE.md)
- Code examples demonstrating valid and invalid return types

[Unreleased]: https://github.com/danack/totally-typed/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/danack/totally-typed/releases/tag/v0.1.0

