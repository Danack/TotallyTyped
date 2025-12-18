# Configuration

The `totally-typed` extension can be configured in your `phpstan.neon` file.

## Configuration Options

### analyzedClasses

List of class names or patterns to analyze. If empty, all classes are analyzed.

**Example:**
```neon
services:
    -
        class: PhpStanReturnTypes\Configuration\ExtensionConfiguration
        arguments:
            analyzedClasses:
                - "*Controller"  # Matches all classes ending with Controller
                - "App\\Controllers\\*"  # Matches all classes in App\Controllers namespace
                - "MySpecificClass"  # Exact class name match
            requiredSubtypeType: null
```

**Pattern Support:**
- `"*Controller"` - Matches classes ending with "Controller"
- `"App\\*"` - Matches classes starting with "App\\"
- `"MyClass"` - Exact class name match

### requiredSubtypeType

Return types must be a subtype of this type (class or interface name). Set to `null` to disable this check.

**Example:**
```neon
services:
    -
        class: PhpStanReturnTypes\Configuration\ExtensionConfiguration
        arguments:
            analyzedClasses: []
            requiredSubtypeType: "PhpStanReturnTypes\Tests\Responses\ResponseType"
```

This ensures all return types in analyzed classes implement or extend the specified type.

## Complete Example

```neon
parameters:
    level: 8

includes:
    - vendor/danack/totally-typed/extension.neon

services:
    -
        class: PhpStanReturnTypes\Configuration\ExtensionConfiguration
        arguments:
            analyzedClasses:
                - "*Controller"
            requiredSubtypeType: "PhpStanReturnTypes\Tests\Responses\ResponseType"
```

