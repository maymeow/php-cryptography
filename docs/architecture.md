# Architecture

| Part | Contents | May depend on |
|---|---|---|
| `src/` | AES, RSA and EC providers, key parameters, key derivation | `src/Exceptions/`, ext-openssl |
| `src/Tools/` | readers, writers and locator interface for key parameters | core, `src/Exceptions/` |
| `src/Exceptions/` | exception types | nothing in the library |

The repository policy test enforces these directions.

Key decisions:

- New key pairs are EC (prime256v1) unless an RSA configuration is passed.
- Private keys are kept encrypted with AES under a PBKDF2 derived key.
- Storage is left to the application: a locator says where each part lives.
