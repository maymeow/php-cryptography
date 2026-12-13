<?php

declare(strict_types=1);

namespace MayMeow\Cryptography\Quality;

use PhpToken;

/**
 * Repository rules that neither PHP_CodeSniffer nor PHPStan can check.
 *
 * Every check takes PHP source and returns one message per violation,
 * prefixed with the line number.
 */
final class SourcePolicy
{
    private const MARKER = '/\b(?:TODO|FIXME|HACK|WORKAROUND|TEMP)\b|(?i:@todo\b|@fixme\b|\btodo:|\bfixme:)/';

    private const EXPLAINED_PHPCS = '/phpcs:(?:ignore|disable)\s+\w+(?:\.\w+)+(?:\s*,\s*\w+(?:\.\w+)+)*\s+--\s+\S/';

    private const MINIMUM_DUPLICATE_TOKENS = 20;

    private const COMMENTS = [T_COMMENT, T_DOC_COMMENT];

    private const MODIFIERS = [T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_ABSTRACT, T_FINAL];

    /**
     * @return list<string>
     */
    public function workaroundMarkers(string $code): array
    {
        $violations = [];

        foreach ($this->commentLines($code) as [$line, $text]) {
            if (preg_match(self::MARKER, $text) === 1) {
                $violations[] = "$line: workaround marker; fix it or record it in docs/BACKLOG.txt";
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public function unexplainedSuppressions(string $code): array
    {
        $violations = [];

        foreach ($this->commentLines($code) as [$line, $text]) {
            if (preg_match('/codingStandardsIgnore|phpcs:ignoreFile|@phpstan-ignore-(?:next-)?line/', $text) === 1) {
                $violations[] = "$line: blanket suppression; name the rule and give a reason";
                continue;
            }

            $isSniffSuppression = preg_match('/phpcs:(?:ignore|disable)/', $text) === 1;

            if ($isSniffSuppression && preg_match(self::EXPLAINED_PHPCS, $text) !== 1) {
                $violations[] = "$line: write the suppression as \"phpcs:ignore Standard.Category.Sniff -- reason\"";
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public function broadCatches(string $code): array
    {
        $tokens = $this->significantTokens($code);
        $violations = [];

        foreach ($tokens as $index => $token) {
            if (!$token->is(T_CATCH)) {
                continue;
            }

            for ($next = $index + 2; isset($tokens[$next]) && !$tokens[$next]->is([T_VARIABLE, ')']); $next++) {
                if (in_array(ltrim($tokens[$next]->text, '\\'), ['Exception', 'Throwable'], true)) {
                    $violations[] = "$token->line: broad catch; catch the specific exception class";
                }
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public function undocumentedPublicMethods(string $code): array
    {
        $tokens = $this->tokensWithoutWhitespace($code);
        $violations = [];

        foreach ($tokens as $index => $token) {
            $name = $token->is(T_FUNCTION) ? ($tokens[$index + 1] ?? null) : null;

            if ($name === null || !$name->is(T_STRING) || $name->text === '__construct') {
                continue;
            }

            if (!$this->isHiddenOrDocumented($tokens, $index - 1)) {
                $violations[] = "$token->line: public method $name->text() needs a doc comment";
            }
        }

        return $violations;
    }

    /**
     * Layering: Exceptions depend on nothing, the core does not depend on Tools,
     * and library code never depends on tests or quality tooling.
     *
     * @return list<string>
     */
    public function boundaryViolations(string $path, string $code): array
    {
        $forbidden = '/\b(?:Tests|Quality)\\\\/';

        if (str_starts_with($path, 'src/Exceptions/')) {
            $forbidden = '/^\\\\?MayMeow\\\\Cryptography\\\\(?!Exceptions\b)\w+|\b(?:Tests|Quality)\\\\/';
        } elseif (preg_match('#^src/[^/]+$#', $path) === 1) {
            $forbidden = '/\b(?:Tools|Tests|Quality)\\\\/';
        }

        $violations = [];

        foreach ($this->significantTokens($code) as $token) {
            $isName = $token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED]);

            if ($isName && preg_match($forbidden, $token->text) === 1) {
                $violations[] = "$token->line: $path must not depend on $token->text";
            }
        }

        return $violations;
    }

    /**
     * Bodies of named functions, normalised so that formatting and comments do not matter.
     * Bodies too short to be worth sharing are left out.
     *
     * @return array<string, string> function name => normalised body
     */
    public function functionBodies(string $code): array
    {
        $tokens = $this->significantTokens($code);
        $bodies = [];

        foreach ($tokens as $index => $token) {
            $name = $token->is(T_FUNCTION) ? ($tokens[$index + 1] ?? null) : null;

            if ($name === null || !$name->is(T_STRING)) {
                continue;
            }

            $body = $this->bodyTokens($tokens, $index);

            if (count($body) >= self::MINIMUM_DUPLICATE_TOKENS) {
                $bodies[$name->text] = implode(' ', $body);
            }
        }

        return $bodies;
    }

    /**
     * @param list<PhpToken> $tokens
     * @return list<string>
     */
    private function bodyTokens(array $tokens, int $start): array
    {
        $body = [];
        $depth = 0;

        for ($index = $start; isset($tokens[$index]); $index++) {
            $text = $tokens[$index]->text;

            if ($depth === 0 && $text === ';') {
                break;
            }

            if ($text === '{' || $tokens[$index]->is([T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                $depth++;
            } elseif ($text === '}' && --$depth === 0) {
                break;
            }

            if ($depth > 0) {
                $body[] = $text;
            }
        }

        return $body;
    }

    /**
     * @param list<PhpToken> $tokens
     */
    private function isHiddenOrDocumented(array $tokens, int $index): bool
    {
        for (; $index >= 0 && $tokens[$index]->is(self::MODIFIERS); $index--) {
            if ($tokens[$index]->is([T_PROTECTED, T_PRIVATE])) {
                return true;
            }
        }

        return $index >= 0 && $tokens[$index]->is(T_DOC_COMMENT);
    }

    /**
     * @return list<array{int, string}>
     */
    private function commentLines(string $code): array
    {
        $lines = [];

        foreach (PhpToken::tokenize($code) as $token) {
            if (!$token->is(self::COMMENTS)) {
                continue;
            }

            foreach (explode("\n", $token->text) as $offset => $text) {
                $lines[] = [$token->line + $offset, $text];
            }
        }

        return $lines;
    }

    /**
     * @return list<PhpToken>
     */
    private function tokensWithoutWhitespace(string $code): array
    {
        return array_values(array_filter(
            PhpToken::tokenize($code),
            static fn (PhpToken $token): bool => !$token->is(T_WHITESPACE)
        ));
    }

    /**
     * @return list<PhpToken>
     */
    private function significantTokens(string $code): array
    {
        return array_values(array_filter(
            $this->tokensWithoutWhitespace($code),
            static fn (PhpToken $token): bool => !$token->is(self::COMMENTS)
        ));
    }
}
