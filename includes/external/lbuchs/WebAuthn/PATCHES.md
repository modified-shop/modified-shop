# lbuchs/WebAuthn 2.2.0 - Patches of the customers_auth module

- Source: https://codeload.github.com/lbuchs/WebAuthn/tar.gz/refs/tags/v2.2.0 (release of 2024-07-04, MIT, see `LICENSE`)
- Archive SHA-256: `33eb82b72a1c22034a8e7bf0faf0b7c30eb125705e2ce1095121b0440329d38a`
- Copied: `src/` (as this folder) and `LICENSE`. Added: this file.
- Place: `includes/external/lbuchs/WebAuthn/`, the namespace `lbuchs\WebAuthn` is the path below `includes/external/`, like for `Psr`, `GuzzleHttp` and `Phpfastcache`. `includes/external/customers_auth/autoload.php` loads it.
- PHP: 8.0 or newer (upstream `composer.json`), needs openssl. sodium only for EdDSA.
- Every patch is marked with `PATCH <n> (customers_auth)` in the code. After an update of the library, search for the marker and apply the patches again.

The upstream issues are still open for version 2.2.0. There are four patches.

Not patched: `_readCredentialPublicKeyRS256()` in `Attestation/AuthenticatorData.php` accepts only an RSA modulus of exactly 256 bytes. Passkeys with RSA keys of 3072 or 4096 bits fail at the registration. The module accepts 2048-bit RSA keys only, in line with the library.

## 1. Exact origin

- File: `WebAuthn.php`
- New property `$_allowedOrigins`, new method `setAllowedOrigins(array $origins)`, changed start of `_checkOrigin()`.
- Reason: `_checkOrigin()` compares only the end of the host with a regex (`/<rpId>$/i`), without a domain boundary. The host `evil-shop.example` passes for the rpId `shop.example`. Scheme and port are not compared.
- Effect: If the list is set, the origin of the client data must be equal to one entry (strict string comparison). Other values, including `android:apk-key-hash:...`, fail. Without the list, the code behaves as upstream. The module always sets the list.
- Upstream: lbuchs/WebAuthn #122, #123

## 2. crossOrigin

- File: `WebAuthn.php`, in `processCreate()` and `processGet()`, directly after the origin check.
- Reason: The library ignores `clientDataJSON.crossOrigin`. A ceremony in a cross-origin iframe would pass.
- Effect: If the member `crossOrigin` exists, it must be `false`. `true`, `null` and every other value throw a `WebAuthnException` (`INVALID_ORIGIN`).
- Upstream: lbuchs/WebAuthn #124, #125

## 3. Backup flags

- File: `Attestation/AuthenticatorData.php`, in the constructor after reading the flags.
- Reason: The flag BS (backup state, bit 4) is only allowed together with BE (backup eligible, bit 3). The library accepts the invalid combination.
- Effect: BS without BE throws a `WebAuthnException` (`INVALID_DATA`). It applies to registration and to every assertion, because both parse the authenticator data with this class.
- Upstream: lbuchs/WebAuthn #126 to #131

## 4. Attestation `none`

- File: `Attestation/Format/None.php`, in the constructor.
- Reason: For the format `none`, `attStmt` must be an empty map. The library ignores its content.
- Effect: A missing, non-array or non-empty `attStmt` throws a `WebAuthnException` (`INVALID_DATA`).
- Limit: The CBOR decoder returns maps and arrays both as PHP arrays. An empty CBOR array therefore passes like an empty map. The format `none` carries no statement, so nothing is checked with it.
- Upstream: lbuchs/WebAuthn #126 to #131
