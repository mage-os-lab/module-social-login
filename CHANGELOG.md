# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.4.5] - 2026-12-22
### Changed
- CI: bump `shivammathur/setup-php` from 2.40.0 to 2.41.0 (same update Dependabot was
  proposing in PR #12, applied directly since the workflow had since been rewritten).

## [0.4.4] - 2026-12-22
### Fixed
- **`integration_test` CI job failed**: the reusable `check-extension` workflow runs it by
  default for every extension, but this module has no `Test/Integration` suite, so PHPUnit
  found an empty test directory and exited with an error. Added `.github/check-extension.json`
  disabling that job, the same way other Mage-OS extensions opt out of jobs with nothing to
  run.

## [0.4.3] - 2026-12-22
### Fixed
- **`#[DataProvider]` attribute silently ignored under PHPUnit 9.6**: PHPUnit 9.6 (bundled by
  Magento Open Source 2.4.7-p10/2.4.8-p5/2.4.9) does not read the PHPUnit 10+/11+
  `#[DataProvider(...)]` attribute on its own; without the matching legacy `@dataProvider`
  PHPDoc tag, the provider method is never called and the test runs with zero arguments,
  failing with `ArgumentCountError`. Added the `@dataProvider` tag alongside the attribute in
  `InstagramTest::testFetchProfileAcceptsBothTokenFormats` and
  `ReturnUrlValidatorTest::testRejectedUrls`, the project's only two uses of the attribute.
- **`composer-audit` CI job couldn't resolve any `magento/*` package**: `magento/framework`
  and the `magento/module-*` packages this module requires are not published on Packagist;
  `composer.json` now also declares the Mage-OS Composer mirror
  (`https://mirror.mage-os.org/`) as a repository, as every other Mage-OS extension does.
- **`coding-standard` CI job failed on pre-existing style warnings**: the new
  `check-extension` reusable workflow fails the build on any PHPCS warning, unlike the
  project's previous bespoke job, which only reported them. Added a `.phpcs.xml.dist` that
  keeps warnings non-blocking and excludes the one rule that conflicts with this project's
  policy of not writing a comment unless the code alone would not explain why
  (`Magento2.Annotation.MethodAnnotationStructure.NoCommentBlock`, "comment block is
  missing" on every undocumented method/constructor).
- Moved the `ProviderWithIconStub` test-only interface (introduced in 0.4.2) into its own
  file, `Test/Unit/Fake/ProviderWithIconStubInterface.php`, named with the `Interface` suffix:
  PHPCS's `Magento2` standard requires both ("each interface must be in a file by itself").

## [0.4.2] - 2026-12-22
### Fixed
- **Test suite portable to PHPUnit 9.6**: the CI ecosystem matrix (Magento Open Source
  2.4.7-p10, which bundles PHPUnit 9.6) failed because the unit tests used
  `createMockForIntersectionOfInterfaces()` and the `#[AllowMockObjectsWithoutExpectations]`
  attribute, both PHPUnit 10+/11+ only. Replaced the intersection mock with a local interface
  (`ProviderWithIconStub`) and removed the attribute (its absence only adds informational
  PHPUnit notices under newer PHPUnit, it does not fail the build). Tests are unchanged
  otherwise.

### CI
- `check-extension.yaml` now reuses `graycoreio/github-actions-magento2`'s own
  `check-extension` workflow (v9.5.0, pinned by commit) instead of a bespoke job, and
  computes the matrix with `project: ecosystem`, so CI also covers Magento Open Source
  (not just Mage-OS). Added a `composer-audit` job and a Dependabot config (composer,
  github-actions).

## [0.4.1] - 2026-12-04
### Compatibility
- **Mage-OS 4.0.0**: verified compatible, no code changes required. `composer require` via
  path-repository, `setup:di:compile`, `setup:upgrade` (idempotent) and
  `setup:static-content:deploy` all run clean; unit tests pass (117/117) on PHP 8.5.6.

## [0.4.0] - 2026-11-11
### Added
- **Hyvä support**: on Hyvä themes the login and registration pages render the buttons with a
  Tailwind template (`hyva/buttons.phtml`, selected through the `hyva_customer_account_login` and
  `hyva_customer_account_create` layout handles). It uses only the standard Hyvä button classes
  (`btn btn-secondary`) and core utilities, so no Tailwind configuration is needed in the theme;
  the `mageos-social-login*` classes are available for theme styling. Before, the buttons were
  unstyled on Hyvä because the Luma LESS is not loaded there. Luma is unchanged.

### Changed
- **BREAKING: `digitalway` renamed to `mageos`** (#7). Composer package `mage-os-lab/module-social-login`
  (with `replace` of `digitalway/module-social-login`), module `MageOS_SocialLogin`, namespace
  `MageOS\SocialLogin`, config section `mageos_sociallogin`, table `mageos_social_identity`, layout
  block, observer and ACL ids. The licence and author attribution are unchanged.
- Upgrade: a data patch copies the saved configuration (`digitalway_sociallogin/*`, secrets included)
  and the linked identities to the new names; the old table is left in place and can be dropped
  once verified. After upgrading, replace `Digitalway_SocialLogin` with `MageOS_SocialLogin` in
  `app/etc/config.php` (run `bin/magento module:enable MageOS_SocialLogin`, then `setup:upgrade`).
- Modules implementing `ProviderInterface` / `ProviderIconInterface` must switch to the
  `MageOS\SocialLogin\Api` namespace.

## [0.3.0] - 2026-10-14
### Added
- **Custom button icons**: providers can ship their own icon by implementing the optional
  `Digitalway\SocialLogin\Api\ProviderIconInterface`, and any icon (bundled providers included)
  can be replaced without code through the `icons` argument of
  `Digitalway\SocialLogin\Model\ButtonsProvider` in `di.xml`. Values are view asset IDs or absolute
  URLs. Previously a provider added by another module could not have an icon.
- **Documentation** in `docs/`: configuration (paths and `bin/magento config:set` examples), how it
  works (flow, linking rules, identity table, security), adding a custom provider (complete GitLab
  example) and troubleshooting.
- A `context7.json` lets Context7 index the README and the documentation, with usage rules for the
  module.

## [0.2.2] - 2026-10-14
### Changed
- **Bounded Magento dependency ranges**: the six `magento/*` requirements now use caret constraints
  (e.g. `^103.0.4` instead of `>=103.0.4`), so a future incompatible major cannot satisfy them.
  Minimum versions are unchanged (Fixes #5, thanks to @szpGiuseppe in #6).
- **No embedded version in `composer.json`**: the package version now comes from the Git tags only.
- **CI**: the workflow now targets the current Mage-OS versions (graycore actions v8.11.0). The coding
  standard check runs with the Magento2 standard installed outside the module: errors fail the build,
  warnings are reported. The integration test job was removed until the module has an integration suite.

## [0.2.1] - 2026-10-08
### Fixed
- **Checkout popup referer padding**: accepted Magento's tilde (`~`) base64 padding in the referer allowlist so checkout destination is preserved after social sign-in (Fixes #1).
- **Welcome email password setup link**: generated password reset token (`rp_token`) prior to sending the new account welcome email, preventing expired link errors when customers set their initial password (Fixes #2).
- **Multi-website account sharing scope**: aligned identity lookups and uniqueness with Magento's account sharing configuration (`customer/account_share/scope`), allowing globally shared customers to sign in seamlessly across websites (Fixes #3).
- **Concurrent OAuth flows in the same session**: stored a bounded map of independent OAuth states in session (`MAX_STATES = 10`, 30-minute TTL) so starting a flow in a second tab does not overwrite or invalidate concurrent flows (Fixes #4).

## [0.2.0] - 2026-10-08
### Changed
- The admin configuration moved from Stores → Configuration → Digitalway → Social Login to
  **Stores → Configuration → Customers → Social Login**. The configuration paths are unchanged,
  so saved settings are kept.
- Coding standards compliance: removed `final` keywords from models and test classes to comply with `Magento2.Classes.FinalImplementation`.

### Added
- Added `Magento_Backend` and `Magento_Config` to `<sequence>` in `etc/module.xml`.
- Security policy (`SECURITY.md`) and GitHub issue templates.
- GitHub Actions workflow (graycore `check-extension`): coding standard, `setup:di:compile` and
  unit tests against the supported Mage-OS versions.

## [0.1.0] - 2026-09-29
First public release.

### Added
- **Sign-in and registration with Google, Facebook, LinkedIn and Instagram** via OAuth2, with no
  external Composer dependencies. LinkedIn uses OpenID Connect; Instagram uses Instagram Login
  (Business/Creator accounts only).
- **Social buttons** on the login page, on the registration page and in the checkout sign-in popup.
- **Admin configuration** in Stores → Configuration → Digitalway → Social Login: global and
  per-provider switches, ID and Secret (stored encrypted), read-only Redirect URI to copy into the
  provider console.
- **Linking profiles to customers** in the `digitalway_social_identity` table (one profile per
  provider per customer, website-scoped):
  - profile already linked: immediate sign-in;
  - email verified by the provider and existing customer: link and sign in;
  - verified email and no customer: account created with a welcome email, then signed in.
- **"Complete sign-in" form** (email, first name, last name) when the provider does not supply a
  verified email. If the email belongs to an existing account there is no automatic linking: the
  social profile is linked only after the password sign-in to that account.
- **Security**: single-use `state` parameter against CSRF, return URL restricted to the store
  domain, session regenerated on sign-in, no codes, tokens or secrets in the logs.
- Translations: English, Italian, German, French, Spanish, Dutch, Brazilian Portuguese,
  Simplified Chinese.
- Provider-return simulator (`/sociallogin/dev/simulate`), active in developer mode only (404
  otherwise), to try the flows without real OAuth apps.
- Unit tests in `Test/Unit/`.

### Compatibility
- Magento 2.4.6+ / Mage-OS 3.x, PHP 8.1 – 8.5; tested on Mage-OS 3.5.0 with PHP 8.5.
