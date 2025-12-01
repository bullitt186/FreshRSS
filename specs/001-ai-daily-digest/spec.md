# Feature Specification: AI-Powered Daily News Digest

**Feature Branch**: `001-ai-daily-digest`
**Created**: 2025-12-01
**Status**: Ready for Planning
**Input**: User requirements for an AI-powered extension that creates daily digests of news articles from FreshRSS feeds

**Architectural Decisions**:
- **Duplicate Detection**: Hybrid approach (keyword pre-filter + embeddings for close matches)
- **Personalization**: Hybrid (explicit preferences in v1.0, implicit tracking in v1.1)
- **Email Delivery**: FreshRSS's existing PHPMailer setup## User Scenarios & Testing *(mandatory)*

### User Story 1 - Morning News Briefing Consumption (Priority: P1)

**As a** busy professional who follows 50+ RSS feeds
**I want** to receive a concise 5-minute daily digest of the most important news
**So that** I stay informed without information overload

**Why this priority**: This is the MVP - the core value proposition. Without this working, the extension has no purpose.

**Independent Test**: Can be fully tested by subscribing to the digest feed, waiting for scheduled generation (or triggering manually), and verifying a readable digest appears with clustered topics and summaries.

**Acceptance Scenarios**:

1. **Given** I have enabled the AI Digest extension and configured an OpenAI API key
   **When** the scheduled digest generation runs at 8:00 PM
   **Then** I receive a digest containing 5-8 thematic blocks summarizing today's unread articles

2. **Given** I have 200 unread articles from diverse feeds
   **When** the digest is generated
   **Then** duplicate/similar articles are clustered together with a single meta-summary

3. **Given** the digest has been generated
   **When** I read it in my RSS reader
   **Then** it takes no more than 5 minutes to consume and includes deep links to source articles

4. **Given** I click a deep link in the digest
   **When** I am redirected to FreshRSS
   **Then** the specific article opens in my preferred reading view

---

### User Story 2 - Multi-Channel Delivery (Priority: P1)

**As a** user with different consumption preferences
**I want** to access my digest via RSS feed, email, or API
**So that** I can read it in my preferred environment (feed reader, inbox, smart home dashboard)

**Why this priority**: Core delivery mechanism - users need at least one way to consume the digest. All three channels are equally important for different use cases.

**Independent Test**: Can be tested by generating a digest and verifying it appears in: (1) a special RSS feed URL, (2) an HTML email sent to configured address, and (3) a JSON response from the API endpoint.

**Acceptance Scenarios**:

1. **Given** digest generation completes successfully
   **When** I access the special digest feed URL `/api/greader.php/digest/daily`
   **Then** I see the latest digest as an RSS/Atom feed item

2. **Given** I have configured an email address in extension settings
   **When** the digest is generated
   **Then** I receive an HTML email with the digest content formatted as a newsletter

3. **Given** I have enabled the API endpoint
   **When** I send a GET request to `/api/misc.php/AIDigest?action=getLatest`
   **Then** I receive a JSON response with the digest content and metadata

---

### User Story 3 - AI Provider Flexibility (Priority: P1)

**As a** privacy-conscious user or someone with existing AI subscriptions
**I want** to choose between OpenAI, Anthropic, Gemini, or local Ollama models
**So that** I can use my preferred AI service or run completely offline

**Why this priority**: Provider lock-in would be a critical limitation. Users must have choice, especially for privacy and cost reasons.

**Independent Test**: Can be tested by switching AI provider in configuration (e.g., from OpenAI to Ollama) and verifying digests continue to generate successfully with comparable quality.

**Acceptance Scenarios**:

1. **Given** I configure OpenAI with API key
   **When** digest generation runs
   **Then** summaries are generated using OpenAI's API

2. **Given** I switch to Ollama with local model "llama3:8b"
   **When** digest generation runs
   **Then** summaries are generated using the local model without external API calls

3. **Given** my chosen AI provider returns an error
   **When** digest generation attempts to run
   **Then** I receive a clear error message in logs and can fall back to another provider

---

### User Story 4 - Personalization & Learning (Priority: P2)

**As a** long-term user
**I want** the digest to learn my interests and preferred writing style
**So that** relevance improves over time and I see more of what I care about

**Why this priority**: Enhances value over time but not required for initial utility. Can be added after core functionality works.

**Independent Test**: Can be tested by tracking article read rates before/after learning is enabled, and measuring relevance scores over a 30-day period.

**Acceptance Scenarios**:

1. **Given** I consistently read articles about "machine learning" but ignore "sports"
   **When** the digest generates after 30 days of usage
   **Then** ML articles receive higher priority and sports articles are de-emphasized or excluded

2. **Given** I prefer technical, detailed summaries
   **When** the system learns my style preferences
   **Then** summaries become more technical and less simplified over time

---

### User Story 5 - Cost Control & Monitoring (Priority: P2)

**As a** cost-conscious user
**I want** to set daily spending limits on AI API usage
**So that** I never exceed my budget and can monitor consumption

**Why this priority**: Critical for trust and adoption, but users can start with generous defaults and adjust later.

**Independent Test**: Can be tested by setting a €1/day limit, generating digests, and verifying generation stops when limit is reached with appropriate logging.

**Acceptance Scenarios**:

1. **Given** I set a daily limit of €1
   **When** AI usage reaches €0.95
   **Then** I receive a warning in logs

2. **Given** the daily limit has been reached
   **When** another digest generation is triggered
   **Then** generation is skipped and I receive a notification explaining why

3. **Given** digest generation has completed
   **When** I check the extension dashboard
   **Then** I see total tokens consumed, estimated cost, and remaining daily budget

---

### User Story 6 - Scheduled & On-Demand Generation (Priority: P2)

**As a** user with varying schedules
**I want** to configure when digests generate and trigger them manually
**So that** I receive digests at optimal times or on-demand from external systems

**Why this priority**: Flexibility in timing is important but 8 PM default serves most users initially.

**Independent Test**: Can be tested by changing schedule to 6 AM, verifying generation happens at correct time, and triggering manual generation via API to confirm immediate execution.

**Acceptance Scenarios**:

1. **Given** I configure digest time to "06:00"
   **When** the system time reaches 6:00 AM
   **Then** digest generation is automatically triggered

2. **Given** I have Home Assistant configured
   **When** I trigger the webhook `/api/misc.php/AIDigest?action=generate`
   **Then** a fresh digest is generated immediately regardless of schedule

---

### User Story 7 - Multiple Digest Profiles (Priority: P3)

**As a** user with separate work and personal feeds
**I want** to create multiple digest profiles with different configurations
**So that** I receive separate digests for different contexts

**Why this priority**: Nice to have for power users but adds complexity. Single profile serves most users.

**Independent Test**: Can be tested by creating "Work" and "Personal" profiles with different feed selections, verifying each generates independently with correct content.

**Acceptance Scenarios**:

1. **Given** I create a "Work" profile including only tech/business feeds
   **When** I generate the work digest
   **Then** only articles from selected work feeds are included

2. **Given** I have both "Work" and "Personal" profiles
   **When** scheduled generation runs
   **Then** both digests are generated independently at their configured times

---

### User Story 8 - Privacy & Feed Exclusion (Priority: P2)

**As a** privacy-conscious user with sensitive feeds
**I want** to exclude specific feeds from AI processing
**So that** private content never leaves my server

**Why this priority**: Critical for privacy compliance and user trust, especially in GDPR contexts.

**Independent Test**: Can be tested by marking a feed as "exclude from AI" and verifying its articles never appear in digests or AI API requests.

**Acceptance Scenarios**:

1. **Given** I mark my "Personal Journal" feed as excluded
   **When** digest generation runs
   **Then** articles from that feed are completely omitted from AI processing

2. **Given** I use Ollama (local model)
   **When** I enable "Offline Mode"
   **Then** I receive confirmation that no data leaves my server

---

### Edge Cases

- **What happens when** no unread articles exist at generation time?
  → System generates a minimal digest stating "No new articles today" or skips generation entirely (configurable)

- **What happens when** AI API is down or rate-limited?
  → System retries with exponential backoff, falls back to cached summaries if available, or logs failure without crashing

- **What happens when** a single article is extremely long (100,000+ words)?
  → System truncates to maximum token limit (configurable, default 4000 tokens per article) before sending to AI

- **What happens when** user has 10,000 unread articles?
  → System processes only articles from last 24 hours, or uses time-based filtering to stay within token budget

- **What happens when** digest generation takes longer than 5 minutes?
  → Background job continues processing; user sees "in progress" status if they check manually

- **What happens when** two articles are in different languages?
  → System detects language and either processes in native language or translates summaries to user's preferred language (configurable)

- **How does the system handle** duplicate detection across different sources?
  → Uses semantic similarity (embeddings or keyword matching) to cluster articles with >70% similarity threshold (configurable)

- **What happens when** marking articles as read from digest is not supported by the viewing channel?
  → Feature gracefully degrades; deep links always work, but "mark as read" only works where technically feasible (API/RSS feed item actions)

## Requirements *(mandatory)*

### Functional Requirements

**Digest Generation**
- **FR-001**: System MUST generate a daily digest by analyzing unread articles from user's FreshRSS feeds
- **FR-002**: System MUST cluster articles covering similar topics into thematic blocks with meta-summaries
- **FR-003**: System MUST produce digests readable within 5 minutes (approximately 600-1000 words)
- **FR-004**: System MUST format digests in flowing newsletter/newspaper style (not bullet points)
- **FR-005**: System MUST include deep links from each summary block back to original FreshRSS articles

**AI Integration**
- **FR-006**: System MUST support pluggable AI providers via common interface (OpenAI, Anthropic, Gemini, Ollama)
- **FR-007**: System MUST use AI to filter irrelevant content (relevance score >0.5 threshold based on TF-IDF + user preferences) and identify important stories
- **FR-008**: System MUST generate factual summaries without hallucinations (<1% hallucination rate per SC-008, verified via spot-checking against source articles)
- **FR-009**: System MUST support local Ollama models for fully offline operation
- **FR-010**: System MUST gracefully handle AI provider failures with retry logic (3 attempts with exponential backoff: 1s, 2s, 4s) and fallback strategies (skip block or use cached summaries)

**Delivery Channels**
- **FR-011**: System MUST expose digest as RSS/Atom feed accessible via FreshRSS API
- **FR-012**: System MUST send digest as HTML email to configured address(es)
- **FR-013**: System MUST provide JSON API endpoint returning digest content and metadata
- **FR-014**: Deep links MUST route to original articles within FreshRSS web interface
- **FR-015**: System SHOULD support marking articles as read directly from digest where technically feasible

**Scheduling & Triggers**
- **FR-016**: System MUST generate digests once daily by default at user-configured time (default: 20:00/8 PM)
- **FR-017**: System MUST support manual trigger via API for on-demand generation
- **FR-018**: System MUST support external webhook triggers (e.g., from Home Assistant)
- **FR-019**: System MUST process only articles from last 24 hours to prevent token budget exhaustion
- **FR-020**: System MUST run digest generation as background job to avoid blocking main application

**Personalization & Learning**
- **FR-021**: System MUST track user reading patterns (which articles opened, read time, explicit feedback)
- **FR-022**: System MUST adjust article relevance scoring based on historical preferences over 30+ days
- **FR-023**: System SHOULD adapt summary writing style based on user interaction patterns
- **FR-024**: Learning data MUST be stored per-user and never shared across users

**Cost Control**
- **FR-025**: System MUST enforce configurable daily spending limit on AI API usage (default: €1/day)
- **FR-026**: System MUST track token consumption per digest generation
- **FR-027**: System MUST estimate and log cost per AI request using provider pricing tables
- **FR-028**: System MUST halt digest generation when daily cost limit is reached
- **FR-029**: System MUST support configurable maximum tokens per article (default: 4000 tokens)
- **FR-030**: System MUST warn user when approaching 80% of daily cost limit

**Configuration**
- **FR-031**: Extension MUST provide opinionated defaults working out-of-box with single API key
- **FR-032**: Extension MUST support advanced configuration via JSON/YAML format
- **FR-033**: Configuration MUST include: AI provider, API keys, schedule, token limits, cost limits, excluded feeds
- **FR-034**: System MUST validate configuration on save and provide clear error messages
- **FR-035**: System SHOULD support multiple digest profiles with independent configurations (future: P3)

**Multi-User Support**
- **FR-036**: Extension MUST store per-user digest preferences and generation history
- **FR-037**: System MUST isolate user data (one user cannot access another's digests or settings)
- **FR-038**: Extension architecture MUST support future multi-user scenarios without redesign

**Logging & Observability**
- **FR-039**: System MUST log list of articles processed in each digest generation
- **FR-040**: System MUST log tokens consumed, estimated cost, and generation duration
- **FR-041**: System MUST log AI provider errors with enough detail for debugging
- **FR-042**: System MUST NOT log full AI prompts/responses (privacy & storage concerns)
- **FR-043**: Logs MUST be accessible via FreshRSS standard logging system (`Minz_Log`)

**Privacy & Compliance**
- **FR-044**: System MUST allow users to exclude specific feeds from AI processing
- **FR-045**: System MUST NOT send article content to AI providers for excluded feeds
- **FR-046**: System MUST support "offline mode" flag that enforces local-only AI (Ollama)
- **FR-047**: System MUST disclose which data is sent to external AI services in UI
- **FR-048**: System MUST comply with GDPR right to deletion (clear digest history and learning data)

**Architecture & Extensibility**
- **FR-049**: Extension MUST follow FreshRSS extension architecture (hook-driven, no core modifications)
- **FR-050**: AI provider interface MUST be abstracted to support future providers without core changes
- **FR-051**: System MUST use FreshRSS DAO pattern for database access (multi-DB support)
- **FR-052**: System MUST store digest data in dedicated tables (not modify core FreshRSS schema)
- **FR-053**: Extension design MUST allow future enhancements (weekly/monthly digests, feedback loops) without rewrites

### Key Entities

- **Digest**: Represents a generated daily digest
  - Attributes: Generation timestamp, user ID, total articles processed, tokens consumed, cost estimate, output text (HTML/plain), delivery status
  - Relationships: Belongs to User, contains multiple DigestBlocks

- **DigestBlock**: Represents a thematic cluster within a digest
  - Attributes: Theme/topic name, meta-summary text, article count, priority score
  - Relationships: Belongs to Digest, references multiple Articles

- **DigestArticle**: Links articles to digest blocks
  - Attributes: Original article ID, inclusion reason, relevance score
  - Relationships: Belongs to DigestBlock, references FreshRSS Entry

- **DigestProfile**: Configuration for digest generation
  - Attributes: Name, schedule (cron expression), AI provider, cost limits, excluded feed IDs, active status
  - Relationships: Belongs to User, generates multiple Digests

- **UserPreference**: Stores learning/personalization data
  - Attributes: Topic affinity scores, style preferences, reading velocity
  - Relationships: Belongs to User

- **CostTracker**: Monitors daily AI spending
  - Attributes: Date, user ID, tokens consumed, estimated cost, limit breached flag
  - Relationships: Belongs to User

## Success Criteria *(mandatory)*

### Measurable Outcomes

**User Experience**
- **SC-001**: Users can read complete digest in under 5 minutes (avg 600-1000 words per digest)
- **SC-002**: 90% of users successfully configure extension on first attempt with default settings
- **SC-003**: Digest readability score of 70+ (Flesch Reading Ease) for general audience
- **SC-004**: Users rate digest relevance at 4+ out of 5 stars on average (when feedback implemented)

**AI Quality**
- **SC-005**: Less than 5% factual error rate in summaries (verified via spot-checking against source articles)
- **SC-006**: Duplicate detection clusters 85%+ of similar articles correctly
- **SC-007**: Topic clustering accuracy of 80%+ (manual validation of theme assignments)
- **SC-008**: Hallucination rate below 1% (summaries containing facts not in source articles)

**Performance & Reliability**
- **SC-009**: Digest generation completes within 3 minutes for up to 500 unread articles
- **SC-010**: 99% successful generation rate when AI provider is available
- **SC-011**: System handles 10,000+ unread articles without crashing (via filtering/limiting)
- **SC-012**: Extension runs for 30+ days without requiring manual intervention

**Cost Efficiency**
- **SC-013**: Average daily AI cost stays under €0.50 for typical user (50-100 articles/day)
- **SC-014**: Token consumption reduced by 40%+ through intelligent chunking and filtering
- **SC-015**: 100% of digest generations respect configured cost limits

**Delivery & Accessibility**
- **SC-016**: Digest available via all three channels (RSS, email, API) within 5 minutes of generation
- **SC-017**: Deep links successfully route to correct article 100% of the time
- **SC-018**: Email digest renders correctly in 95%+ of email clients (Gmail, Outlook, Apple Mail, etc.)

**Privacy & Compliance**
- **SC-019**: 0% of excluded feeds' content sent to external AI providers
- **SC-020**: All user data isolated (no cross-user data leakage in multi-user setups)

**Extensibility**
- **SC-021**: Adding new AI provider requires fewer than 100 lines of code
- **SC-022**: Extension passes FreshRSS extension validation (hook usage, security, coding standards)

---

## Finalized Architectural Decisions

Based on user feedback, the following architectural decisions have been made:

### Decision 1: Duplicate Detection Strategy ✓

**Selected**: **Hybrid approach** - Keyword pre-filter, then embeddings for close matches

**Rationale**: Balances cost and accuracy. Fast keyword matching eliminates obvious non-duplicates (90% of comparisons), then semantic embeddings provide high accuracy for remaining candidates.

**Implementation Impact**:
- Phase 1: Keyword matching using TF-IDF similarity (open-source, no API cost)
- Phase 2: For articles with >40% keyword similarity, use OpenAI embeddings (text-embedding-3-small, ~€0.00002/article)
- Expected cost: ~€0.02/day for 100 articles (only 10% require embeddings)
- Estimated accuracy: 85-90% clustering precision

---

### Decision 2: Learning/Personalization Implementation ✓

**Selected**: **Hybrid** - Start with explicit preferences, add implicit tracking in v1.1

**Rationale**: Delivers immediate value while respecting privacy. Users get control from day one, with optional automatic learning later.

**Implementation Impact**:
- **v1.0 (MVP)**:
  - Manual topic priority configuration (UI checkboxes/sliders)
  - Feed-level importance weights
  - No behavioral tracking
- **v1.1 (Future)**:
  - Opt-in implicit tracking (privacy toggle)
  - Read/skip pattern analysis
  - Style preference learning
- Privacy-first: All learning is opt-in and clearly disclosed

---

### Decision 3: Email Delivery Mechanism ✓

**Selected**: **Use FreshRSS's existing PHPMailer setup**

**Rationale**: Simplicity and consistency. Reuses existing infrastructure, no new dependencies, works with user's existing SMTP configuration.

**Implementation Impact**:
- Extension checks if FreshRSS email is configured (via system settings)
- Uses `Minz_Mailer` or direct PHPMailer integration
- Falls back gracefully if email not configured (RSS/API still work)
- HTML email templates stored in extension's `views/` directory
- Requirement: User must have SMTP configured in FreshRSS (standard setup)

---

## Critical Clarifications Needed

~~Before proceeding to implementation planning, please provide guidance on these crucial architectural decisions:~~

**Status**: ✅ All clarifications received. Specification is ready for `/speckit.plan` phase.

---

## Updated Assumptions

The following assumptions have been refined based on architectural decisions:

1. **Default AI Provider**: OpenAI GPT-4-turbo for summarization, text-embedding-3-small for duplicate detection
2. **Token Budget**: Default 4000 tokens per article is sufficient for 95% of news articles (approximately 3000 words)
3. **Digest Retention**: Digests are stored for 90 days, then automatically purged to manage database size
4. **Background Jobs**: FreshRSS's actualize_script mechanism is suitable for digest generation scheduling
5. **Database**: Extension creates its own tables following FreshRSS multi-DB pattern (PostgreSQL, SQLite, MariaDB, MySQL)
6. **Default Schedule**: 8:00 PM (20:00) local time works for most users as "end of day" summary
7. **Language Detection**: Articles are processed in their original language; translation only if user explicitly requests it
8. **Cron Expression**: Extension uses simple time format (HH:MM) rather than full cron syntax for user-friendliness
9. **RSS Feed Format**: Digest feed follows Atom 1.0 standard for best RSS reader compatibility
10. **API Authentication**: Digest API endpoints use FreshRSS's existing API authentication (Google Reader API tokens)
11. **Maximum Daily Digests**: One digest per profile per day to prevent runaway costs
12. **Article Age Filter**: Only articles from last 24 hours are candidates for digest inclusion by default
13. **Minimum Articles**: If fewer than 5 unread articles, digest generation is skipped (configurable threshold)
14. **Duplicate Detection Cost**: Hybrid approach costs ~€0.02/day for 100 articles (keyword matching free, 10% use embeddings)
15. **Email Configuration**: Extension requires FreshRSS to have SMTP configured; gracefully degrades if not available
16. **Personalization Storage**: User preferences stored in extension's dedicated table, not in FreshRSS core schema
17. **TF-IDF Implementation**: Use PHP ml/php-ml library or custom implementation for keyword similarity (no external API)

---

## Next Steps

This specification is now **complete and ready for implementation planning**.

To proceed with technical planning, use:
```
/speckit.plan
```

This will generate:
- Technical architecture and component design
- Database schema for all entities
- API contracts (REST endpoints, request/response formats)
- AI provider interface specifications
- Background job architecture
- Testing strategy and scenarios
- Implementation phases and milestones
