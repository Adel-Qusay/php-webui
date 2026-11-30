# Contributing to PHP WebUI

Thank you for considering a contribution! 🎉

## How to Contribute

1. **Fork** the repository and clone your fork locally.
2. Create a **feature branch** (`git checkout -b feature/my-feature`).
3. Make your changes — keep the code **lightweight**: no npm, no heavy JS frameworks, pure PHP + Vanilla JS.
4. Ensure all PHP files pass syntax check (`php -l <file>`).
5. **Commit** with a clear message and push to your fork.
6. Open a **Pull Request** against `main`.

## Code Style

- **PHP**: PSR-12, strict types (`declare(strict_types=1)`), no globals.
- **JavaScript**: Vanilla ES2020+, IIFE modules, no transpiler required.
- **CSS**: BEM-ish class names prefixed with `ec-`, CSS variables for theming.
- **Security**: Every new endpoint must validate CSRF, sanitize input, and avoid raw SQL — always use PDO prepared statements.

## Reporting Bugs

Please open a GitHub Issue with:
- Steps to reproduce
- Expected vs. actual behavior
- PHP version and server info

## Security Issues

Please **do not** open public issues for security vulnerabilities. See [SECURITY.md](SECURITY.md) instead.

---

By contributing, you agree your code will be released under the **MIT License**.
