<?php

declare(strict_types=1);

namespace MayMeow\Cryptography\Tests\Quality;

use MayMeow\Cryptography\Quality\SourcePolicy;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class SourcePolicyTest extends TestCase
{
    private const ALL_DIRECTORIES = ['src', 'tests', 'tools', 'examples'];

    /**
     * Violations that predate the bootstrap (docs/BACKLOG.txt B-2). Only ever lower these counts.
     */
    private const BASELINE_COUNTS = [
        'workaroundMarkers' => ['src/AESCryptoServiceProvider.php' => 2],
        'undocumentedPublicMethods' => ['src/CryptoKey.php' => 1],
        'boundaryViolations' => ['src/RSACryptoServiceProvider.php' => 1],
    ];

    /**
     * RSA and EC classes were copied from each other before the bootstrap (docs/BACKLOG.txt B-3).
     */
    private const BASELINE_DUPLICATES = [
        'src/ECCryptoServiceProvider.php::getFingerPrint = src/RSACryptoServiceProvider.php::getFingerPrint',
        'src/ECParameters.php::encryptPrivateKey = src/RSAParameters.php::encryptPrivateKey',
        'src/ECParameters.php::decryptPrivateKey = src/RSAParameters.php::decryptPrivateKey',
        'src/ECParameters.php::getPrivateKey = src/RSAParameters.php::getPrivateKey',
        'src/ECParameters.php::getFingerprint = src/RSAParameters.php::getFingerprint',
    ];

    public function testReportsWorkaroundMarkers(): void
    {
        $code = "<?php\n// HACK for now\n/**\n * @todo later\n */\n\$template = 'TODO';\n";

        self::assertCount(2, (new SourcePolicy())->workaroundMarkers($code));
    }

    public function testReportsSuppressionsWithoutRuleAndReason(): void
    {
        $code = "<?php\n// phpcs:ignore\n// phpcs:disable Generic.Files.LineLength\n// @phpstan-ignore-line\n"
            . "// phpcs:ignore Generic.Files.LineLength -- long test vector\n";

        self::assertCount(3, (new SourcePolicy())->unexplainedSuppressions($code));
    }

    public function testReportsBroadCatches(): void
    {
        $code = '<?php try { f(); } catch (\Throwable $e) {} catch (DecryptException $e) {}';

        self::assertCount(1, (new SourcePolicy())->broadCatches($code));
    }

    public function testReportsUndocumentedPublicMethods(): void
    {
        $code = '<?php class A { public function a() {} /** Doc */ public function b() {} private function c() {} }';

        self::assertCount(1, (new SourcePolicy())->undocumentedPublicMethods($code));
    }

    public function testReportsForbiddenDependencies(): void
    {
        $policy = new SourcePolicy();
        $code = '<?php use MayMeow\Cryptography\Tools\RsaParametersReader;';

        self::assertCount(1, $policy->boundaryViolations('src/CryptoKey.php', $code));
        self::assertCount(1, $policy->boundaryViolations('src/Exceptions/EncryptException.php', $code));
        self::assertCount(0, $policy->boundaryViolations('src/Tools/RsaParametersWriter.php', $code));
    }

    public function testFindsBodiesThatDifferOnlyInFormatting(): void
    {
        $policy = new SourcePolicy();
        $first = '<?php function a($x) { $y = $x + 1; $z = $y * 2; return $z + $y + $x; }';
        $second = "<?php function b(\$x)\n{\n    // sum\n    \$y = \$x + 1;\n    \$z = \$y * 2;\n"
            . "    return \$z + \$y + \$x;\n}";

        self::assertSame($policy->functionBodies($first)['a'], $policy->functionBodies($second)['b']);
    }

    public function testRepositoryHasNoNewViolations(): void
    {
        $policy = new SourcePolicy();
        $found = [];

        foreach ($this->sources(self::ALL_DIRECTORIES) as $path => $code) {
            $found['workaroundMarkers'][$path] = $policy->workaroundMarkers($code);
            $found['unexplainedSuppressions'][$path] = $policy->unexplainedSuppressions($code);
        }

        foreach ($this->sources(['src']) as $path => $code) {
            $found['broadCatches'][$path] = $policy->broadCatches($code);
            $found['undocumentedPublicMethods'][$path] = $policy->undocumentedPublicMethods($code);
            $found['boundaryViolations'][$path] = $policy->boundaryViolations($path, $code);
        }

        foreach ($found as $rule => $files) {
            foreach ($files as $path => $violations) {
                self::assertCount(
                    self::BASELINE_COUNTS[$rule][$path] ?? 0,
                    $violations,
                    "$rule in $path (lower BASELINE_COUNTS when you remove one, never raise it):\n"
                        . implode("\n", $violations)
                );
            }
        }
    }

    public function testRepositoryHasNoNewDuplicateFunctions(): void
    {
        $policy = new SourcePolicy();
        $owners = [];

        foreach ($this->sources(['src', 'tools']) as $path => $code) {
            foreach ($policy->functionBodies($code) as $name => $body) {
                $owners[$body][] = "$path::$name";
            }
        }

        $duplicates = array_map(
            static fn (array $group): string => implode(' = ', $group),
            array_values(array_filter($owners, static fn (array $group): bool => count($group) > 1))
        );

        self::assertEqualsCanonicalizing(
            self::BASELINE_DUPLICATES,
            $duplicates,
            'Identical function bodies: move the code into one shared class instead of copying it.'
        );
    }

    /**
     * @param list<string> $directories
     * @return iterable<string, string> relative path => source
     */
    private function sources(array $directories): iterable
    {
        $root = dirname(__DIR__, 2) . '/';

        foreach ($directories as $directory) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root . $directory, RecursiveDirectoryIterator::SKIP_DOTS)
            );
            $paths = [];

            foreach ($files as $file) {
                if ($file instanceof SplFileInfo && $file->getExtension() === 'php') {
                    $paths[] = $file->getPathname();
                }
            }

            // Duplicate groups are named in file order, which the file system does not guarantee.
            sort($paths);

            foreach ($paths as $path) {
                yield substr($path, strlen($root)) => (string) file_get_contents($path);
            }
        }
    }
}
