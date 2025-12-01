# FreshRSS Constitution

## Core Principles

### I. Extension-First Architecture
**All customizations and new features MUST be implemented as extensions rather than modifying core code.**

Extensions provide:
- Modularity without core code changes
- No fork required for customization
- Independent distribution and versioning
- User-scoped or system-wide deployment
- 30+ hook points for deep integration

**Rationale:** FreshRSS's extension system is the project's architectural foundation. It enables customization without technical debt, maintains upgrade paths, and fosters a plugin ecosystem. Core modifications create maintenance burdens and prevent clean upgrades.

**Enforcement:**
- New features must begin as extensions in `extensions/xExtension-Name/`
- Core modifications require documented justification and maintainer approval
- All PRs adding functionality must evaluate extension-first approach

### II. MVC Separation (Minz Framework)
**Strict adherence to Model-View-Controller architecture with clear separation of concerns.**

- **Models** (`app/Models/`): Business objects and data structures (Entry, Feed, Category, Tag)
- **DAOs** (Data Access Objects): Database abstraction layer supporting PostgreSQL, SQLite, MariaDB, MySQL
- **Controllers** (`app/Controllers/`): Request routing and orchestration (`?c=controller&a=action`)
- **Views** (`app/views/*.phtml`): Presentation layer with minimal logic, HTML templates with PHP variables

**Rationale:** MVC provides proven separation between data, logic, and presentation. The Minz framework enforces this pattern, enabling multiple database backends, consistent routing, and maintainable templates.

**Enforcement:**
- Database queries belong in DAOs, never in controllers or views
- Business logic in models and controllers, not in views
- Views receive prepared data via `$this->view->property`
- Factory pattern for DAO instantiation: `FreshRSS_Factory::createFeedDao()`

### III. Hook-Driven Extensibility
**Extensions integrate through declarative hooks, not by monkey-patching or overriding core classes.**

30+ hook points including:
- **Entry manipulation:** `EntryBeforeDisplay`, `EntryBeforeInsert`, `EntryBeforeAdd`
- **Feed operations:** `FeedBeforeActualize`, `CheckUrlBeforeAdd`
- **UI customization:** `MenuAdminEntry`, `MenuConfigurationEntry`, `NavReadingModes`
- **System events:** `FreshrssInit`, `PostUpdate`, `ApiMisc`

**Rationale:** Hooks provide stable extension points that survive core updates. They enable surgical modifications without fragile inheritance chains or method overwrites.

**Enforcement:**
- Extensions register hooks via `$this->registerHook(Minz_HookType::*, callable, priority)`
- Hook callbacks receive typed parameters and must return expected types
- Hooks execute in priority order (lower numbers first, default: 0)
- Return `null` from hooks to remove entries/abort operations

### IV. Type Safety and Static Analysis
**Strict typing, comprehensive PHPStan analysis at level 10, and consistent coding standards.**

Static analysis configuration:
- PHPStan level 10 (maximum strictness)
- PHP 8.1+ with `declare(strict_types=1)` in all files
- `#[\Override]` attributes for inheritance clarity
- PSR-12 coding standards with FreshRSS-specific exceptions

**Rationale:** Type safety prevents runtime errors, enables IDE support, and makes refactoring safe. PHPStan level 10 catches subtle bugs that tests might miss.

**Enforcement:**
- All `.php` files start with `declare(strict_types=1)`
- Type hints required for all parameters, return values, and properties
- PHPStan analysis passes without errors (see `phpstan.dist.neon`)
- PHPCS validation passes (see `phpcs.xml`)
- GitHub Actions runs automated checks on all PRs

### V. Security-First Development
**Multi-user architecture with authentication, authorization, CSRF protection, and input sanitization.**

Security requirements:
- **Authentication:** Multiple methods (web form, HTTP auth, OpenID Connect)
- **CSRF tokens:** Required for all state-changing forms (`FreshRSS_Auth::csrfToken()`)
- **XSS prevention:** `htmlspecialchars()` with appropriate flags (`ENT_COMPAT`, `ENT_NOQUOTES`)
- **SQL injection prevention:** Parameterized queries via DAO abstraction
- **Path traversal:** Validate file paths, never expose `data/` directory to web

**Rationale:** FreshRSS handles personal data (RSS feeds, reading history) for multiple users. Security failures expose sensitive information and enable account takeover.

**Enforcement:**
- All forms include `<input type="hidden" name="_csrf" value="<?= FreshRSS_Auth::csrfToken() ?>" />`
- Output escaping required: `htmlspecialchars($var, ENT_COMPAT, 'UTF-8')` for attributes
- Only `p/` directory exposed to web (public web root)
- `data/` directory contains user data, configs, logs (never public)
- Content Security Policy configurable per-extension via `$csp_policies` property

### VI. Multi-Database Abstraction
**Database-agnostic code through DAO pattern supporting PostgreSQL 10+, SQLite, MariaDB 10.6+, MySQL 8.0+.**

DAO hierarchy:
- Base: `FreshRSS_FeedDAO` (generic SQL)
- PostgreSQL: `FreshRSS_FeedDAOPGSQL` (PostgreSQL-specific)
- SQLite: `FreshRSS_FeedDAOSQLite` (SQLite-specific)
- Factory: `FreshRSS_Factory::createFeedDao()` (auto-detects type)

**Rationale:** Users deploy on diverse platforms. Supporting multiple databases expands deployment options without fragmenting the codebase.

**Enforcement:**
- All database access through DAOs, no direct SQL in controllers/views
- Use factory pattern: `FreshRSS_Factory::createEntryDao()`, `::createFeedDao()`, etc.
- Test on multiple databases (PostgreSQL, SQLite, MariaDB/MySQL)
- Database-specific SQL only in specialized DAO subclasses

### VII. Internationalization (i18n)
**Full internationalization support with 20+ languages, translation validation, and contribution process.**

i18n architecture:
- Translation files: `app/i18n/{locale}/` (PHP arrays)
- Extension translations: `extensions/xExtension-Name/i18n/{locale}/ext.php`
- Translation function: `_t('key.path')` or `_t('ext.extension_name.key')`
- Validation: `cli/check.translation.php` tracks completion percentage

**Rationale:** FreshRSS serves a global audience. Hardcoded strings limit adoption, while proper i18n enables community-driven translation.

**Enforcement:**
- No hardcoded UI strings; use translation keys
- Extensions register translations: `$this->registerTranslates()`
- Keys follow convention: `_t('ext.extension_name.section.key')`
- Missing translations tracked via `TODO` markers in language files

### VIII. Minimalist Core, Powerful Extensions
**Core provides RSS aggregation fundamentals; extensions add features without bloating defaults.**

Core responsibilities:
- RSS/Atom/JSON feed parsing (SimplePie)
- Multi-user management and authentication
- Entry storage and retrieval (PostgreSQL/SQLite/MariaDB/MySQL)
- Web UI and mobile API (Google Reader API, Fever API)
- WebSub (PubSubHubbub) for real-time updates
- Web scraping (XPath) for non-feed sites

Extensions handle:
- User-specific customizations (CSS, JavaScript)
- Third-party integrations
- Advanced filtering and automation
- Custom views and controllers

**Rationale:** A lean core reduces maintenance burden and avoids feature bloat. Extensions enable innovation without core changes, letting users choose only features they need.

**Enforcement:**
- New features evaluated: "Can this be an extension?"
- Core features require broad applicability (>50% of users)
- Extensions documented in `lib/core-extensions/` (examples)
- Extension repository: https://github.com/FreshRSS/Extensions

### IX. Observability and Debugging
**Structured logging, error tracking, and developer tools for troubleshooting.**

Logging system:
- System logs: `data/users/_/log.txt` (shared)
- User logs: `data/users/{username}/log*.txt` (per-user)
- API logs: `data/users/_/log_api.txt`
- WebSub logs: `data/users/_/log_pshb.txt`
- Functions: `Minz_Log::debug()`, `::warning()`, `::error()`
- Optional syslog integration: `COPY_LOG_TO_SYSLOG=true`

Development mode:
- Set `environment => 'development'` in `data/config.php`
- Enables detailed error reporting
- PHPStan and PHPCS for static analysis

**Rationale:** Bugs are inevitable. Comprehensive logging and debugging tools reduce time-to-resolution and enable community support.

**Enforcement:**
- Log diagnostic information: `Minz_Log::debug('Context', ADMIN_LOG)`
- Never expose sensitive data in logs (passwords, tokens)
- Development mode for local debugging only (never production)
- Log rotation: files divided at 1MB (`MAX_LOG_SIZE`)

### X. Test-Driven Quality
**Comprehensive testing with unit tests, integration tests, and GitHub Actions CI.**

Testing infrastructure:
- PHPUnit test suite: `tests/`
- GitHub Actions: `.github/workflows/tests.yml`
- Tests run on PHP 8.1-8.5, multiple databases
- Extension testing: Docker compose with mounted extensions

**Rationale:** Automated testing catches regressions before they reach users. CI ensures code quality across PHP versions and database backends.

**Enforcement:**
- All bug fixes include regression tests
- New features include unit/integration tests
- GitHub Actions must pass before merge
- Extension developers test in Docker: `make start extensions="$(pwd)/extensions/xExtension-Name"`

## Extension Development Requirements

### Extension Structure (Mandatory)
```
extensions/xExtension-MyName/         # Prefix with 'x', use PascalCase
├── metadata.json                     # Name, entrypoint, author, version, type
├── extension.php                     # MyNameExtension class extends Minz_Extension
├── configure.phtml                   # Optional configuration UI
├── static/                           # CSS/JS files (optional)
├── Controllers/                      # Custom controllers (optional)
├── i18n/{locale}/ext.php            # Translations (optional)
└── views/                            # Custom views (optional)
```

**Requirements:**
- Directory name: `xExtension-{EntrypointName}`
- Class name: `{EntrypointName}Extension extends Minz_Extension`
- `metadata.json`: `{"name": "...", "entrypoint": "...", "type": "user"|"system"}`
- `extension.php`: `init()` registers hooks, translations, controllers
- `install()` and `uninstall()` handle setup/teardown

### Extension Lifecycle
1. **Installation:** `install()` creates DB tables, sets defaults (return `true` or error message)
2. **Initialization:** `init()` registers hooks, translations, views, controllers
3. **Configuration:** `handleConfigureAction()` processes form submissions
4. **Runtime:** Hook callbacks execute in priority order
5. **Uninstallation:** `uninstall()` cleans up DB tables, files

### Hook Best Practices
- Register in `init()`: `$this->registerHook(Minz_HookType::*, [$this, 'method'], priority)`
- Use correct signatures (see `.github/copilot-instructions.md`)
- Return expected types: `FreshRSS_Entry|null`, `string`, `array|null`
- Lower priority numbers execute first (default: 0)
- Use `EntryBeforeInsert` for import-time processing (efficient)
- Use `EntryBeforeDisplay` for display-time modifications (per-request)

### Configuration Storage
- User-scoped: `$this->getUserConfigurationValue('key', default)`
- System-scoped: `$this->getSystemConfigurationValue('key', default)`
- Set values: `$this->setUserConfigurationValue('key', $value)`
- Remove values: `$this->removeUserConfigurationValue('key')`
- File storage: `$this->saveFile('filename', $content)` (user-specific)

## Governance

### Amendment Process
This constitution is a living document. Amendments require:
1. **Documented rationale:** Why does the principle need updating?
2. **Impact assessment:** What existing code/extensions break?
3. **Migration path:** How do we transition?
4. **Maintainer approval:** Core team consensus required

### Compliance Verification
All contributions must align with constitutional principles:
- **Code reviews:** Maintainers verify architectural compliance
- **CI checks:** GitHub Actions enforces type safety and coding standards
- **Extension reviews:** Evaluate hook usage, security, and core modifications
- **Documentation:** `.github/copilot-instructions.md` reflects current principles

### Complexity Budget
Exceptions to these principles require explicit justification:
- **Core modifications:** Document why extension approach fails
- **Performance trade-offs:** Benchmark data supporting optimization
- **Breaking changes:** Migration guide for affected users/extensions

### Guidance for Development
This constitution defines **what** FreshRSS is. For **how** to implement features:
- Extension guide: `.github/copilot-instructions.md`
- Developer docs: `docs/en/developers/`
- Minz framework: `docs/en/developers/Minz/`
- Coding standards: `docs/en/developers/02_First_steps.html`

**Version:** 1.0.0 | **Ratified:** 2025-12-01 | **Last Amended:** 2025-12-01
