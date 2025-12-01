# Tasks: AI-Powered Daily News Digest

**Input**: Design documents from `/specs/001-ai-daily-digest/`
**Branch**: `001-ai-daily-digest` | **Generated**: 2025-12-01

**Organization**: Tasks are grouped by user story (US1-US8) to enable independent implementation and testing. Each story is a complete, testable increment.

**Tests**: NOT included - spec does not request TDD approach. Focus on implementation tasks only.

## Format: `- [ ] [ID] [P?] [Story?] Description with file path`

- **[P]**: Parallelizable (different files, no blocking dependencies)
- **[Story]**: User story label (US1, US2, etc.) - only in story-specific phases
- File paths are relative to `extensions/xExtension-AIDigest/`

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Extension scaffolding and directory structure

- [ ] T001 Create extension directory `extensions/xExtension-AIDigest/` with required subdirectories
- [ ] T002 Create `extensions/xExtension-AIDigest/metadata.json` with extension metadata (name: "AI Daily Digest", version: "1.0.0", entrypoint: "AIDigest")
- [ ] T003 [P] Create `extensions/xExtension-AIDigest/extension.php` stub with `AIDigestExtension` class extending `Minz_Extension`
- [ ] T004 [P] Create directory structure: `Controllers/`, `Models/`, `DAOs/`, `Services/`, `Providers/`, `SQL/`, `static/`, `i18n/en/`, `i18n/fr/`, `views/`
- [ ] T005 [P] Create `extensions/xExtension-AIDigest/i18n/en/ext.php` with initial translation keys
- [ ] T006 [P] Create `extensions/xExtension-AIDigest/i18n/fr/ext.php` with French translations
- [ ] T007 [P] Create `extensions/xExtension-AIDigest/static/style.css` for dashboard styling
- [ ] T008 [P] Create `extensions/xExtension-AIDigest/static/script.js` for frontend interactions

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Core infrastructure that MUST be complete before ANY user story implementation

**⚠️ CRITICAL**: All user stories depend on this phase

### Database Schema (Multi-DB Support)

- [ ] T009 [P] Create `extensions/xExtension-AIDigest/SQL/install.sql.mysql.php` with schemas for: `freshrss_digest`, `freshrss_digest_block`, `freshrss_digest_article`, `freshrss_user_preference`, `freshrss_cost_tracker`
- [ ] T010 [P] Create `extensions/xExtension-AIDigest/SQL/install.sql.pgsql.php` with PostgreSQL-specific schemas
- [ ] T011 [P] Create `extensions/xExtension-AIDigest/SQL/install.sql.sqlite.php` with SQLite-specific schemas

### Base Models (All Stories Need These)

- [ ] T012 [P] Create `extensions/xExtension-AIDigest/Models/Digest.php` with properties: id, username, date, status, articleCount, blockCount, tokenCount, costEur, provider, model, deliveredRss, deliveredEmail, renderedHtml
- [ ] T013 [P] Create `extensions/xExtension-AIDigest/Models/DigestBlock.php` with properties: id, digestId, position, title, summary, articleCount, tokenCount, costEur
- [ ] T014 [P] Create `extensions/xExtension-AIDigest/Models/DigestArticle.php` with properties: id, blockId, entryId, position, relevanceScore, embeddingVector, includedInSummary
- [ ] T015 [P] Create `extensions/xExtension-AIDigest/Models/UserPreference.php` with properties: username, provider, model, apiKey, systemPrompt, schedule, autoGenerate, rssDelivery, emailDelivery, dailyLimitEur, tokenLimit, maxArticles, duplicateThreshold, language
- [ ] T016 [P] Create `extensions/xExtension-AIDigest/Models/CostTracker.php` with properties: id, username, date, provider, operation, tokens, costEur, createdAt

### Base DAOs (All Stories Need These)

- [ ] T017 [P] Create `extensions/xExtension-AIDigest/DAOs/DigestDAO.php` abstract class with methods: createDigest(), getDigestById(), getLatestDigestForUser(), listDigestsForUser(), deleteOldDigests(), updateStatus(), saveRenderedHtml()
- [ ] T018 [P] Create `extensions/xExtension-AIDigest/DAOs/DigestDAOPGSql.php` extending DigestDAO with PostgreSQL-specific implementations
- [ ] T019 [P] Create `extensions/xExtension-AIDigest/DAOs/DigestDAOSQLite.php` extending DigestDAO with SQLite-specific implementations
- [ ] T020 [P] Create `extensions/xExtension-AIDigest/DAOs/DigestBlockDAO.php` with methods: createBlock(), getBlocksByDigestId(), deleteBlocksByDigestId()
- [ ] T021 [P] Create `extensions/xExtension-AIDigest/DAOs/DigestArticleDAO.php` with methods: createArticle(), getArticlesByBlockId(), deleteArticlesByBlockId()
- [ ] T022 [P] Create `extensions/xExtension-AIDigest/DAOs/UserPreferenceDAO.php` with methods: getPreference(), savePreference(), createDefaultPreference()
- [ ] T023 [P] Create `extensions/xExtension-AIDigest/DAOs/CostTrackerDAO.php` with methods: recordUsage(), getTodaySpending(), getTodayStats()

### AI Provider Interface (All AI Stories Need This)

- [ ] T024 Create `extensions/xExtension-AIDigest/Providers/AIProviderInterface.php` with methods: summarize(), embed(), generateTitle(), supportsEmbeddings(), getProviderName(), getModelName(), calculateCost(), validateConfiguration(), getRateLimits()

### Extension Lifecycle & Hooks

- [ ] T025 Implement `AIDigestExtension::install()` in `extensions/xExtension-AIDigest/extension.php` to create database tables and default user preferences
- [ ] T026 Implement `AIDigestExtension::uninstall()` in `extensions/xExtension-AIDigest/extension.php` to drop tables and clean up extension data
- [ ] T027 Implement `AIDigestExtension::init()` in `extensions/xExtension-AIDigest/extension.php` to register hooks: FreshrssUserMaintenance, MenuConfigurationEntry, ApiMisc, JsVars
- [ ] T028 [P] Implement `AIDigestExtension::handleConfigureAction()` in `extensions/xExtension-AIDigest/extension.php` to handle configuration form submission with CSRF validation

**Checkpoint**: Foundation ready - user story implementation can now begin in parallel

---

## Phase 3: User Story 1 - Morning News Briefing (Priority: P1) 🎯 MVP

**Goal**: Generate digestible 5-minute daily summaries of unread articles with topic clustering

**Independent Test**: Subscribe to 50+ feeds, trigger digest generation (manual or scheduled), verify digest appears with 5-8 thematic blocks and deep links to articles

### Core Digest Generation Service

- [ ] T029 [US1] Create `extensions/xExtension-AIDigest/Services/DigestGenerator.php` with method `generate(UserPreference $prefs): Digest` orchestrating: fetch articles → cluster → summarize → store → deliver

### Duplicate Detection & Clustering

- [ ] T030 [P] [US1] Create `extensions/xExtension-AIDigest/Services/DuplicateDetector.php` implementing TF-IDF keyword similarity with methods: computeSimilarity(), extractKeywords(), computeTfIdf(), cosineSimilarity()
- [ ] T031 [P] [US1] Create `extensions/xExtension-AIDigest/Services/ArticleClusterer.php` with method `clusterArticles(array $articles): array` grouping articles by >0.7 TF-IDF similarity threshold

### AI Integration for Summarization (Story 1 uses OpenAI as default)

- [ ] T032 [US1] Create `extensions/xExtension-AIDigest/Providers/OpenAIProvider.php` implementing `AIProviderInterface` with Guzzle HTTP client for: chat/completions (GPT-4o-mini), embeddings (text-embedding-3-small)
- [ ] T033 [US1] Implement `OpenAIProvider::summarize()` to generate 200-300 word summaries for article clusters
- [ ] T034 [US1] Implement `OpenAIProvider::generateTitle()` to create 3-10 word topic titles for clusters
- [ ] T035 [US1] Implement `OpenAIProvider::embed()` to generate embedding vectors for duplicate detection (hybrid phase 2)
- [ ] T036 [US1] Implement `OpenAIProvider::calculateCost()` using OpenAI pricing table (GPT-4o-mini: $0.15/1M input tokens, $0.60/1M output tokens)

### Digest Storage & Retrieval

- [ ] T037 [US1] Implement `DigestGenerator::storeDigest()` to save Digest, DigestBlocks, and DigestArticles to database via DAOs
- [ ] T038 [US1] Add error handling and rollback logic to `DigestGenerator` for failed generations (mark status as 'failed', log errors)

### Configuration UI

- [ ] T039 [US1] Create `extensions/xExtension-AIDigest/configure.phtml` with form fields: AI provider dropdown, API key input (encrypted), schedule time picker, cost limits, token limits
- [ ] T040 [US1] Implement form validation in `AIDigestExtension::handleConfigureAction()`: validate provider enum, schedule format (HH:MM), cost/token limits in ranges

### Background Job Integration

- [ ] T041 [US1] Implement `AIDigestExtension::generateDailyDigest()` callback for `FreshrssUserMaintenance` hook to check schedule and trigger digest generation
- [ ] T042 [US1] Implement scheduling logic in `generateDailyDigest()`: compare current time with user's configured schedule (HH:MM), check last generation date, prevent duplicate same-day generations

### Deep Links to Original Articles

- [ ] T043 [US1] Implement deep link generation in `DigestBlock` rendering: format URLs as `/i/?a=normal&id=<entry_id>` pointing to FreshRSS article view
- [ ] T044 [US1] Add article source metadata (feed name, author, publish date) to `DigestArticle` for display in digest

**Checkpoint**: User Story 1 MVP complete - users can generate and view digests with clustered summaries and deep links

---

## Phase 4: User Story 2 - Multi-Channel Delivery (Priority: P1)

**Goal**: Deliver digests via RSS feed, HTML email, and JSON API for maximum consumption flexibility

**Independent Test**: Generate digest, verify it appears in (1) RSS feed URL, (2) HTML email if configured, (3) JSON response from API endpoint

### RSS Feed Delivery

- [ ] T045 [P] [US2] Create `extensions/xExtension-AIDigest/views/rss-feed.phtml` rendering digests as RSS 2.0 XML with Dublin Core and Content extensions
- [ ] T046 [US2] Implement `DigestController::rssFeed()` in `extensions/xExtension-AIDigest/Controllers/digestController.php` to fetch last 30 digests and render RSS feed
- [ ] T047 [US2] Register RSS feed route in `AIDigestExtension::init()`: `/p/api/digests/feed.xml?user=<username>&token=<api_token>`
- [ ] T048 [US2] Add RSS feed authentication: validate API token against FreshRSS user tokens, return 403 if unauthorized
- [ ] T049 [US2] Update `DigestGenerator::storeDigest()` to set `delivered_rss = TRUE` after successful generation

### HTML Email Delivery

- [ ] T050 [P] [US2] Create `extensions/xExtension-AIDigest/views/email-template.phtml` with responsive HTML design, inline CSS, plain-text fallback
- [ ] T051 [P] [US2] Create `extensions/xExtension-AIDigest/Services/EmailService.php` with method `sendDigest(Digest $digest, string $userEmail): bool` using FreshRSS PHPMailer
- [ ] T052 [US2] Implement `EmailService::sendDigest()` to configure SMTP from FreshRSS system config, render email template, send with HTML and plain-text bodies
- [ ] T053 [US2] Integrate email delivery in `DigestGenerator::storeDigest()`: check if `emailDelivery` preference is enabled, call `EmailService::sendDigest()`, update `delivered_email` and `email_sent_at`
- [ ] T054 [US2] Add email configuration validation in `configure.phtml`: check if FreshRSS SMTP is configured, show warning if not

### JSON API Endpoint

- [ ] T055 [P] [US2] Implement `DigestController::handleApiRequest()` in `extensions/xExtension-AIDigest/Controllers/digestController.php` for API actions: getLatest, getDigest, listDigests, generate, deleteDigest
- [ ] T056 [US2] Implement `DigestController::apiGetLatest()` returning JSON with latest digest, blocks, and articles
- [ ] T057 [US2] Implement `DigestController::apiListDigests()` with pagination (limit, offset) returning JSON array of digest summaries
- [ ] T058 [US2] Implement `DigestController::apiGenerate()` to manually trigger digest generation, return 202 Accepted with estimated time
- [ ] T059 [US2] Implement `DigestController::apiDeleteDigest()` to delete digest by ID with CASCADE on blocks/articles
- [ ] T060 [US2] Register API endpoint in `AIDigestExtension::init()` via `ApiMisc` hook: `/api/misc.php/AIDigest?action=<action>`

**Checkpoint**: User Story 2 complete - digests delivered via all three channels (RSS, email, API)

---

## Phase 5: User Story 3 - AI Provider Flexibility (Priority: P1)

**Goal**: Support multiple AI providers (OpenAI, Anthropic, Gemini, Ollama) for vendor flexibility and privacy

**Independent Test**: Switch AI provider in configuration (e.g., OpenAI → Ollama), generate digest, verify summaries still work with comparable quality

### Provider Implementations

- [ ] T061 [P] [US3] Create `extensions/xExtension-AIDigest/Providers/AnthropicProvider.php` implementing `AIProviderInterface` with Guzzle HTTP for Claude 3.5 Sonnet API
- [ ] T062 [P] [US3] Create `extensions/xExtension-AIDigest/Providers/GeminiProvider.php` implementing `AIProviderInterface` with Guzzle HTTP for Gemini 2.0 Flash API
- [ ] T063 [P] [US3] Create `extensions/xExtension-AIDigest/Providers/OllamaProvider.php` implementing `AIProviderInterface` with Guzzle HTTP for local Ollama API (llama3, mistral models)

### Provider-Specific Methods

- [ ] T064 [P] [US3] Implement `AnthropicProvider::summarize()` using Claude messages API, calculate cost using Anthropic pricing ($3.00/1M input tokens)
- [ ] T065 [P] [US3] Implement `GeminiProvider::summarize()` using Gemini generateContent API, calculate cost using Gemini pricing ($0.075/1M input tokens)
- [ ] T066 [P] [US3] Implement `OllamaProvider::summarize()` using Ollama /api/generate endpoint, return $0.00 cost (local model)

### Embedding Fallback Strategy

- [ ] T067 [US3] Implement `AnthropicProvider::supportsEmbeddings()` returning FALSE (no native embedding API)
- [ ] T068 [US3] Implement `AnthropicProvider::embed()` to fallback to OpenAI embeddings with user-provided OpenAI key for duplicate detection
- [ ] T069 [US3] Implement `GeminiProvider::embed()` using Gemini text-embedding-004 API (free embeddings)
- [ ] T070 [US3] Implement `OllamaProvider::embed()` using nomic-embed-text model (local, free)

### Provider Selection Logic

- [ ] T071 [US3] Implement provider factory in `DigestGenerator::getProviderInstance(UserPreference $prefs): AIProviderInterface` to instantiate correct provider based on preference
- [ ] T072 [US3] Add provider dropdown to `configure.phtml`: OpenAI, Anthropic, Gemini, Ollama with dynamic model selection based on provider
- [ ] T073 [US3] Add provider validation in `AIDigestExtension::handleConfigureAction()`: validate API key for selected provider, test connection with `validateConfiguration()`

**Checkpoint**: User Story 3 complete - users can choose from 4 AI providers with graceful fallbacks

---

## Phase 6: User Story 5 - Cost Control & Monitoring (Priority: P2)

**Goal**: Enforce daily spending limits and provide real-time cost monitoring to prevent budget overruns

**Independent Test**: Set €1/day limit, generate multiple digests, verify generation stops at limit with warning logs

### Cost Tracking Service

- [ ] T074 [P] [US5] Create `extensions/xExtension-AIDigest/Services/CostTracker.php` with methods: checkAndRecordUsage(), calculateCost(), getTodayStats()
- [ ] T075 [US5] Implement `CostTracker::checkAndRecordUsage()` to query today's spending via `CostTrackerDAO`, calculate operation cost, compare to daily limit, record usage if within limit
- [ ] T076 [US5] Implement `CostTracker::calculateCost()` with provider-specific pricing tables (OpenAI: $0.15/1M, Anthropic: $3.00/1M, Gemini: $0.075/1M, Ollama: $0.00)

### Integration with Digest Generation

- [ ] T077 [US5] Integrate `CostTracker::checkAndRecordUsage()` in `DigestGenerator::generate()` BEFORE each AI API call (summarization, title generation, embeddings)
- [ ] T078 [US5] Implement cost limit blocking logic in `DigestGenerator`: if `checkAndRecordUsage()` returns FALSE, halt generation, mark digest as 'failed', log cost limit exceeded error
- [ ] T079 [US5] Add 80% warning threshold in `CostTracker`: log warning when spending reaches 80% of daily limit

### Cost Dashboard UI

- [ ] T080 [P] [US5] Create `extensions/xExtension-AIDigest/views/dashboard.phtml` displaying: today's spending, daily limit, percentage used, recent digest history with costs
- [ ] T081 [US5] Implement `DigestController::dashboard()` in `extensions/xExtension-AIDigest/Controllers/digestController.php` to fetch cost stats and recent digests
- [ ] T082 [US5] Add dashboard link to configuration menu via `MenuConfigurationEntry` hook in `AIDigestExtension::init()`
- [ ] T083 [US5] Inject cost data into JavaScript context via `JsVars` hook for real-time dashboard updates in `static/script.js`

### Configuration UI Updates

- [ ] T084 [US5] Add daily spending limit field to `configure.phtml`: numeric input with range validation (€0.10 - €100.00)
- [ ] T085 [US5] Add token limit per article field to `configure.phtml`: numeric input with range validation (1000 - 10000 tokens)
- [ ] T086 [US5] Add max articles to process field to `configure.phtml`: numeric input with range validation (10 - 1000 articles)

**Checkpoint**: User Story 5 complete - cost tracking enforced, users can monitor spending in real-time

---

## Phase 7: User Story 6 - Scheduled & On-Demand Generation (Priority: P2)

**Goal**: Allow users to configure generation schedule and trigger digests manually via API

**Independent Test**: Change schedule to 6 AM, verify generation happens at correct time; trigger manual generation via API, confirm immediate execution

### Scheduling Configuration

- [ ] T087 [US6] Add schedule time picker to `configure.phtml`: time input (HH:MM format) with default 20:00 (8 PM)
- [ ] T088 [US6] Add auto-generate toggle to `configure.phtml`: checkbox to enable/disable automatic scheduled generation
- [ ] T089 [US6] Implement schedule validation in `AIDigestExtension::handleConfigureAction()`: validate HH:MM format (00:00-23:59), store in UserPreference

### Scheduling Logic Enhancement

- [ ] T090 [US6] Implement `shouldGenerateDigest(lastDate, schedule)` in `AIDigestExtension::generateDailyDigest()`: check if new day since last generation, verify current time >= scheduled time
- [ ] T091 [US6] Add timezone awareness in scheduling logic: use user's FreshRSS timezone for schedule comparisons, store generation date in user's timezone

### Manual Trigger via API

- [ ] T092 [US6] Implement `DigestController::apiGenerate()` to allow manual digest generation: validate no generation already in progress, trigger `DigestGenerator::generate()`, return 202 Accepted
- [ ] T093 [US6] Add generation status check in `apiGenerate()`: return 409 Conflict if digest already generated today and not force-regenerate flag
- [ ] T094 [US6] Add force-regenerate parameter to API: `?action=generate&force=true` to allow same-day regeneration

### Webhook Support

- [ ] T095 [US6] Document webhook URL in `quickstart.md`: `/api/misc.php/AIDigest?action=generate&token=<api_token>`
- [ ] T096 [US6] Implement webhook authentication in `DigestController::apiGenerate()`: validate API token via FreshRSS authentication

**Checkpoint**: User Story 6 complete - users can configure schedule and trigger on-demand via API/webhook

---

## Phase 8: User Story 8 - Privacy & Feed Exclusion (Priority: P2)

**Goal**: Allow users to exclude sensitive feeds from AI processing for privacy compliance

**Independent Test**: Mark feed as excluded, generate digest, verify excluded feed's articles never appear in digest or AI requests

### Feed Exclusion Configuration

- [ ] T097 [US8] Add excluded feeds selector to `configure.phtml`: multi-select dropdown showing all user's feeds with checkboxes
- [ ] T098 [US8] Store excluded feed IDs as JSON array in `UserPreference` table column `excluded_feeds` (requires schema update in Phase 2)
- [ ] T099 [US8] Implement feed exclusion validation in `AIDigestExtension::handleConfigureAction()`: validate feed IDs exist, save as JSON array

### Exclusion Enforcement in Generation

- [ ] T100 [US8] Implement feed filtering in `DigestGenerator::fetchUnreadArticles()`: query FreshRSS EntryDAO excluding articles from excluded feed IDs
- [ ] T101 [US8] Add logging for excluded feeds in `DigestGenerator::generate()`: log count of articles excluded due to feed privacy settings

### Offline Mode for Local Models

- [ ] T102 [US8] Add "Offline Mode" toggle to `configure.phtml`: checkbox that forces Ollama provider selection and disables external API providers
- [ ] T103 [US8] Implement offline mode validation in `AIDigestExtension::handleConfigureAction()`: if offline mode enabled, force provider to 'ollama', disable OpenAI/Anthropic/Gemini
- [ ] T104 [US8] Add privacy disclosure in `configure.phtml`: info box explaining which data is sent to external AI services for each provider

**Checkpoint**: User Story 8 complete - users can exclude feeds and enforce offline-only processing

---

## Phase 9: User Story 4 - Personalization & Learning (Priority: P2) 🔮 FUTURE

**Goal**: Learn user interests over time and adapt digest relevance and style

**Independent Test**: Track read rates over 30 days, verify ML-tagged articles get higher priority and sports articles are de-emphasized after consistent ignoring

**Note**: This story is designed for v1.1 release. Implementation deferred to future sprint. Placeholder tasks below for reference.

### Implicit Tracking (Opt-In)

- [ ] T105 [US4] Add `reading_history` table to database schema: username, entry_id, opened_at, read_duration_seconds, feedback (optional 1-5 star rating)
- [ ] T106 [US4] Implement read tracking in FreshRSS article view: log article opens and estimated read duration via JavaScript beacon to API endpoint
- [ ] T107 [US4] Create opt-in toggle for implicit tracking in `configure.phtml`: privacy-focused checkbox with clear explanation of data collection

### Preference Learning Engine

- [ ] T108 [US4] Create `extensions/xExtension-AIDigest/Services/PreferenceLearner.php` with methods: analyzeTopic Affinities(), adaptWritingStyle()
- [ ] T109 [US4] Implement `PreferenceLearner::analyzeTopicAffinities()`: compute TF-IDF topic vectors for read vs ignored articles, store affinity scores in UserPreference
- [ ] T110 [US4] Integrate preference learning in `DigestGenerator::generate()`: if 30+ days of history, call PreferenceLearner to adjust article relevance scores before clustering

**Checkpoint**: User Story 4 (v1.1) - personalization learning implemented (deferred to v1.1)

---

## Phase 10: User Story 7 - Multiple Digest Profiles (Priority: P3) 🔮 FUTURE

**Goal**: Support separate "Work" and "Personal" digest profiles with different configurations

**Independent Test**: Create "Work" profile with tech/business feeds only, verify digest contains only selected feeds; verify "Personal" profile generates independently

**Note**: This story is designed for v1.1+ release. Implementation deferred. Placeholder tasks below.

### Profile Management

- [ ] T111 [US7] Create `freshrss_digest_profile` table in database schema (see data-model.md v1.1 design)
- [ ] T112 [US7] Create `extensions/xExtension-AIDigest/Models/DigestProfile.php` with properties: id, username, name, systemPrompt, feedFilter, categoryFilter, keywordFilter, schedule, isActive
- [ ] T113 [US7] Create `extensions/xExtension-AIDigest/DAOs/DigestProfileDAO.php` with methods: createProfile(), listProfilesForUser(), getProfileById(), updateProfile(), deleteProfile()
- [ ] T114 [US7] Implement multi-profile UI in `configure.phtml`: profile selector dropdown, "Add Profile" button, per-profile configuration form
- [ ] T115 [US7] Update `DigestGenerator::generate()` to accept DigestProfile parameter, use profile-specific filters and prompts
- [ ] T116 [US7] Update background job in `AIDigestExtension::generateDailyDigest()` to iterate over all active profiles for user, generate digest per profile

**Checkpoint**: User Story 7 (v1.1+) - multi-profile support implemented (deferred to v1.1+)

---

## Phase 11: Polish & Cross-Cutting Concerns

**Purpose**: Improvements affecting multiple user stories, final quality assurance

### Documentation & Developer Experience

- [ ] T117 [P] Update `extensions/xExtension-AIDigest/README.md` with installation instructions, configuration guide, API documentation
- [ ] T118 [P] Add inline code documentation (PHPDoc) to all public methods in Services, Providers, Controllers, Models
- [ ] T119 [P] Update translation files: review all UI strings use `_t()`, add missing keys to `i18n/en/ext.php` and `i18n/fr/ext.php`

### Code Quality & Standards

- [ ] T120 [P] Run PHPStan level 10 on all extension files, fix type safety violations
- [ ] T121 [P] Run PHP_CodeSniffer with PSR-12 standard, fix coding style violations
- [ ] T122 [P] Add `declare(strict_types=1);` to all PHP files if missing

### Security Hardening

- [ ] T123 Review all user input validation: CSRF tokens in forms, XSS prevention with `htmlspecialchars()`, SQL injection prevention via parameterized queries
- [ ] T124 Audit API key storage: verify AES-256-CBC encryption, test decryption logic, ensure keys never logged
- [ ] T125 Review cost limit enforcement: verify limits checked BEFORE API calls, test limit blocking logic

### Performance Optimization

- [ ] T126 Add database indexes if missing: `idx_digest_user_date`, `idx_cost_user_date`, `idx_block_digest`, `idx_article_block`
- [ ] T127 Implement digest HTML caching: store rendered HTML in `rendered_html` column, serve from cache for API requests <200ms
- [ ] T128 Add memory management in `DigestGenerator::generate()`: unset large variables after use, call `gc_collect_cycles()` after processing

### Error Handling & Observability

- [ ] T129 [P] Add comprehensive error logging: wrap all AI API calls in try/catch, log errors with `Minz_Log::error()`, mask API keys in logs
- [ ] T130 [P] Add execution timing logs: log start/end times for digest generation, log token consumption and costs
- [ ] T131 [P] Add user-facing error messages: translate error codes to friendly messages in UI, provide troubleshooting hints

### Quickstart Validation

- [ ] T132 Follow `specs/001-ai-daily-digest/quickstart.md` step-by-step: install extension, configure OpenAI key, generate first digest, verify all three delivery channels work

### Final Testing Sweep

- [ ] T133 Test all 4 AI providers: OpenAI, Anthropic, Gemini, Ollama - verify digests generate successfully with comparable quality
- [ ] T134 Test all 4 databases: PostgreSQL, MariaDB, MySQL, SQLite - verify schema creation and DAO operations work
- [ ] T135 Test multi-user isolation: create 2 FreshRSS users, configure different preferences, verify digests don't leak between users
- [ ] T136 Test cost limit enforcement: set low limit (€0.10), generate digest, verify generation stops when limit reached
- [ ] T137 Test feed exclusion: exclude sensitive feed, verify articles from excluded feed never appear in digest
- [ ] T138 Test schedule timing: set schedule to current time +5 minutes, verify digest generates automatically
- [ ] T139 Test email delivery: configure SMTP, enable email delivery, verify HTML email received with correct formatting
- [ ] T140 Test API endpoints: test getLatest, listDigests, generate, deleteDigest with valid/invalid tokens
- [ ] T141 Test RSS feed: subscribe to feed URL in RSS reader, verify digest items appear with correct formatting
- [ ] T142 [P] Validate extensibility per FR-051: Implement mock AI provider, measure LOC required, verify <100 lines to add new provider

**Checkpoint**: Extension ready for production release

---

## Dependencies & Execution Order

### Phase Dependencies

```
Phase 1: Setup (no dependencies)
  ↓
Phase 2: Foundational (depends on Setup) - BLOCKS all user stories
  ↓
Phase 3: User Story 1 (depends on Foundational) - MVP
Phase 4: User Story 2 (depends on Foundational + US1)
Phase 5: User Story 3 (depends on Foundational + US1)
Phase 6: User Story 5 (depends on Foundational + US1)
Phase 7: User Story 6 (depends on Foundational + US1)
Phase 8: User Story 8 (depends on Foundational + US1)
  ↓
Phase 9: User Story 4 (depends on US1-8) - v1.1 FUTURE
Phase 10: User Story 7 (depends on US1-8) - v1.1+ FUTURE
  ↓
Phase 11: Polish (depends on all implemented stories)
```

### User Story Dependencies

- **US1 (Morning News Briefing)**: Independent - only depends on Foundational phase
- **US2 (Multi-Channel Delivery)**: Depends on US1 (needs Digest entity and generation working)
- **US3 (AI Provider Flexibility)**: Depends on US1 (extends existing OpenAI implementation)
- **US5 (Cost Control)**: Depends on US1 (wraps around generation logic)
- **US6 (Scheduling)**: Depends on US1 (enhances existing background job)
- **US8 (Privacy)**: Depends on US1 (filters input to generation)
- **US4 (Personalization)**: Depends on US1-8 (requires 30+ days of digest history)
- **US7 (Multi-Profile)**: Depends on US1-8 (major architectural extension)

### Critical Path for MVP (Minimum Viable Product)

```
Setup (T001-T008)
  → Foundational (T009-T028)
    → User Story 1 (T029-T044) ✅ MVP COMPLETE
```

**MVP Deliverable**: Basic digest generation with OpenAI, delivered via RSS feed

### Parallel Opportunities

**Within Phase 2 (Foundational):**
- All database schema files can be created in parallel (T009-T011)
- All Models can be created in parallel (T012-T016)
- All DAOs can be created in parallel (T017-T023)

**Within Phase 3 (User Story 1):**
- T030 (DuplicateDetector) and T031 (ArticleClusterer) can be developed in parallel
- T032-T036 (OpenAIProvider methods) can be developed in parallel
- T039 (configure.phtml) and T043-T044 (deep links) can be developed in parallel with T029-T038

**Across User Stories (after Foundational complete):**
- US2, US3, US5, US6, US8 can all be worked on in parallel by different developers after US1 is complete
- Each story is independently testable

**Within Phase 11 (Polish):**
- T117-T119 (documentation) can run in parallel
- T120-T122 (code quality) can run in parallel
- T129-T131 (logging) can run in parallel
- T133-T141 (testing) can run in parallel

---

## Implementation Strategy

### MVP First (Fastest Path to Value)

1. Complete Phase 1: Setup (T001-T008) - 2 hours
2. Complete Phase 2: Foundational (T009-T028) - 8 hours
3. Complete Phase 3: User Story 1 (T029-T044) - 12 hours
4. **STOP and VALIDATE**: Generate first digest with OpenAI, verify deep links work
5. **DEPLOY MVP**: Users can now generate basic digests

**Total MVP Time**: ~22 hours of focused development

### Incremental Delivery (Recommended)

1. **Sprint 1**: Setup + Foundational + US1 → Deploy MVP (1 week)
2. **Sprint 2**: US2 (Multi-Channel) → Deploy with RSS/Email/API (3 days)
3. **Sprint 3**: US3 (AI Flexibility) + US5 (Cost Control) → Deploy with all providers and safety (5 days)
4. **Sprint 4**: US6 (Scheduling) + US8 (Privacy) → Deploy with automation and compliance (4 days)
5. **Sprint 5**: Polish + Testing → Production-ready v1.0 (3 days)
6. **Future**: US4 (Personalization) and US7 (Multi-Profile) → v1.1+ releases

**Total v1.0 Time**: ~20 business days with 1 developer

### Parallel Team Strategy (Fastest Delivery)

With 3 developers after Foundational phase completes:

- **Developer A**: US1 → US2 (MVP + delivery channels) - 5 days
- **Developer B**: US3 → US5 (providers + cost control) - 5 days
- **Developer C**: US6 → US8 (scheduling + privacy) - 5 days
- **All Together**: Phase 11 Polish - 2 days

**Total v1.0 Time**: ~12 business days with 3 developers

---

## Parallel Execution Examples

### Example 1: Phase 2 Foundational (All schemas at once)

```bash
# Terminal 1: MySQL schema
Task T009: "Create extensions/xExtension-AIDigest/SQL/install.sql.mysql.php"

# Terminal 2: PostgreSQL schema
Task T010: "Create extensions/xExtension-AIDigest/SQL/install.sql.pgsql.php"

# Terminal 3: SQLite schema
Task T011: "Create extensions/xExtension-AIDigest/SQL/install.sql.sqlite.php"
```

### Example 2: Phase 3 User Story 1 (Parallel services)

```bash
# Terminal 1: Duplicate detection
Task T030: "Create DuplicateDetector.php"

# Terminal 2: Article clustering
Task T031: "Create ArticleClusterer.php"

# Terminal 3: OpenAI provider
Task T032-T036: "Implement OpenAIProvider methods"
```

### Example 3: Phase 11 Polish (Parallel quality checks)

```bash
# Terminal 1: Run PHPStan
Task T120: "Run PHPStan level 10, fix violations"

# Terminal 2: Run CodeSniffer
Task T121: "Run PHP_CodeSniffer PSR-12, fix style"

# Terminal 3: Test OpenAI provider
Task T133: "Test all 4 AI providers"

# Terminal 4: Test databases
Task T134: "Test PostgreSQL, MariaDB, MySQL, SQLite"
```

---

## Task Statistics

- **Total Tasks**: 142
- **Setup Phase**: 8 tasks
- **Foundational Phase**: 20 tasks (BLOCKS all stories)
- **User Story 1 (P1)**: 16 tasks ← MVP
- **User Story 2 (P1)**: 16 tasks
- **User Story 3 (P1)**: 13 tasks
- **User Story 5 (P2)**: 13 tasks
- **User Story 6 (P2)**: 10 tasks
- **User Story 8 (P2)**: 8 tasks
- **User Story 4 (P2 - v1.1)**: 6 tasks (FUTURE)
- **User Story 7 (P3 - v1.1+)**: 6 tasks (FUTURE)
- **Polish Phase**: 26 tasks

**Parallelizable Tasks**: 69 tasks marked with [P] (49% of total)

**MVP Scope**: 44 tasks (Setup + Foundational + US1) = ~22 hours

**v1.0 Scope**: 124 tasks (excludes US4, US7) = ~20 business days (1 dev) or ~12 days (3 devs)

---

## Notes

- Tasks marked [P] can run in parallel (different files, no dependencies)
- Tasks marked [Story] map to specific user stories for traceability and independent testing
- Each user story is independently completable and testable after Foundational phase
- MVP = Setup + Foundational + US1 (basic digest generation with OpenAI)
- v1.0 = MVP + US2-3, US5-6, US8 (full-featured with all providers, channels, safety)
- v1.1+ = v1.0 + US4 (personalization learning), US7 (multi-profile)
- File paths relative to `extensions/xExtension-AIDigest/`
- Commit after each completed user story phase for rollback safety
- Test each user story independently before proceeding to next priority
- Stop at any checkpoint to validate story completeness before continuing
