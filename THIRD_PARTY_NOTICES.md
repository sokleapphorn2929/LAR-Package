# Third-party notices

This package depends on these Composer packages (installed by Composer, not vendored here):

- `laravel/fortify` — MIT
- `laravel/passkeys` — MIT
- `laravel/framework` — MIT
- `pragmarx/google2fa` — MIT
- `bacon/bacon-qr-code` — MIT
- `web-auth/webauthn-lib` and its dependencies — MIT (via `laravel/passkeys`)

## Bundled browser code

Served from `resources/assets/vendor/` (so host projects do not need an npm build):

### @laravel/passkeys 0.4.2

- Source: https://github.com/laravel/passkeys
- License: MIT
- Files: `dist/index.js` and the implementation chunk, renamed `passkeys.js`.
- Changes: the chunk filename in `index.js` was rewritten to `./passkeys.js`; the bare import specifier `@simplewebauthn/browser` in the implementation was rewritten to `../simplewebauthn/index.js` so the module graph is served locally. No program logic was changed.

### @simplewebauthn/browser 13.0.0

- Source: https://github.com/MasterKale/SimpleWebAuthn
- License: MIT
- Files: the package's `esm/` directory copied verbatim, so `@laravel/passkeys`'s WebAuthn ceremony calls resolve locally.

License texts are kept beside the bundled files (`resources/assets/vendor/laravel-passkeys/LICENSE.txt`, `resources/assets/vendor/simplewebauthn/LICENSE.txt`).
