# Development

## Requirements

- PHP 8.0 or newer with the openssl, mbstring, simplexml, tokenizer and xmlwriter extensions
- Composer 2.4 or newer

Tool versions are pinned in `composer.lock`. A dev container is described in the README.

## Tasks

| Task | Command |
|---|---|
| Install | `composer install` |
| Build | `composer build` |
| Tests | `composer test` |
| Format | `composer fmt` |
| Format check | `composer fmt-check` |
| Lint | `composer lint` |
| Dependency audit | `composer vuln` |
| Everything | `composer check` |

## Tests

PHPUnit tests are in `tests/`. `tests/Quality/` checks the repository rules.
Tests write keys into the git-ignored `keystore/` directory.

## Lint

| Rule | Enforced by |
|---|---|
| Formatting, import order | `phpcs.format.xml` |
| Comments, complexity, unused code, strict comparison | `phpcs.xml` |
| Types, strict rules, forbidden calls | `phpstan.neon` |
| Markers, suppressions, broad catch, layering, duplicates, doc comments | `tests/Quality/` |
| Vulnerable dependencies | `composer audit` |

Review only: "what" comments, magic values, resource handling, mutable static
state, spelling, checked `openssl_*` return values.

Commented-out code is detected per comment block, so a line of code inside a
longer prose comment can slip through.

Existing findings are baselined, see `docs/BACKLOG.txt` B-2.
