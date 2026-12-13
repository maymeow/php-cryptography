<?php

namespace MayMeow\Cryptography\Tests;

use MayMeow\Cryptography\RSACryptoServiceProvider;
use MayMeow\Cryptography\RSAParameters;
use PHPUnit\Framework\TestCase;

class RSACryptoServiceProviderTest extends TestCase
{
    /** @test */
    public function canEncryptAndDecryptText()
    {
        $plainText = "This is going to be encrypted!";
        $parameters = new RSAParameters();
        $parameters->generateKeys("passphrase");

        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($parameters);
        $encryptedTest = $rsa->encrypt($plainText);

        $this->assertEquals($plainText, $rsa->decrypt($encryptedTest));
    }

    /** @test */
    public function verifyAcceptsOnlyValidSignatureWithEcPublicKey(): void
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $parameters = new RSAParameters();
        $parameters->setPublicKey(openssl_pkey_get_details($key)['key']);
        $rsa = new RSACryptoServiceProvider();
        $rsa->setParameters($parameters);

        openssl_sign('signed data', $signature, $key, OPENSSL_ALGO_SHA512);

        $this->assertTrue($rsa->verify('signed data', base64_encode($signature)));
        $this->assertFalse($rsa->verify('signed data', ''));
        $this->assertFalse($rsa->verify('signed data', base64_encode('garbage')));
    }
}
