# Data Model: AI Daily Digest Extension

**Feature**: AI-Powered Daily News Digest | **Date**: 2025-12-01
**Purpose**: Define database schema, entities, relationships, and validation rules

**Terminology Note**: This design uses **UserPreference** for v1.0 single-profile settings (one configuration per user). The **DigestProfile** entity (designed below for v1.1+) enables multiple digest profiles per user (e.g., separate "Work" and "Personal" configurations).

## Overview

The AI Daily Digest extension introduces 6 new entities to store generated digests, user preferences, and cost tracking. All tables use FreshRSS naming conventions (`freshrss_<table>`) and support multi-database via DAO pattern.

**Entity Relationships**:
```
User (FreshRSS Core)
  └── has many → Digest
        ├── has many → DigestBlock
        │     └── has many → DigestArticle
        │           └── references → Entry (FreshRSS Core)
        ├── has one → UserPreference
        └── tracks → CostTracker (daily records)
  └── has many → DigestProfile (v1.1)
```

## Entities

### 1. Digest

**Purpose**: Represents a single generated daily digest for a user.

**Table**: `freshrss_digest`

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT/BIGINT | PRIMARY KEY AUTO_INCREMENT | Unique digest identifier |
| `username` | VARCHAR(39) | NOT NULL, INDEX | FreshRSS username (foreign key to users) |
| `generated_at` | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | When digest was generated |
| `date` | DATE | NOT NULL | Digest date (user's timezone) |
| `status` | ENUM | NOT NULL, DEFAULT 'pending' | `pending`, `completed`, `failed` |
| `article_count` | INT | NOT NULL, DEFAULT 0 | Total articles included |
| `block_count` | INT | NOT NULL, DEFAULT 0 | Total topic blocks |
| `token_count` | INT | NOT NULL, DEFAULT 0 | Total AI tokens used |
| `cost_eur` | DECIMAL(10,6) | NOT NULL, DEFAULT 0.0 | Total generation cost |
| `provider` | VARCHAR(50) | NOT NULL | AI provider used (`openai`, `anthropic`, `gemini`, `ollama`) |
| `model` | VARCHAR(100) | NOT NULL | AI model used (e.g., `gpt-4o-mini`) |
| `read_time_minutes` | INT | NOT NULL, DEFAULT 5 | Estimated read time |
| `delivered_rss` | BOOLEAN | NOT NULL, DEFAULT FALSE | Delivered to RSS feed |
| `delivered_email` | BOOLEAN | NOT NULL, DEFAULT FALSE | Delivered via email |
| `email_sent_at` | TIMESTAMP | NULL | When email was sent |
| `rendered_html` | TEXT | NULL | Cached HTML for fast API responses |

**Indexes**:
- `idx_digest_user_date`: (`username`, `date`) - Fast lookup for daily digests
- `idx_digest_status`: (`status`) - Find pending/failed digests

**Validation Rules**:
- `username` must exist in FreshRSS `user` table
- `date` format: `YYYY-MM-DD`
- `status`: One of `pending`, `completed`, `failed`
- `article_count` >= 0
- `block_count` >= 0
- `cost_eur` >= 0.0
- `read_time_minutes` > 0

**State Transitions**:
```
pending → completed (successful generation)
pending → failed (error during generation)
completed → completed (re-delivery, no state change)
```

**PHP Model** (`Models/Digest.php`):
```php
declare(strict_types=1);

class Digest {
    private int $id;
    private string $username;
    private DateTime $generatedAt;
    private DateTime $date;
    private string $status;
    private int $articleCount;
    private int $blockCount;
    private int $tokenCount;
    private float $costEur;
    private string $provider;
    private string $model;
    private int $readTimeMinutes;
    private bool $deliveredRss;
    private bool $deliveredEmail;
    private ?DateTime $emailSentAt;
    private ?string $renderedHtml;

    /** @var DigestBlock[] */
    private array $blocks = [];

    public function id(): int { return $this->id; }
    public function username(): string { return $this->username; }
    public function date(): DateTime { return $this->date; }
    public function status(): string { return $this->status; }
    public function articleCount(): int { return $this->articleCount; }
    public function blockCount(): int { return $this->blockCount; }
    public function costEur(): float { return $this->costEur; }
    public function provider(): string { return $this->provider; }
    public function readTimeMinutes(): int { return $this->readTimeMinutes; }
    public function renderedHtml(): ?string { return $this->renderedHtml; }

    public function getBlocks(): array { return $this->blocks; }

    public function markCompleted(): void {
        $this->status = 'completed';
    }

    public function markFailed(): void {
        $this->status = 'failed';
    }

    public function setRenderedHtml(string $html): void {
        $this->renderedHtml = $html;
    }
}
```

---

### 2. DigestBlock

**Purpose**: Represents a topic cluster within a digest (e.g., "Technology News", "World Politics").

**Table**: `freshrss_digest_block`

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT/BIGINT | PRIMARY KEY AUTO_INCREMENT | Unique block identifier |
| `digest_id` | INT/BIGINT | NOT NULL, FOREIGN KEY → digest(id) ON DELETE CASCADE | Parent digest |
| `position` | INT | NOT NULL | Display order (0-based) |
| `title` | VARCHAR(255) | NOT NULL | AI-generated topic title |
| `summary` | TEXT | NOT NULL | AI-generated summary (200-300 words) |
| `article_count` | INT | NOT NULL, DEFAULT 0 | Articles in this cluster |
| `token_count` | INT | NOT NULL, DEFAULT 0 | Tokens used for summarization |
| `cost_eur` | DECIMAL(10,6) | NOT NULL, DEFAULT 0.0 | Cost for this block |

**Indexes**:
- `idx_block_digest`: (`digest_id`, `position`) - Ordered block retrieval

**Validation Rules**:
- `digest_id` must exist in `freshrss_digest`
- `position` >= 0
- `title` length: 10-255 characters
- `summary` length: 50-2000 characters
- `article_count` > 0
- `cost_eur` >= 0.0

**PHP Model** (`Models/DigestBlock.php`):
```php
declare(strict_types=1);

class DigestBlock {
    private int $id;
    private int $digestId;
    private int $position;
    private string $title;
    private string $summary;
    private int $articleCount;
    private int $tokenCount;
    private float $costEur;

    /** @var DigestArticle[] */
    private array $articles = [];

    public function id(): int { return $this->id; }
    public function title(): string { return $this->title; }
    public function summary(): string { return $this->summary; }
    public function articleCount(): int { return $this->articleCount; }

    public function getArticles(): array { return $this->articles; }
}
```

---

### 3. DigestArticle

**Purpose**: Links articles to digest blocks, stores clustering metadata.

**Table**: `freshrss_digest_article`

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT/BIGINT | PRIMARY KEY AUTO_INCREMENT | Unique link identifier |
| `block_id` | INT/BIGINT | NOT NULL, FOREIGN KEY → digest_block(id) ON DELETE CASCADE | Parent block |
| `entry_id` | BIGINT | NOT NULL, FOREIGN KEY → entry(id) | FreshRSS article |
| `position` | INT | NOT NULL | Display order within block |
| `relevance_score` | FLOAT | NOT NULL | TF-IDF similarity score (0.0-1.0) |
| `embedding_vector` | TEXT | NULL | Cached embedding (JSON array) |
| `included_in_summary` | BOOLEAN | NOT NULL, DEFAULT TRUE | Whether article was used for summary |

**Indexes**:
- `idx_article_block`: (`block_id`, `position`) - Ordered article retrieval
- `idx_article_entry`: (`entry_id`) - Reverse lookup

**Validation Rules**:
- `block_id` must exist in `freshrss_digest_block`
- `entry_id` must exist in FreshRSS `entry` table
- `position` >= 0
- `relevance_score`: 0.0-1.0

**PHP Model** (`Models/DigestArticle.php`):
```php
declare(strict_types=1);

class DigestArticle {
    private int $id;
    private int $blockId;
    private int $entryId;
    private int $position;
    private float $relevanceScore;
    private ?array $embeddingVector;
    private bool $includedInSummary;

    private ?FreshRSS_Entry $entry = null;

    public function id(): int { return $this->id; }
    public function entryId(): int { return $this->entryId; }
    public function position(): int { return $this->position; }
    public function relevanceScore(): float { return $this->relevanceScore; }

    public function getEntry(): ?FreshRSS_Entry { return $this->entry; }
    public function setEntry(FreshRSS_Entry $entry): void { $this->entry = $entry; }
}
```

---

### 4. DigestProfile

**Purpose**: User-defined digest profiles with custom prompts and filters (v1.1 feature).

**Table**: `freshrss_digest_profile` (NOT created in v1.0)

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT/BIGINT | PRIMARY KEY AUTO_INCREMENT | Unique profile identifier |
| `username` | VARCHAR(39) | NOT NULL, INDEX | FreshRSS username |
| `name` | VARCHAR(100) | NOT NULL | Profile name (e.g., "Tech News", "Morning Brief") |
| `system_prompt` | TEXT | NOT NULL | Custom AI system prompt |
| `feed_filter` | TEXT | NULL | JSON array of feed IDs to include |
| `category_filter` | TEXT | NULL | JSON array of category IDs |
| `keyword_filter` | TEXT | NULL | JSON array of keywords to prioritize |
| `schedule` | VARCHAR(5) | NOT NULL, DEFAULT '06:00' | Generation time (HH:MM) |
| `is_active` | BOOLEAN | NOT NULL, DEFAULT TRUE | Enabled/disabled |
| `created_at` | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Creation time |

**Indexes**:
- `idx_profile_user`: (`username`, `is_active`) - Active profiles per user

**Validation Rules** (v1.1):
- `username` must exist
- `name` length: 3-100 characters
- `schedule` format: `HH:MM` (24-hour)
- `feed_filter`, `category_filter`, `keyword_filter`: Valid JSON arrays

**Note**: This table is designed but NOT implemented in v1.0. The v1.0 implementation uses a single default profile per user stored in `UserPreference`.

---

### 5. UserPreference

**Purpose**: Store user-specific digest preferences and configuration.

**Table**: `freshrss_user_preference`

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `username` | VARCHAR(39) | PRIMARY KEY | FreshRSS username |
| `provider` | VARCHAR(50) | NOT NULL, DEFAULT 'openai' | AI provider (`openai`, `anthropic`, `gemini`, `ollama`) |
| `model` | VARCHAR(100) | NOT NULL | AI model (e.g., `gpt-4o-mini`) |
| `api_key` | TEXT | NULL | Encrypted API key (AES-256) |
| `system_prompt` | TEXT | NOT NULL | AI system prompt template |
| `schedule` | VARCHAR(5) | NOT NULL, DEFAULT '06:00' | Daily generation time (HH:MM) |
| `auto_generate` | BOOLEAN | NOT NULL, DEFAULT TRUE | Enable automatic generation |
| `rss_delivery` | BOOLEAN | NOT NULL, DEFAULT TRUE | Deliver to RSS feed |
| `email_delivery` | BOOLEAN | NOT NULL, DEFAULT FALSE | Deliver via email |
| `daily_limit_eur` | DECIMAL(6,2) | NOT NULL, DEFAULT 1.00 | Daily spending limit |
| `token_limit` | INT | NOT NULL, DEFAULT 4000 | Max tokens per article |
| `max_articles` | INT | NOT NULL, DEFAULT 500 | Max articles to process |
| `duplicate_threshold` | FLOAT | NOT NULL, DEFAULT 0.7 | TF-IDF similarity threshold (0.0-1.0) |
| `language` | VARCHAR(5) | NOT NULL, DEFAULT 'en' | Digest language |
| `updated_at` | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Validation Rules**:
- `username` must exist in FreshRSS `user` table
- `provider`: One of `openai`, `anthropic`, `gemini`, `ollama`
- `schedule` format: `HH:MM` (00:00-23:59)
- `daily_limit_eur`: 0.10-100.00
- `token_limit`: 1000-10000
- `max_articles`: 10-1000
- `duplicate_threshold`: 0.0-1.0
- `language`: Valid ISO 639-1 code

**PHP Model** (`Models/UserPreference.php`):
```php
declare(strict_types=1);

class UserPreference {
    private string $username;
    private string $provider;
    private string $model;
    private ?string $apiKey;
    private string $systemPrompt;
    private string $schedule;
    private bool $autoGenerate;
    private bool $rssDelivery;
    private bool $emailDelivery;
    private float $dailyLimitEur;
    private int $tokenLimit;
    private int $maxArticles;
    private float $duplicateThreshold;
    private string $language;

    public function username(): string { return $this->username; }
    public function provider(): string { return $this->provider; }
    public function model(): string { return $this->model; }
    public function apiKey(): ?string { return $this->apiKey; }
    public function systemPrompt(): string { return $this->systemPrompt; }
    public function schedule(): string { return $this->schedule; }
    public function dailyLimitEur(): float { return $this->dailyLimitEur; }
    public function maxArticles(): int { return $this->maxArticles; }

    public function setProvider(string $provider): void {
        $allowed = ['openai', 'anthropic', 'gemini', 'ollama'];
        if (!in_array($provider, $allowed)) {
            throw new InvalidArgumentException('Invalid provider');
        }
        $this->provider = $provider;
    }

    public function setApiKey(?string $apiKey): void {
        // Encrypt before storing
        $this->apiKey = $apiKey ? $this->encrypt($apiKey) : null;
    }

    private function encrypt(string $value): string {
        $key = FreshRSS_Context::systemConf()->encryption_key;
        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt($value, 'AES-256-CBC', $key, 0, $iv);
        return base64_encode($iv . $encrypted);
    }

    public function getDecryptedApiKey(): ?string {
        if ($this->apiKey === null) {
            return null;
        }
        $key = FreshRSS_Context::systemConf()->encryption_key;
        $data = base64_decode($this->apiKey);
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
    }
}
```

---

### 6. CostTracker

**Purpose**: Track daily AI API spending per user for cost enforcement.

**Table**: `freshrss_cost_tracker`

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT/BIGINT | PRIMARY KEY AUTO_INCREMENT | Unique record identifier |
| `username` | VARCHAR(39) | NOT NULL, INDEX | FreshRSS username |
| `date` | DATE | NOT NULL | Tracking date (UTC) |
| `provider` | VARCHAR(50) | NOT NULL | AI provider used |
| `operation` | VARCHAR(50) | NOT NULL | Operation type (`completion`, `embedding`) |
| `tokens` | INT | NOT NULL | Tokens consumed |
| `cost_eur` | DECIMAL(10,6) | NOT NULL | Cost in euros |
| `created_at` | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Record time |

**Indexes**:
- `idx_cost_user_date`: (`username`, `date`) - Daily spending queries

**Validation Rules**:
- `username` must exist
- `date` format: `YYYY-MM-DD`
- `provider`: One of `openai`, `anthropic`, `gemini`, `ollama`
- `operation`: One of `completion`, `embedding`
- `tokens` > 0
- `cost_eur` >= 0.0

**PHP Model** (`Models/CostTracker.php`):
```php
declare(strict_types=1);

class CostTracker {
    private int $id;
    private string $username;
    private DateTime $date;
    private string $provider;
    private string $operation;
    private int $tokens;
    private float $costEur;
    private DateTime $createdAt;

    public function id(): int { return $this->id; }
    public function username(): string { return $this->username; }
    public function date(): DateTime { return $this->date; }
    public function tokens(): int { return $this->tokens; }
    public function costEur(): float { return $this->costEur; }
}
```

---

## Database Schema Files

### MySQL/MariaDB (`SQL/install.sql.mysql.php`)

```php
<?php
declare(strict_types=1);

$db = FreshRSS_Context::systemConf()->db;
$prefix = $db['prefix'];

return [
    // Digest table
    "CREATE TABLE IF NOT EXISTS `{$prefix}digest` (
        `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(39) NOT NULL,
        `generated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `date` DATE NOT NULL,
        `status` ENUM('pending', 'completed', 'failed') NOT NULL DEFAULT 'pending',
        `article_count` INT NOT NULL DEFAULT 0,
        `block_count` INT NOT NULL DEFAULT 0,
        `token_count` INT NOT NULL DEFAULT 0,
        `cost_eur` DECIMAL(10,6) NOT NULL DEFAULT 0.0,
        `provider` VARCHAR(50) NOT NULL,
        `model` VARCHAR(100) NOT NULL,
        `read_time_minutes` INT NOT NULL DEFAULT 5,
        `delivered_rss` BOOLEAN NOT NULL DEFAULT FALSE,
        `delivered_email` BOOLEAN NOT NULL DEFAULT FALSE,
        `email_sent_at` TIMESTAMP NULL,
        `rendered_html` TEXT NULL,
        INDEX `idx_digest_user_date` (`username`, `date`),
        INDEX `idx_digest_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // DigestBlock table
    "CREATE TABLE IF NOT EXISTS `{$prefix}digest_block` (
        `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
        `digest_id` BIGINT NOT NULL,
        `position` INT NOT NULL,
        `title` VARCHAR(255) NOT NULL,
        `summary` TEXT NOT NULL,
        `article_count` INT NOT NULL DEFAULT 0,
        `token_count` INT NOT NULL DEFAULT 0,
        `cost_eur` DECIMAL(10,6) NOT NULL DEFAULT 0.0,
        INDEX `idx_block_digest` (`digest_id`, `position`),
        FOREIGN KEY (`digest_id`) REFERENCES `{$prefix}digest`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // DigestArticle table
    "CREATE TABLE IF NOT EXISTS `{$prefix}digest_article` (
        `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
        `block_id` BIGINT NOT NULL,
        `entry_id` BIGINT NOT NULL,
        `position` INT NOT NULL,
        `relevance_score` FLOAT NOT NULL,
        `embedding_vector` TEXT NULL,
        `included_in_summary` BOOLEAN NOT NULL DEFAULT TRUE,
        INDEX `idx_article_block` (`block_id`, `position`),
        INDEX `idx_article_entry` (`entry_id`),
        FOREIGN KEY (`block_id`) REFERENCES `{$prefix}digest_block`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`entry_id`) REFERENCES `{$prefix}entry`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // UserPreference table
    "CREATE TABLE IF NOT EXISTS `{$prefix}user_preference` (
        `username` VARCHAR(39) PRIMARY KEY,
        `provider` VARCHAR(50) NOT NULL DEFAULT 'openai',
        `model` VARCHAR(100) NOT NULL,
        `api_key` TEXT NULL,
        `system_prompt` TEXT NOT NULL,
        `schedule` VARCHAR(5) NOT NULL DEFAULT '06:00',
        `auto_generate` BOOLEAN NOT NULL DEFAULT TRUE,
        `rss_delivery` BOOLEAN NOT NULL DEFAULT TRUE,
        `email_delivery` BOOLEAN NOT NULL DEFAULT FALSE,
        `daily_limit_eur` DECIMAL(6,2) NOT NULL DEFAULT 1.00,
        `token_limit` INT NOT NULL DEFAULT 4000,
        `max_articles` INT NOT NULL DEFAULT 500,
        `duplicate_threshold` FLOAT NOT NULL DEFAULT 0.7,
        `language` VARCHAR(5) NOT NULL DEFAULT 'en',
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // CostTracker table
    "CREATE TABLE IF NOT EXISTS `{$prefix}cost_tracker` (
        `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(39) NOT NULL,
        `date` DATE NOT NULL,
        `provider` VARCHAR(50) NOT NULL,
        `operation` VARCHAR(50) NOT NULL,
        `tokens` INT NOT NULL,
        `cost_eur` DECIMAL(10,6) NOT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_cost_user_date` (`username`, `date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];
```

### PostgreSQL (`SQL/install.sql.pgsql.php`)

```php
<?php
declare(strict_types=1);

$db = FreshRSS_Context::systemConf()->db;
$prefix = $db['prefix'];

return [
    "CREATE TABLE IF NOT EXISTS \"{$prefix}digest\" (
        \"id\" BIGSERIAL PRIMARY KEY,
        \"username\" VARCHAR(39) NOT NULL,
        \"generated_at\" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        \"date\" DATE NOT NULL,
        \"status\" VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (\"status\" IN ('pending', 'completed', 'failed')),
        \"article_count\" INT NOT NULL DEFAULT 0,
        \"block_count\" INT NOT NULL DEFAULT 0,
        \"token_count\" INT NOT NULL DEFAULT 0,
        \"cost_eur\" DECIMAL(10,6) NOT NULL DEFAULT 0.0,
        \"provider\" VARCHAR(50) NOT NULL,
        \"model\" VARCHAR(100) NOT NULL,
        \"read_time_minutes\" INT NOT NULL DEFAULT 5,
        \"delivered_rss\" BOOLEAN NOT NULL DEFAULT FALSE,
        \"delivered_email\" BOOLEAN NOT NULL DEFAULT FALSE,
        \"email_sent_at\" TIMESTAMP NULL,
        \"rendered_html\" TEXT NULL
    )",
    "CREATE INDEX IF NOT EXISTS idx_digest_user_date ON \"{$prefix}digest\" (\"username\", \"date\")",
    "CREATE INDEX IF NOT EXISTS idx_digest_status ON \"{$prefix}digest\" (\"status\")",

    // ... similar for other tables
];
```

### SQLite (`SQL/install.sql.sqlite.php`)

```php
<?php
declare(strict_types=1);

$db = FreshRSS_Context::systemConf()->db;
$prefix = $db['prefix'];

return [
    "CREATE TABLE IF NOT EXISTS `{$prefix}digest` (
        `id` INTEGER PRIMARY KEY AUTOINCREMENT,
        `username` TEXT NOT NULL,
        `generated_at` TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `date` TEXT NOT NULL,
        `status` TEXT NOT NULL DEFAULT 'pending' CHECK(status IN ('pending', 'completed', 'failed')),
        `article_count` INTEGER NOT NULL DEFAULT 0,
        `block_count` INTEGER NOT NULL DEFAULT 0,
        `token_count` INTEGER NOT NULL DEFAULT 0,
        `cost_eur` REAL NOT NULL DEFAULT 0.0,
        `provider` TEXT NOT NULL,
        `model` TEXT NOT NULL,
        `read_time_minutes` INTEGER NOT NULL DEFAULT 5,
        `delivered_rss` INTEGER NOT NULL DEFAULT 0,
        `delivered_email` INTEGER NOT NULL DEFAULT 0,
        `email_sent_at` TEXT NULL,
        `rendered_html` TEXT NULL
    )",
    "CREATE INDEX IF NOT EXISTS idx_digest_user_date ON `{$prefix}digest` (`username`, `date`)",

    // ... similar for other tables
];
```

---

## Relationships & Referential Integrity

### Foreign Key Cascades

1. **Digest → DigestBlock**: `ON DELETE CASCADE`
   - Deleting a digest removes all its blocks

2. **DigestBlock → DigestArticle**: `ON DELETE CASCADE`
   - Deleting a block removes all its article links

3. **DigestArticle → Entry**: `ON DELETE CASCADE`
   - Deleting a FreshRSS entry removes digest references

### Data Retention Policy

- **Digests**: Retain 90 days, auto-delete older records
- **Cost Tracker**: Retain 1 year for budgeting/analytics
- **User Preferences**: Persist indefinitely (until user deleted)

---

## DAO Pattern Implementation

Each entity has a base DAO with database-specific variants where needed.

**Example**: `DAOs/DigestDAO.php`
```php
declare(strict_types=1);

abstract class DigestDAO extends Minz_ModelPdo {
    abstract public function createDigest(Digest $digest): bool;
    abstract public function getDigestById(int $id): ?Digest;
    abstract public function getLatestDigestForUser(string $username): ?Digest;
    abstract public function listDigestsForUser(string $username, int $limit = 30): array;
    abstract public function deleteOldDigests(int $daysToKeep = 90): int;
    abstract public function updateStatus(int $id, string $status): bool;
    abstract public function saveRenderedHtml(int $id, string $html): bool;
}
```

---

## Validation Summary

| Entity | Critical Validations |
|--------|---------------------|
| Digest | username exists, date valid, status enum, counts >= 0 |
| DigestBlock | digest_id exists, title 10-255 chars, summary 50-2000 chars |
| DigestArticle | block_id exists, entry_id exists, relevance 0.0-1.0 |
| UserPreference | provider enum, schedule HH:MM, limits in range, language valid |
| CostTracker | username exists, date valid, operation enum, tokens > 0 |

---

## Migration Strategy

1. **v1.0 Initial Release**: Create all 5 tables (exclude `digest_profile`)
2. **v1.1 Multi-Profile**: Add `digest_profile` table, migrate `user_preference` data
3. **Future**: Add columns as needed (e.g., `user_preference.timezone`)

---

## Security Considerations

- **API Keys**: Encrypted using AES-256-CBC with system encryption key
- **User Isolation**: All queries filtered by `username`, never cross-user access
- **Cost Protection**: `daily_limit_eur` enforced before any AI API call
- **SQL Injection**: Parameterized queries via PDO in all DAOs
- **XSS Prevention**: `rendered_html` sanitized before storage, escaped on display
