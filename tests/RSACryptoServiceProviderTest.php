<?php

namespace MayMeow\Cryptography\Tests;

use MayMeow\Cryptography\AESCryptoServiceProvider;
use MayMeow\Cryptography\CryptoKey;
use MayMeow\Cryptography\Exceptions\InvalidKeyException;
use MayMeow\Cryptography\Exceptions\NotImplementedException;
use MayMeow\Cryptography\RSACryptoServiceProvider;
use MayMeow\Cryptography\RSAParameters;
use MayMeow\Cryptography\Tests\Tools\TestingParametersLocator;
use MayMeow\Cryptography\Tools\RsaParametersReader;
use MayMeow\Cryptography\Tools\RsaParametersWriter;
use PHPUnit\Framework\TestCase;

class RSACryptoServiceProviderTest extends TestCase
{
    protected string $salt = 'salt';
    protected string $passphrase = 'passphrase';

    /** @test */
    public function canEncryptAndDecryptText()
    {
        $plainText = "This is going to be encrypted!";
        $parameters = new RSAParameters();

        // Explicitly use RSA for encryption test
        $rsaConfig = [
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'private_key_bits' => 2048
        ];
        $parameters->generateKeys(passphrase: $this->passphrase, configArgs: $rsaConfig, salt: $this->salt);

        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($parameters);
        $encryptedTest = $rsa->encrypt($plainText);

        $this->assertEquals($plainText, $rsa->decrypt($encryptedTest, privateKeyPass: $this->passphrase, salt: $this->salt));
    }

    /**
     * @test
     * @dataProvider malformedSignatures
     */
    public function verifyWithEcKeysRejectsMalformedSignatures(string $signature): void
    {
        $parameters = new RSAParameters();
        $parameters->generateKeys(passphrase: $this->passphrase, salt: $this->salt);

        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($parameters);

        $this->assertFalse($rsa->verify('data that was never signed', $signature));
    }

    /**
     * @test
     * @dataProvider malformedSignatures
     */
    public function verifyWithRsaKeysRejectsMalformedSignatures(string $signature): void
    {
        $parameters = new RSAParameters();
        $parameters->generateKeys(
            passphrase: $this->passphrase,
            configArgs: ['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048],
            salt: $this->salt
        );

        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($parameters);

        $this->assertFalse($rsa->verify('data that was never signed', $signature));
    }

    /** @test */
    public function verifyWithEcKeysAcceptsOnlyTheMatchingData(): void
    {
        $plainText = 'This is going to be signed!';
        $parameters = new RSAParameters();
        $parameters->generateKeys(passphrase: $this->passphrase, salt: $this->salt);

        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($parameters);

        $signature = $rsa->sign($plainText, privateKeyPass: $this->passphrase, salt: $this->salt);

        $this->assertTrue($rsa->verify($plainText, $signature));
        $this->assertFalse($rsa->verify($plainText . 'tampered', $signature));
    }

    /** @test */
    public function verifyWithRsaKeysAcceptsOnlyTheMatchingData(): void
    {
        $plainText = 'This is going to be signed!';
        $parameters = new RSAParameters();
        $parameters->generateKeys(
            passphrase: $this->passphrase,
            configArgs: ['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048],
            salt: $this->salt
        );

        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($parameters);

        $signature = $rsa->sign($plainText, privateKeyPass: $this->passphrase, salt: $this->salt);

        $this->assertTrue($rsa->verify($plainText, $signature));
        $this->assertFalse($rsa->verify($plainText . 'tampered', $signature));
    }

    /** @return array<string, array{string}> */
    public function malformedSignatures(): array
    {
        return [
            'empty signature' => [''],
            'garbage signature' => [base64_encode('garbage')],
            'null bytes signature' => [base64_encode(str_repeat("\0", 72))],
        ];
    }

    /** @test */
    public function loadedRsaKeysWorkWithoutSetConfig(): void
    {
        $plainText = 'This is going to be encrypted!';
        $parameters = $this->rsaParameters();

        $locator = new TestingParametersLocator();
        $writer = new RsaParametersWriter($locator);
        $writer->write($parameters, privateKeyPass: $this->passphrase, salt: $this->salt);

        $before = new RSACryptoServiceProvider();
        $before->setParameters($parameters);
        $signatureBefore = $before->sign($plainText, privateKeyPass: $this->passphrase, salt: $this->salt);

        $loaded = (new RsaParametersReader($locator))->read();

        $after = new RSACryptoServiceProvider();
        $after->setParameters($loaded);

        $encrypted = $after->encrypt($plainText);
        $this->assertSame(
            $plainText,
            $after->decrypt($encrypted, privateKeyPass: $this->passphrase, salt: $this->salt)
        );

        $privateEncrypted = $after->privateEncrypt($plainText, privateKeyPass: $this->passphrase, salt: $this->salt);
        $this->assertSame($plainText, $after->publicDecrypt($privateEncrypted));

        $this->assertTrue($after->verify($plainText, $signatureBefore));
        $signatureAfter = $after->sign($plainText, privateKeyPass: $this->passphrase, salt: $this->salt);
        $this->assertTrue($before->verify($plainText, $signatureAfter));
    }

    /** @test */
    public function publicKeyOnlyParametersSupportPublicKeyOperations(): void
    {
        $plainText = 'This is going to be encrypted!';
        $parameters = $this->rsaParameters();

        $full = new RSACryptoServiceProvider();
        $full->setParameters($parameters);
        $signature = $full->sign($plainText, privateKeyPass: $this->passphrase, salt: $this->salt);
        $privateEncrypted = $full->privateEncrypt($plainText, privateKeyPass: $this->passphrase, salt: $this->salt);

        $publicOnly = new RSAParameters();
        $publicOnly->setPublicKey($parameters->getPublicKey());

        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($publicOnly);

        $encrypted = $rsa->encrypt($plainText);
        $this->assertNotSame($plainText, $encrypted);
        $this->assertTrue($rsa->verify($plainText, $signature));
        $this->assertSame($plainText, $rsa->publicDecrypt($privateEncrypted));
    }

    /** @test */
    public function privateKeyOnlyParametersSupportPrivateKeyOperations(): void
    {
        $plainText = 'This is going to be encrypted!';
        $parameters = $this->rsaParameters();

        $full = new RSACryptoServiceProvider();
        $full->setParameters($parameters);
        $encrypted = $full->encrypt($plainText);

        $encryptedKey = $parameters->getPrivateKey(encrypted: true, passphrase: $this->passphrase, salt: $this->salt);
        assert(is_string($encryptedKey));

        $privateOnly = new RSAParameters();
        $privateOnly->setPrivateKey($encryptedKey);

        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($privateOnly);

        $signature = $rsa->sign($plainText, privateKeyPass: $this->passphrase, salt: $this->salt);
        $this->assertTrue($full->verify($plainText, $signature));
        $this->assertSame(
            $plainText,
            $rsa->decrypt($encrypted, privateKeyPass: $this->passphrase, salt: $this->salt)
        );
        $privateEncrypted = $rsa->privateEncrypt($plainText, privateKeyPass: $this->passphrase, salt: $this->salt);
        $this->assertSame($plainText, $full->publicDecrypt($privateEncrypted));
    }

    /** @test */
    public function keyTypeComesFromTheKeyNotFromTheConfig(): void
    {
        $plainText = 'This is going to be encrypted!';
        $parameters = $this->rsaParameters();
        $parameters->setConfig([
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'ec' => ['curve_name' => 'prime256v1'],
        ]);

        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($parameters);

        $encrypted = $rsa->encrypt($plainText);
        $this->assertSame(
            $plainText,
            $rsa->decrypt($encrypted, privateKeyPass: $this->passphrase, salt: $this->salt)
        );

        $signature = $rsa->sign($plainText, privateKeyPass: $this->passphrase, salt: $this->salt);
        $rawSignature = base64_decode($signature, true);
        assert(is_string($rawSignature));
        $this->assertSame(
            1,
            openssl_verify(
                $plainText,
                $rawSignature,
                $parameters->getPublicKey(),
                OPENSSL_ALGO_SHA512
            )
        );
    }

    /** @test */
    public function loadedEcKeysStillSignAndRejectEncryption(): void
    {
        $plainText = 'This is going to be signed!';
        $parameters = new RSAParameters();
        $parameters->generateKeys(passphrase: $this->passphrase, salt: $this->salt);

        $locator = new TestingParametersLocator();
        $writer = new RsaParametersWriter($locator);
        $writer->write($parameters, privateKeyPass: $this->passphrase, salt: $this->salt);

        $loaded = (new RsaParametersReader($locator))->read();

        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($loaded);

        $signature = $rsa->sign($plainText, privateKeyPass: $this->passphrase, salt: $this->salt);
        $this->assertTrue($rsa->verify($plainText, $signature));

        $operations = [
            'encrypt' => fn () => $rsa->encrypt($plainText),
            'decrypt' => fn () => $rsa->decrypt('x', $this->passphrase, $this->salt),
            'privateEncrypt' => fn () => $rsa->privateEncrypt($plainText, $this->passphrase, $this->salt),
            'publicDecrypt' => fn () => $rsa->publicDecrypt('x'),
        ];

        foreach ($operations as $operation) {
            try {
                $operation();
                $this->fail('NotImplementedException was not thrown');
            } catch (NotImplementedException $e) {
                $this->assertStringContainsString('not supported with EC keys', $e->getMessage());
            }
        }
    }

    /** @test */
    public function rsaSignaturesUseSha512AndEcSignaturesUseSha256(): void
    {
        $data = 'algorithm check';

        $rsaParameters = $this->rsaParameters();
        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($rsaParameters);
        $rsaSignature = $rsa->sign($data, privateKeyPass: $this->passphrase, salt: $this->salt);
        $rawRsaSignature = base64_decode($rsaSignature, true);
        assert(is_string($rawRsaSignature));
        $this->assertSame(
            1,
            openssl_verify(
                $data,
                $rawRsaSignature,
                $rsaParameters->getPublicKey(),
                OPENSSL_ALGO_SHA512
            )
        );

        $ecParameters = new RSAParameters();
        $ecParameters->generateKeys(passphrase: $this->passphrase, salt: $this->salt);
        $ec = new RSACryptoServiceProvider();
        $ec->setParameters($ecParameters);
        $ecSignature = $ec->sign($data, privateKeyPass: $this->passphrase, salt: $this->salt);
        $rawEcSignature = base64_decode($ecSignature, true);
        assert(is_string($rawEcSignature));
        $this->assertSame(
            1,
            openssl_verify(
                $data,
                $rawEcSignature,
                $ecParameters->getPublicKey(),
                OPENSSL_ALGO_SHA256
            )
        );
    }

    /** @test */
    public function verifyReturnsFalseForUnreadablePublicKey(): void
    {
        $parameters = $this->rsaParameters();
        $parameters->setPublicKey('not a public key');

        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($parameters);

        $this->assertFalse($rsa->verify('data', base64_encode('signature')));
    }

    /** @test */
    public function publicKeyOperationsThrowForUnreadablePublicKey(): void
    {
        $parameters = $this->rsaParameters();
        $parameters->setPublicKey('not a public key');

        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($parameters);

        $operations = [
            'encrypt' => fn () => $rsa->encrypt('data'),
            'publicDecrypt' => fn () => $rsa->publicDecrypt(base64_encode('data')),
        ];

        foreach ($operations as $operation) {
            try {
                $operation();
                $this->fail('InvalidKeyException was not thrown');
            } catch (InvalidKeyException $e) {
                $this->assertSame('The key cannot be parsed', $e->getMessage());
            }
        }
    }

    /** @test */
    public function privateKeyOperationsThrowWhenThePrivateKeyCannotBeRead(): void
    {
        $unusable = ['not a key' => 'not a key', 'a public key' => $this->rsaParameters()->getPublicKey()];

        foreach ($unusable as $label => $pem) {
            $rsa = new RSACryptoServiceProvider();
            $rsa->setParameters($this->parametersWithPrivateKey($pem));

            $operations = [
                'sign' => fn () => $rsa->sign('data', $this->passphrase, $this->salt),
                'privateEncrypt' => fn () => $rsa->privateEncrypt('data', $this->passphrase, $this->salt),
                'decrypt' => fn () => $rsa->decrypt(base64_encode('data'), $this->passphrase, $this->salt),
            ];

            foreach ($operations as $name => $operation) {
                try {
                    $operation();
                    $this->fail("$name did not throw for $label");
                } catch (InvalidKeyException $e) {
                    $this->assertSame('The key cannot be parsed', $e->getMessage());
                }
            }
        }
    }

    private function parametersWithPrivateKey(string $pem): RSAParameters
    {
        $aes = new AESCryptoServiceProvider();
        $aes->generateIV();
        $aes->setKey((new CryptoKey())->getCryptographicKey($this->passphrase, $this->salt));

        $parameters = new RSAParameters();
        $parameters->setPrivateKey($aes->encrypt($pem));

        return $parameters;
    }

    private function rsaParameters(): RSAParameters
    {
        $parameters = new RSAParameters();
        $parameters->generateKeys(
            passphrase: $this->passphrase,
            configArgs: ['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048],
            salt: $this->salt
        );

        return $parameters;
    }

    /** @test */
    public function canSealData()
    {
        $plainText = "This is going";
        $parameters = new RSAParameters();
        $parameters->generateKeys(passphrase: $this->passphrase, salt: $this->salt, configArgs: [
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'private_key_bits' => 2048
        ]);

        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($parameters);

        $aes = new AESCryptoServiceProvider();

        $sealed = $aes->seal($plainText, $parameters, humanReadableData: true);
        $opened = $aes->open($sealed[1], $sealed[0], $parameters, $this->passphrase, $this->salt);

        $this->assertEquals($plainText, $opened);
    }
}
