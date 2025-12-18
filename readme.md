
# PHPStan Return Types Extension

The goal of this project is to build a PHPStan extension that inspects certain class methods and functions to check that the function definition:

1. Has all known return types specified.
2. The return types are the exact (aka lead) type i.e. not a super/parent type.
3. All of the return types meet some contract. This still needs some clarification on precise rules.

## Project Status

### ✅ Completed Setup

- **Project Structure**: Basic PHPStan extension structure created
- **Composer Configuration**: `composer.json` configured with:
  - PHPStan as a dependency
  - PHPUnit for testing
  - PSR-4 autoloading configured
  - Extension installer support
- **Extension Configuration**: `extension.neon` file created with two rules registered:
  - `ReturnTypeValidationRule` - for function validation
  - `ClassMethodReturnTypeValidationRule` - for class method validation
- **Development Files**:
  - `phpstan.neon` - PHPStan configuration for the project itself
  - `phpunit.xml` - PHPUnit test configuration
  - `.gitignore` - Git ignore file

### 📝 Current Implementation State

**Rule Implementation:**
- `src/Rules/ReturnTypeValidationRule.php` - Validates functions
- `src/Rules/ClassMethodReturnTypeValidationRule.php` - Validates class methods

**Features Implemented:**
- ✅ Detects missing return types for both class methods and standalone functions
- ✅ Detects when declared return type is a parent/super type instead of exact type
- ✅ Analyzes function bodies to infer actual return types
- ✅ Handles union types (detects incomplete unions)
- ✅ Handles edge cases (void, never, mixed types are appropriately skipped)
- ✅ Configuration system for class filtering and subtype requirements
- ✅ Provides clear error messages with exact vs parent type information
- ✅ Comprehensive test coverage (17 tests, all passing)

**Example Errors:**
- `Method X::Y() must have a return type specified.`
- `Method X::Y() return type should be the exact type OkResponse, not the parent type object.`

### ✅ Completed Features

1. **Contract Validation** (see `project_tasks.md` for detailed breakdown):
   - ✅ Implemented as `requiredSubtypeType` configuration option
   - ✅ Validates that return types meet specified contract/interface
   - ✅ Fully tested with integration tests

2. **Edge Case Handling**:
   - ✅ Proper handling of void, never, mixed types (skipped appropriately)
   - ✅ Union type analysis (detects incomplete unions)
   - ✅ Complex control flow scenarios handled via PHPStan's type system

3. **Function Support**:
   - ✅ Basic function return type validation (missing types detected)
   - ⚠️ Full validation (parent types, unions) limited by test framework reflection

4. **Documentation**:
   - ✅ Comprehensive examples of valid/invalid return types
   - ✅ Detailed documentation for each validation rule
   - ✅ Configuration documentation with examples

### 🚧 Future Enhancements

See `project_tasks.md` for detailed task breakdown. Remaining work focuses on:
- Release preparation (versioning, changelog)
- Enhanced function validation (pending test framework improvements)

## Development

See `developing.md` for development notes and conventions.

### Setup

1. Install dependencies:
   ```bash
   php composer.phar install
   ```

2. Run PHPStan on the project:
   ```bash
   vendor/bin/phpstan analyse
   ```

3. Run tests:
   ```bash
   vendor/bin/phpunit
   ```

### Project Structure

```
PhpStanReturnTypes/
├── src/
│   └── Rules/
│       ├── ReturnTypeValidationRule.php          # Validates functions
│       └── ClassMethodReturnTypeValidationRule.php # Validates class methods
├── tests/                                        # (To be created)
├── composer.json                                 # Dependencies and autoloading
├── extension.neon                                # Extension configuration
├── phpstan.neon                                  # PHPStan config for this project
├── phpunit.xml                                   # PHPUnit configuration
└── project_tasks.md                              # Detailed task breakdown
```

### Extension Usage

Once installed via Composer, the extension will be automatically registered if `phpstan/extension-installer` is used. Otherwise, include `extension.neon` in your PHPStan configuration:

```neon
includes:
    - vendor/danack/totally-typed/extension.neon
```

### Configuration

The extension can be configured in your `phpstan.neon` file by overriding the `ExtensionConfiguration` service:

```neon
services:
    -
        class: PhpStanReturnTypes\Configuration\ExtensionConfiguration
        arguments:
            # List of class names or patterns to analyze
            # Empty array means analyze all classes
            analyzedClasses:
                - "*Controller"  # Matches classes ending with Controller
                - "App\\Controllers\\*"  # Matches classes in App\Controllers namespace
            
            # Return types must be a subtype of this type (class or interface name)
            # Set to null to disable this check
            requiredSubtypeType: "PhpStanReturnTypes\Tests\Responses\ResponseType"
```

**Configuration Options:**

- `analyzedClasses`: Array of class names or patterns to analyze. If empty, all classes are analyzed.
  - Supports patterns: `"*Controller"` matches classes ending with "Controller"
  - `"App\\*"` matches classes starting with "App\\"
  - Exact class name matches are also supported

- `requiredSubtypeType`: Return types must be a subtype of this type (class or interface name). Set to `null` to disable this check.

**Example: Analyze only Controllers and require ResponseType:**
```neon
includes:
    - vendor/danack/totally-typed/extension.neon

services:
    -
        class: PhpStanReturnTypes\Configuration\ExtensionConfiguration
        arguments:
            analyzedClasses:
                - "*Controller"
            requiredSubtypeType: "App\ResponseType"
```

This configuration will:
- Only analyze classes ending with "Controller"
- Require all return types in those classes to implement/extend `App\ResponseType`

### Validation Rules

The extension enforces three main validation rules:

1. **Return Type Presence**: All methods/functions must declare a return type
2. **Exact Type Requirement**: Return types must be the exact (lead) type, not a parent/super type
3. **Contract Validation**: (Optional) Return types must meet a configured contract/subtype requirement

### Rule 1: Return Type Presence

All class methods and functions must have an explicit return type declaration.

**❌ Invalid - Missing Return Type:**
```php
class Example {
    public function getValue() {  // ❌ Error: must have return type
        return 42;
    }
    
    function calculate() {  // ❌ Error: must have return type
        return 10 + 20;
    }
}
```

**✅ Valid - Return Type Declared:**
```php
class Example {
    public function getValue(): int {  // ✅ Correct
        return 42;
    }
    
    function calculate(): int {  // ✅ Correct
        return 10 + 20;
    }
}
```

**Note**: Magic methods (`__construct`, `__destruct`) are automatically skipped.

### Rule 2: Exact Type Requirement

The declared return type must match the most specific type that is actually returned (the "lead" type). Using a parent or super type instead of the exact type is not allowed.

**❌ Invalid - Parent Type Instead of Exact Type:**
```php
class Example {
    // Declaring parent type when exact child type is returned
    public function getResponse(): object {  // ❌ Error: should be OkResponse
        return new OkResponse();
    }
    
    // Declaring interface when concrete class is returned
    public function getTypedResponse(): ResponseType {  // ❌ Error: should be OkResponse
        return new OkResponse();
    }
    
    // Declaring parent class when child class is returned
    public function getSpecificResponse(): OkResponse {  // ❌ Error: should be SpecificOkResponse
        return new SpecificOkResponse();
    }
}
```

**✅ Valid - Exact Type Declared:**
```php
class Example {
    public function getResponse(): OkResponse {  // ✅ Correct - exact type
        return new OkResponse();
    }
    
    public function getSpecificResponse(): SpecificOkResponse {  // ✅ Correct - exact type
        return new SpecificOkResponse();
    }
}
```

**❌ Invalid - Incomplete Union Type:**
```php
class Example {
    // Missing ErrorResponse in union - function can return both types
    public function getResult(bool $flag): OkResponse {  // ❌ Error: should be OkResponse|ErrorResponse
        if ($flag) {
            return new ErrorResponse();
        }
        return new OkResponse();
    }
}
```

**✅ Valid - Complete Union Type:**
```php
class Example {
    public function getResult(bool $flag): OkResponse|ErrorResponse {  // ✅ Correct - all return types included
        if ($flag) {
            return new ErrorResponse();
        }
        return new OkResponse();
    }
}
```

**❌ Invalid - Incompatible Types:**
```php
class Example {
    // Declared type cannot accept the returned type
    public function getResponse(): OkResponse {  // ❌ Error: stdClass is incompatible with OkResponse
        return new \StdClass();
    }
}
```

### Rule 3: Contract Validation (Optional)

When `requiredSubtypeType` is configured, all return types must be a subtype of the specified type (implement an interface or extend a class).

**Example Configuration:**
```neon
services:
    -
        class: PhpStanReturnTypes\Configuration\ExtensionConfiguration
        arguments:
            analyzedClasses: []
            requiredSubtypeType: "App\ResponseType"
```

**❌ Invalid - Return Type Doesn't Meet Contract:**
```php
// With requiredSubtypeType: "App\ResponseType"
class Example {
    public function getResponse(): \StdClass {  // ❌ Error: stdClass is not a subtype of ResponseType
        return new \StdClass();
    }
}
```

**✅ Valid - Return Type Meets Contract:**
```php
// With requiredSubtypeType: "App\ResponseType"
class Example {
    public function getResponse(): OkResponse {  // ✅ Correct - OkResponse implements ResponseType
        return new OkResponse();
    }
}
```

### Edge Cases

The extension intelligently handles special types:

**✅ Valid - Void Types:**
```php
class Example {
    public function doSomething(): void {  // ✅ Correct - void is allowed
        // No return statement
    }
}
```

**✅ Valid - Never Types:**
```php
class Example {
    public function terminate(): never {  // ✅ Correct - never is allowed
        throw new \Exception("Never returns");
    }
}
```

**✅ Valid - Mixed Types:**
```php
class Example {
    public function getData(): mixed {  // ✅ Correct - mixed is intentionally vague
        return rand(0, 1) ? "string" : 42;
    }
}
```

**Note**: `void`, `never`, and `mixed` types are skipped during exact type validation as they serve specific purposes.

## Resources

- [PHPStan Extension Writing Guide](https://phpstan.org/user-guide/extension-library)
- [Example Extension: phpstan-strict-rules](https://github.com/phpstan/phpstan-strict-rules)