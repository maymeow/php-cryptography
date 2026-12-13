# Changelog

All notable user-facing changes to maymeow/cryptography are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the
project uses [Semantic Versioning](https://semver.org/).

Development progress is tracked in [docs/CHANGELOG.txt](docs/CHANGELOG.txt).

## [Unreleased]

### Security

- With EC keys (the default), `verify()` in `ECCryptoServiceProvider` and `RSACryptoServiceProvider` accepted any malformed signature, including an empty one, as valid. Upgrade as soon as possible.

### Added

- `ECParameters` and `ECCryptoServiceProvider`.
- `AESCryptoServiceProvider::seal()` and `open()`.
- `legacy` option of `encrypt()` and `decrypt()` for the IV, tag, ciphertext layout.

### Changed

- **Breaking:** `RSAParameters` generates EC keys by default; pass an RSA configuration to encrypt.
- **Breaking:** the AES output layout is IV, ciphertext, tag, and no additional authenticated data is used. Data encrypted with 1.0.0 cannot be decrypted.

### Fixed

- `RSACryptoServiceProvider` takes the key type from the key itself instead of the `RSAParameters` configuration, so loaded RSA keys are no longer treated as EC keys; **breaking:** signatures made with a loaded RSA key by 1.0.1 (SHA-256) no longer verify.
- `RSACryptoServiceProvider` operations throw the new `Exceptions\InvalidKeyException` for a key that cannot be parsed instead of returning an empty result.

## [1.0.0] - 2021-10-31

### Added

- PHP 8 support ([#8](https://github.com/MayMeow/php-cryptography/issues/8)).
- Export and import of RSA parameters ([#10](https://github.com/MayMeow/php-cryptography/pull/10)).

### Fixed

- RSA parameter keys can be strings ([#2](https://github.com/MayMeow/php-cryptography/issues/2)).

[Unreleased]: https://github.com/maymeow/php-cryptography/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/maymeow/php-cryptography/releases/tag/v1.0.0
