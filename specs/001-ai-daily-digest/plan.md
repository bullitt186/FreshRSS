# Implementation Plan: AI-Powered Daily News Digest

**Branch**: `001-ai-daily-digest` | **Date**: 2025-12-01 | **Spec**: [spec.md](./spec.md)
**Input**: Feature specification from `/specs/001-ai-daily-digest/spec.md`

**Note**: This plan implements an AI-powered daily digest as a FreshRSS extension, following the Extension-First Architecture principle from the FreshRSS Constitution.

## Summary

The AI Daily Digest extension generates personalized daily summaries of RSS feed articles using pluggable AI providers (OpenAI, Anthropic, Gemini, Ollama). Articles are clustered by topic using hybrid duplicate detection (TF-IDF + embeddings), then summarized into 5-minute digestible newsletters. Digests are delivered via RSS feed, HTML email, and JSON API. The system includes cost controls, privacy settings, and explicit user preferences for personalization.

**Primary Technical Approach**:
- FreshRSS extension architecture (hook-driven, no core modifications)
- Background job processing via actualize_script integration
- Multi-database DAO pattern for digest storage (PostgreSQL/SQLite/MariaDB/MySQL)
- PHP 8.1+ with strict typing and PHPStan level 10
- Pluggable AI provider abstraction for vendor flexibility
- Hybrid duplicate detection (keyword matching + selective embeddings)

## Technical Context

**Language/Version**: PHP 8.1+ (FreshRSS requirement)
**Primary Dependencies**:
- FreshRSS core (Minz framework, SimplePie, PHPMailer)
- AI Provider SDKs: OpenAI PHP client, Anthropic SDK, Google Gemini client
- Ollama HTTP client for local AI models
- NlpTools or php-ml for TF-IDF keyword similarity (or custom implementation)
- Guzzle HTTP client for API requests

**Storage**: Multi-database support via FreshRSS DAO pattern
- PostgreSQL 10+ (primary target)
- SQLite 3 (development/single-user)
- MariaDB 10.6+ / MySQL 8.0+ (alternative)
- Extension-specific tables with foreign keys to FreshRSS core tables

**Testing**: PHPUnit 9+ for unit/integration tests
- Contract tests for AI provider interface
- Integration tests for digest generation pipeline
- Database migration tests across all supported databases
- Mock AI providers for cost-free testing

**Target Platform**: Linux server (Apache/nginx + PHP-FPM)
**Project Type**: FreshRSS extension (single project following extension pattern)
**Multi-User Support**: Ensured via per-user DAOs (username column in all digest entities) and FreshRSS authentication isolation

**Performance Goals**:
- Digest generation: <3 minutes for 500 articles
- API response time: <200ms for getLatest endpoint
- Background job execution: Non-blocking to main FreshRSS process
- Token consumption: <100k tokens/day for typical user (50-100 articles)

**Constraints**:
- Cost limit: Default €1/day AI API spending (configurable)
- Token limit: 4000 tokens max per article (configurable)
- Memory: Digest generation must fit within typical PHP memory_limit (256MB)
- No core FreshRSS modifications (extension hooks only)
- Must support FreshRSS multi-user architecture with per-user isolation

**Scale/Scope**:
- Target: 100+ users per FreshRSS instance
- Article volume: 50-500 articles/day per user
- Digest retention: 90 days of history
- AI providers: 4 initially (OpenAI, Anthropic, Gemini, Ollama)
- Extension codebase: Estimated 5000-8000 lines of PHP

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

### Extension-First Architecture ✓
**Gate**: Feature must be implemented as extension, not core modification.
**Status**: PASS - Implemented as `xExtension-AIDigest` with no core code changes.

### MVC Separation ✓
**Gate**: Models/Controllers/Views must be separated. No business logic in templates.
**Status**: PASS (design phase)
- Models: `Digest`, `DigestBlock`, `DigestArticle`, `DigestProfile`, `UserPreference`, `CostTracker`
- Controllers: `DigestController` (generation, retrieval), `ConfigController` (settings)
- DAOs: Database abstraction for all 6 entities with multi-DB variants
- Views: `configure.phtml`, email templates, dashboard widgets
- Services: Business logic isolated in `DigestGenerator`, `DuplicateDetector`, `CostTracker`

### Hook-Driven Integration ✓
**Gate**: Integration via FreshRSS hooks, not direct core calls.
**Status**: PASS (design phase) - Required hooks identified:
- `FreshrssUserMaintenance`: Trigger digest generation during actualize_script
- `MenuConfigurationEntry`: Add "AI Digest" to configuration menu
- `ApiMisc`: Expose `/api/misc.php/AIDigest` endpoints
- `JsVars`: Inject dashboard data into JavaScript context

### Type Safety ✓
**Gate**: `declare(strict_types=1)` in all PHP files, PHPStan level 10 compliant.
**Status**: PASS (design phase) - All files will use strict typing:
- Type hints for all parameters and return types
- No mixed types or dynamic property access
- Interface contracts for AI providers (`AIProviderInterface`)
- DAO interfaces for database abstraction

### Security-First Design ✓
**Gate**: Input validation, CSRF protection, permission checks, no secrets in logs.
**Status**: PASS (design phase)
- CSRF tokens in all forms (configuration, manual generation)
- API key validation and sanitization before storage
- Cost limits prevent runaway AI API spending (€1/day default)
- User isolation: Digests only accessible to owner user
- Token limits prevent excessive processing (4000 tokens/article)
- No API keys logged (masked in Minz_Log calls)
- XSS prevention: `htmlspecialchars()` on all user-provided content

### Multi-Database Support ✓
**Gate**: DAO pattern for all database operations, support PostgreSQL/SQLite/MariaDB/MySQL.
**Status**: PASS (design phase)
- Base DAOs: `DigestDAO`, `DigestBlockDAO`, `DigestArticleDAO`, `DigestProfileDAO`, `UserPreferenceDAO`, `CostTrackerDAO`
- Database-specific variants: `*DAOPGSql`, `*DAOSQLite` where needed
- SQL schema files for all 4 databases in `app/SQL/`
- Migration scripts tested against all database types

### Internationalization (i18n) ✓
**Gate**: All user-facing strings via `_t()` translation function.
**Status**: PASS (design phase)
- Translation keys: `ext.ai_digest.*`
- Initial languages: English (en), French (fr)
- Files: `i18n/en/ext.php`, `i18n/fr/ext.php`
- Translatable: UI labels, error messages, email templates, digest content labels

### Minimalist Core ✓
**Gate**: No bloat, justify every dependency, no unnecessary abstraction.
**Status**: PASS
- **Necessary dependencies**:
  - AI Provider SDKs (OpenAI, Anthropic, Gemini): Core functionality requirement
  - Guzzle HTTP: Standard for Ollama API calls, already used in FreshRSS
  - TF-IDF library (NlpTools or php-ml): Hybrid duplicate detection requirement
- **Avoided bloat**:
  - No ORM (use FreshRSS DAO pattern)
  - No heavy ML frameworks (use lightweight TF-IDF + provider embeddings)
  - No separate job queue system (integrate with actualize_script)
  - No external notification service (use built-in PHPMailer)

### Observability ✓
**Gate**: Use `Minz_Log` for all significant operations.
**Status**: PASS (design phase)
- Digest generation: Log start, article count, clustering results, AI calls, completion time
- AI provider calls: Log provider, model, token count, cost, response time (mask API keys)
- Cost tracking: Log daily spending, warn at 80% threshold
- Errors: Log all exceptions with context (provider failures, DB errors, invalid configs)
- Background jobs: Log execution timing for actualize_script integration

### Test-Driven Development ✓
**Gate**: PHPUnit tests for all logic, contract tests for interfaces, integration tests for critical paths.
**Status**: PASS (design phase)
- **Contract tests**: `AIProviderInterface` conformance for all 4 providers
- **Unit tests**: `DigestGenerator`, `DuplicateDetector`, `CostTracker` logic
- **Integration tests**: Full digest generation pipeline (article → clustering → summarization → storage → delivery)
- **Database tests**: DAO operations across PostgreSQL/SQLite/MariaDB/MySQL
- **Mock providers**: Cost-free testing with mock AI responses

**Pre-Phase 0 Gate Status**: ✓ ALL GATES PASS
**Action**: Proceed to Phase 0 Research

---

### Post-Phase 1 Re-Evaluation

**Re-check Date**: 2025-12-01 (after Phase 1 design)

All constitution gates remain PASS after detailed design:

✓ **Extension-First**: Confirmed - all code in `extensions/xExtension-AIDigest/`, zero core modifications
✓ **MVC Separation**: Confirmed - clear separation maintained in detailed design:
  - Models: 6 entities (Digest, DigestBlock, DigestArticle, DigestProfile, UserPreference, CostTracker)
  - Controllers: 2 controllers (DigestController, ConfigController)
  - DAOs: 6 base DAOs + DB-specific variants
  - Services: 5 services (DigestGenerator, DuplicateDetector, ArticleClusterer, CostTracker, EmailService)
  - Views: 3 templates (configure.phtml, dashboard.phtml, email-template.phtml)

✓ **Hook-Driven**: Confirmed - 4 hooks identified in research:
  - `FreshrssUserMaintenance` (background generation)
  - `MenuConfigurationEntry` (UI integration)
  - `ApiMisc` (API endpoints)
  - `JsVars` (frontend data injection)

✓ **Type Safety**: Confirmed - all contracts use strict typing:
  - `AIProviderInterface` with typed method signatures
  - All DAO methods return typed results
  - PHPStan level 10 compliance in data model

✓ **Security-First**: Confirmed - detailed security measures:
  - API keys encrypted with AES-256-CBC (UserPreference model)
  - CSRF tokens in all forms (configure.phtml)
  - Cost limits enforced before API calls (CostTracker service)
  - Input validation on all user preferences (ranges, enums)
  - SQL injection prevention via parameterized queries (DAO pattern)

✓ **Multi-Database**: Confirmed - complete schema files created:
  - `SQL/install.sql.mysql.php` (MySQL/MariaDB)
  - `SQL/install.sql.pgsql.php` (PostgreSQL)
  - `SQL/install.sql.sqlite.php` (SQLite)
  - DAO variants for DB-specific operations

✓ **Internationalization**: Confirmed - i18n strategy defined:
  - Translation keys: `ext.ai_digest.*`
  - Initial languages: English (en), French (fr)
  - All UI strings via `_t()` function

✓ **Minimalist Core**: Confirmed - dependencies justified in research:
  - Guzzle HTTP (already in FreshRSS, zero bloat)
  - Custom TF-IDF (~100 lines, no ml-php dependency)
  - No official AI SDKs (lightweight HTTP approach)
  - No external job queue (use actualize_script)

✓ **Observability**: Confirmed - logging strategy defined:
  - All AI API calls logged with token counts (masked keys)
  - Digest generation timing tracked
  - Cost spending logged per operation
  - Errors logged with context

✓ **Test-Driven**: Confirmed - test structure defined:
  - Contract tests: `AIProviderInterface` conformance
  - Integration tests: Full digest pipeline
  - Unit tests: Individual services (DuplicateDetector, CostTracker)
  - Database tests: DAO operations across all DBs

**Post-Phase 1 Gate Status**: ✓ ALL GATES STILL PASS
**Complexity Violations**: NONE
**Action**: Proceed to Phase 2 Task Breakdown

## Project Structure

### Documentation (this feature)

```text
specs/001-ai-daily-digest/
├── plan.md              # This file (/speckit.plan command output)
├── spec.md              # Complete feature specification
├── research.md          # Phase 0 output (/speckit.plan command)
├── data-model.md        # Phase 1 output (/speckit.plan command)
├── quickstart.md        # Phase 1 output (/speckit.plan command)
├── contracts/           # Phase 1 output (/speckit.plan command)
│   ├── ai-provider.interface.php
│   ├── openapi-digest-api.yaml
│   └── rss-feed-schema.xml
└── tasks.md             # Phase 2 output (/speckit.tasks command - NOT created by /speckit.plan)
```

### Source Code (FreshRSS Extension)

```text
extensions/xExtension-AIDigest/
├── metadata.json                    # Extension metadata (name, version, entrypoint)
├── extension.php                    # AIDigestExtension class (hooks, init, install/uninstall)
├── configure.phtml                  # Configuration UI (API keys, preferences, scheduling)
│
├── Controllers/
│   ├── digestController.php        # Digest generation, retrieval, deletion
│   └── configController.php        # Settings management
│
├── Models/
│   ├── Digest.php                  # Digest entity (date, status, article count)
│   ├── DigestBlock.php             # Topic cluster entity (title, summary, articles)
│   ├── DigestArticle.php           # Article reference entity (entry_id, position)
│   ├── DigestProfile.php           # Multi-profile entity (name, prompt, filters)
│   ├── UserPreference.php          # User settings entity (provider, model, schedule)
│   └── CostTracker.php             # Cost tracking entity (daily spending, token count)
│
├── DAOs/
│   ├── DigestDAO.php               # Base digest DAO
│   ├── DigestDAOPGSql.php          # PostgreSQL-specific
│   ├── DigestDAOSQLite.php         # SQLite-specific
│   ├── DigestBlockDAO.php          # Base block DAO
│   ├── DigestArticleDAO.php        # Base article DAO
│   ├── DigestProfileDAO.php        # Base profile DAO (v1.1)
│   ├── UserPreferenceDAO.php       # Base preference DAO
│   └── CostTrackerDAO.php          # Base cost tracker DAO
│
├── Services/
│   ├── DigestGenerator.php         # Main orchestration (article fetch → cluster → summarize → store)
│   ├── DuplicateDetector.php       # Hybrid duplicate detection (TF-IDF + embeddings)
│   ├── ArticleClusterer.php        # Topic clustering (keyword similarity)
│   ├── CostTracker.php             # API spending tracking and enforcement
│   └── EmailService.php            # Email delivery via PHPMailer
│
├── Providers/
│   ├── AIProviderInterface.php     # Common interface (summarize, embed, getCost)
│   ├── OpenAIProvider.php          # OpenAI GPT-4o / text-embedding-3-small
│   ├── AnthropicProvider.php       # Claude 3.5 Sonnet
│   ├── GeminiProvider.php          # Gemini 2.0 Flash
│   └── OllamaProvider.php          # Local Ollama (llama3, mistral, etc.)
│
├── SQL/
│   ├── install.sql.mysql.php       # MySQL/MariaDB schema
│   ├── install.sql.pgsql.php       # PostgreSQL schema
│   └── install.sql.sqlite.php      # SQLite schema
│
├── static/
│   ├── style.css                   # Dashboard styling
│   └── script.js                   # Dashboard interactions, cost display
│
├── i18n/
│   ├── en/ext.php                  # English translations
│   └── fr/ext.php                  # French translations
│
└── views/
    ├── dashboard.phtml             # User dashboard (digest history, stats)
    ├── email-template.phtml        # HTML email template
    └── rss-feed.phtml              # RSS feed XML template
```

**Structure Decision**: Single extension project following FreshRSS extension architecture. All code lives in `extensions/xExtension-AIDigest/` with standard FreshRSS extension structure (Controllers, Models, DAOs, Services, SQL, static, i18n, views). No backend/frontend split needed - FreshRSS provides the web framework.

**Database Schema Location**: SQL files in extension's `/SQL/` directory, installed via `install()` hook.

**Test Structure** (outside extension, in FreshRSS `/tests/` directory):
```text
tests/extensions/AIDigest/
├── contract/
│   └── AIProviderInterfaceTest.php      # Interface conformance tests
├── integration/
│   ├── DigestGenerationTest.php         # Full pipeline test
│   └── MultiDatabaseTest.php            # DAO tests across all DBs
└── unit/
    ├── DuplicateDetectorTest.php        # Clustering logic
    ├── CostTrackerTest.php              # Spending limits
    └── Providers/
        ├── OpenAIProviderTest.php       # Mock AI responses
        ├── AnthropicProviderTest.php
        ├── GeminiProviderTest.php
        └── OllamaProviderTest.php
```

## Complexity Tracking

> **Fill ONLY if Constitution Check has violations that must be justified**

**No violations detected**. All constitution gates pass:
- Extension-First: No core modifications
- MVC Separation: Clear separation with Services layer for business logic
- Multi-DB: DAO pattern with 4 database variants
- Minimalist: Only necessary AI/ML dependencies justified by requirements
- No unnecessary abstraction layers introduced
