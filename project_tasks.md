# Project Tasks

## Overview
Build a PHPStan extension that validates return types for class methods and functions according to three main rules:
1. All known return types must be specified
2. Return types must be the exact (lead) type, not a super/parent type
3. All return types must meet some contract (rules to be clarified)

## Current Status
✅ **Phase 1 Complete**: Basic extension structure and return type presence validation working
- Extension successfully detects missing return types
- Rules registered and functioning
- Test fixtures created
- Extension name: `danack/totally-typed`

✅ **Phase 2 Complete**: Exact type (lead type) validation working
- Type resolution implemented using PHPStan's reflection API
- Inferred return type analysis implemented by analyzing function bodies
- Parent type detection working correctly
- Extension successfully detects when declared return type is a parent of inferred type
- Test cases added and passing

✅ **Phase 3 Complete**: Configuration system implemented
- Class filtering via `analyzedClasses` parameter (supports patterns)
- Subtype requirement via `requiredSubtypeType` parameter
- Configuration class with pattern matching logic
- Unit tests for configuration (6 tests passing)
- Integration with rules working

## High-Level Tasks

### 1. Project Setup and Foundation
- [x] Set up PHPStan extension project structure
- [x] Configure Composer dependencies (phpstan/phpstan, phpstan/extension-installer)
- [x] Create basic extension configuration file
- [x] Set up development environment and testing framework
- [x] Review PHPStan extension documentation and examples

### 2. Core Extension Infrastructure
- [x] Create custom PHPStan rule class(es) for return type validation
- [x] Implement rule registration in extension configuration
- [x] Set up rule to inspect class methods
- [x] Set up rule to inspect functions
- [x] Create error message formatting and reporting

### 3. Return Type Presence Validation
- [x] Implement logic to detect when return types are missing
- [~] Identify "known return types" (clarify what constitutes "known") - Basic implementation: checks if return type is declared
- [x] Handle edge cases (void, never, mixed, union types, etc.) - Complete: void/never/mixed types properly skipped, union types handled
- [x] Test return type presence validation - Test fixtures created (ErrorsController, WorksController, EdgeCaseController), extension successfully detects missing return types

### 4. Exact Type (Lead Type) Validation
- [x] Implement logic to detect when return type is a parent/super type instead of exact type - Implemented using PHPStan's isSuperTypeOf()
- [x] Determine the "lead" type for a given return value - Implementation analyzes return statements, handles union types correctly
- [x] Compare declared return type against actual lead type - Working: compares declared vs inferred types
- [x] Handle inheritance hierarchies and type resolution - Working: uses PHPStan's reflection API and type system
- [x] Test exact type validation - Tests added and passing (ParentTypeController, ErrorsController tests)

### 5. Contract Validation
- [x] Clarify and document contract rules/requirements - Implemented as `requiredSubtypeType` configuration
- [x] Design contract validation system - Configuration-based subtype requirement system
- [x] Implement contract checking logic - `isSubtypeOf()` method in ReturnTypeAnalyser
- [x] Integrate contract validation with other rules - Integrated into ClassMethodReturnTypeValidationRule
- [x] Test contract validation - Unit tests and integration tests complete (subtype requirement fully tested)

### 6. Testing and Quality Assurance
- [x] Create test fixtures with various return type scenarios - Fixtures created (ErrorsController, WorksController, ParentTypeController, ConfigTestController, Response classes)
- [x] Write unit tests for each validation rule - Tests created and passing (12 tests total: 10 passing, 2 skipped)
- [x] Create integration tests with PHPStan - Tests working with PHPStan's test framework
- [x] Write unit tests for configuration - ExtensionConfigurationTest with 6 comprehensive tests
- [x] Test edge cases and complex scenarios - Edge cases tested (void, never, mixed types handled correctly), union types with subtype requirements partially tested
- [x] Validate error messages are clear and actionable - Error messages working and descriptive
- [x] Integration tests for configuration - Comprehensive integration tests added and passing

### 7. Documentation and Examples
- [x] Document extension configuration and usage - Configuration documented in README with examples
- [x] Create examples demonstrating valid and invalid return types - Test fixtures serve as examples, README includes code examples
- [x] Document each validation rule with examples - Complete: README includes detailed examples for all three validation rules
- [x] Update README with installation and usage instructions - Complete with configuration examples
- [x] Create configuration documentation - README_CONFIGURATION.md created with detailed examples

### 8. Polish and Release
- [x] Code review and refactoring - Code reviewed, bug fixes applied, documentation updated
- [x] Finalize error messages and user experience - Error messages are clear and descriptive
- [x] Integration tests - Comprehensive integration tests completed for all configuration features
- [ ] Prepare for release (versioning, changelog, etc.) - Not started

## Summary: What's Left to Do

### High Priority
1. **Complete Function Support** - ✅ Basic function support implemented (missing return type detection works). Full validation (parent types, unions) needs improved function reflection in test framework.
2. **Edge Case Handling** - ✅ Improved handling of void, never, mixed types - these are now properly skipped during validation
3. **Integration Tests** - ✅ Complete: Integration tests added for class filtering and subtype requirement validation

### Medium Priority
4. **Documentation Refinement** - Documentation is comprehensive; could add more examples if needed
5. **Code Review** - ✅ Completed: Code reviewed, bug fix applied (function name in error message)

### Low Priority / Future Enhancements
7. **Release Preparation** - Create versioning strategy, changelog, and release documentation
8. **Advanced Features** - Consider additional validation rules or configuration options based on user feedback

## Test Coverage Status

- **Total Tests**: 17 (17 passing, 0 skipped)
- **Unit Tests**: 6 tests for ExtensionConfiguration (all passing)
- **Integration Tests**: 11 tests for rules (all passing)
  - ClassMethodReturnTypeValidationRule: 4 tests (all passing, includes edge cases)
  - ReturnTypeValidationRule: 2 tests (all passing)
  - ClassMethodReturnTypeValidationRuleConfig: 5 tests (all passing, includes comprehensive integration tests)
- **Coverage**: Core functionality well-tested, edge cases (void/never/mixed) handled, function validation partially implemented, configuration integration fully tested
- See `TEST_COVERAGE.md` for detailed breakdown

