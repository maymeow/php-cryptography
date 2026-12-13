# AGENTS.md

Instructions for AI coding agents working on `maymeow/cryptography`.

## Project

- A PHP library (`MayMeow\Cryptography`, PHP `~8.0`, ext-openssl) for AES encryption, RSA and EC signing, and key derivation. There is no entry point; consumers use the classes in `src/`.
- `src/` core classes, `src/Tools/` key readers and writers, `src/Exceptions/` exception types.
- `tools/quality/` repository checks, not part of the library.

## Commands

| Task | Command |
|---|---|
| Build (validate package, strict autoload) | `composer build` |
| Tests | `composer test` |
| Format | `composer fmt` |
| Format check | `composer fmt-check` |
| Lint (PHPCS, PHPStan, repository policy) | `composer lint` |
| Dependency audit | `composer vuln` |
| Everything | `composer check` |

- `composer lint` is the lint command. A bare `phpcs` skips `phpcs.xml`, PHPStan and the repository policy.
- `composer fmt` exits non-zero when it changed files.
- Run `composer check` before you call a change done.

## Git workflow

- **Never work on `main`.** Do not commit to it and never push to it directly.
- If you are on `main`, create a branch before changing anything.
- Changes reach `main` only through a reviewed pull request.

## Task scope

- **The assigned task is the scope.** Work on what was asked until it is done. No unrelated refactoring, features or cleanups.
- **Anything the task needs is part of the task:** bugs in the code you change, missing tests, docs for changed behaviour, checks your change breaks. These never go to the backlog.
- **Out-of-scope findings** go to `docs/BACKLOG.txt` as `Type: bug` or `finding` with location and reproduction, and are listed in the PR description. Do not fix them in this change.
- **Security vulnerabilities are never written into the repository, commits, issues or PRs.** This repository is public. Tell the maintainer privately, see `SECURITY.md`.
- **A finding that blocks the task stops the task.** Do not work around it or pick an interpretation silently: ask, record the question in the backlog, and report the task as not done.
- **Never report partial work as done.** "Moved to backlog" is not "done".

## Finishing a task

1. `composer check` passes.
2. `README.md` or `docs/`, `CHANGELOG.md` (user-visible changes) and `docs/CHANGELOG.txt` are updated in the same change.
3. The work is committed on the task branch with a message that says what and why, pushed, and a pull request against `main` is opened with the GitHub CLI your environment prescribes. The description lists what was done, how it was verified, and backlog items added.

Never merge the pull request yourself.

## Architecture

- `src/Exceptions/` depends on nothing else in the library. The core must not depend on `src/Tools/`. Library code never depends on tests or `tools/` (repository policy).
- Do not create a class by copying an existing one. Identical function bodies fail the repository policy; move shared code into one class.

## Error handling and security

- Never discard a failure silently: no `@`, no empty `catch` (PHPCS).
- Catch specific exception classes, not `\Exception` or `\Throwable` (repository policy).
- Check the return value of every `openssl_*` call and compare it strictly with `===`. Several of them report errors with a value that is truthy (review only).
- Compare strictly (PHPCS, PHPStan strict rules).
- No `eval`, shell execution, `var_dump` or weak hashes (PHPStan disallowed calls).
- Close files and other resources; name magic values as constants (review only).

## Lint rules

- `composer lint` must report nothing new. Fix the cause; do not suppress to get green.
- A suppression names the rule and gives a reason: `// phpcs:ignore Standard.Category.Sniff -- reason` or `// @phpstan-ignore identifier (reason)`.
- The baselines (`phpstan-baseline.neon`, `exclude-pattern` entries in `phpcs.xml` and `phpcs.format.xml`, the constants in `tests/Quality/SourcePolicyTest.php`) only shrink. Never add to them.
- A `phpcs.xml` exclusion covers a whole file for that rule. When you edit such a file, do not add new violations of that rule.

## Documentation

- User documentation is `README.md`; developer documentation is in `docs/`.
- `docs/IMPLEMENTATION.txt` is the specification; follow it.
- **`CHANGELOG.md`** (Keep a Changelog): every user-visible change under `## [Unreleased]`.
- **`docs/CHANGELOG.txt`**: what was implemented, and the "Current status" block.
- **`docs/BACKLOG.txt`**: ideas, open decisions and out-of-scope findings. Not a place to defer the assigned task.

## Comments

- **No "what" comments** inside function bodies (review only). Extract a function or rename instead.
- **Short "why" comments** are allowed: one line for a reason the code cannot express.
- **No `TODO`, `FIXME`, `HACK`, `WORKAROUND`, `TEMP`** and no comments excusing shortcuts (PHPCS, repository policy).
- **No commented-out code** (PHPCS).
- Otherwise allowed: doc comments on public API (required on public methods, repository policy), doc comments on internal functions with a non-obvious contract, tool directives, and suppressions with rule and reason.
- Every new PHP file starts with `declare(strict_types=1);` (PHPCS).
