# Development Notes

## Composer Usage

**Important**: Composer commands should be run using `php composer.phar` rather than `composer` as a shortcut executable is not set up.

Examples:
- `php composer.phar install` - Install dependencies
- `php composer.phar update` - Update dependencies
- `php composer.phar require <package>` - Add a dependency
- `php composer.phar dump-autoload` - Regenerate autoloader

## Development Workflow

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
   
   Or run PHPStan tests specifically:
   ```bash
   vendor/bin/phpunit tests/Rules/
   ```

## Project Structure

- `src/Rules/` - PHPStan rule implementations
- `tests/` - Test files (to be created)
- `extension.neon` - Extension configuration file
- `phpstan.neon` - PHPStan configuration for this project
- `phpunit.xml` - PHPUnit test configuration

