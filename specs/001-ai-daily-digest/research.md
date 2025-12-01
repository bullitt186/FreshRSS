# Research: AI Daily Digest Extension

**Date**: 2025-12-01 | **Feature**: AI-Powered Daily News Digest
**Purpose**: Resolve NEEDS CLARIFICATION items and establish best practices for implementation

## Executive Summary

This research document resolves technical unknowns for implementing the AI Daily Digest extension. Key decisions:
- **AI Provider Integration**: Use native PHP HTTP clients (Guzzle) with JSON APIs - avoid heavy SDKs
- **TF-IDF Implementation**: Custom lightweight implementation - avoid ml-php dependency
- **Duplicate Detection**: Hybrid keyword similarity (TF-IDF) + selective embeddings for ambiguous cases
- **Email Delivery**: Leverage existing FreshRSS PHPMailer instance
- **Background Jobs**: Integrate with FreshRSS actualize_script via `FreshrssUserMaintenance` hook
- **Cost Control**: Track per-user daily spending with configurable limits, block generation at threshold

## 1. AI Provider Integration Patterns

### Decision: Lightweight HTTP Client Approach

**Rationale**: FreshRSS is a minimalist project. Official AI SDKs add bloat (OpenAI SDK is 50+ files, 2MB). We only need basic API calls (chat completion, embeddings).

**Implementation**:
```php
use GuzzleHttp\Client;

class OpenAIProvider implements AIProviderInterface {
    private Client $client;
    private string $apiKey;

    public function summarize(array $articles, string $prompt): string {
        $response = $this->client->post('https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'model' => 'gpt-4o-mini',
                'messages' => [
                    ['role' => 'system', 'content' => $prompt],
                    ['role' => 'user', 'content' => $this->formatArticles($articles)],
                ],
                'temperature' => 0.7,
            ],
        ]);

        $data = json_decode($response->getBody(), true);
        return $data['choices'][0]['message']['content'];
    }

    public function embed(string $text): array {
        $response = $this->client->post('https://api.openai.com/v1/embeddings', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'model' => 'text-embedding-3-small',
                'input' => $text,
            ],
        ]);

        $data = json_decode($response->getBody(), true);
        return $data['data'][0]['embedding'];
    }
}
```

**Alternatives Considered**:
- **OpenAI PHP SDK** (`openai-php/client`): Rejected due to bloat (2MB, 50+ files) for simple API calls
- **Orhanerday/OpenAI**: Rejected due to lack of typing, unmaintained (last update 2023)
- **Anthropic PHP SDK** (official): Not yet available as of 2024, would need HTTP anyway

**Best Practices**:
- Store API keys encrypted in user config: `$this->setUserConfigurationValue('openai_api_key', $key)`
- Use Guzzle HTTP exceptions for error handling: `try/catch RequestException`
- Log token counts for cost tracking: `$data['usage']['total_tokens']`
- Mask API keys in logs: `Minz_Log::debug('OpenAI call: ' . substr($key, 0, 10) . '...')`

## 2. TF-IDF Implementation for Duplicate Detection

### Decision: Custom Lightweight Implementation

**Rationale**: Existing PHP ML libraries (php-ml, rubix-ml) are overkill for simple TF-IDF. We only need keyword similarity scoring, not full ML pipelines. Custom implementation: ~100 lines, zero dependencies.

**Implementation**:
```php
class DuplicateDetector {
    /**
     * Compute TF-IDF similarity between two articles
     * Returns 0.0-1.0 (1.0 = identical keywords)
     */
    public function computeSimilarity(FreshRSS_Entry $article1, FreshRSS_Entry $article2): float {
        $text1 = $this->extractKeywords($article1->title() . ' ' . $article1->content());
        $text2 = $this->extractKeywords($article2->title() . ' ' . $article2->content());

        $vector1 = $this->computeTfIdf($text1, [$text1, $text2]);
        $vector2 = $this->computeTfIdf($text2, [$text1, $text2]);

        return $this->cosineSimilarity($vector1, $vector2);
    }

    private function extractKeywords(string $text): array {
        // Lowercase, remove HTML, tokenize
        $text = strip_tags(strtolower($text));
        $words = preg_split('/\s+/', $text);

        // Remove stopwords (common words: the, a, is, etc.)
        $stopwords = ['the', 'a', 'an', 'is', 'was', 'are', 'in', 'on', 'at', 'to', 'for'];
        $words = array_diff($words, $stopwords);

        // Stem words (simple: remove common suffixes)
        $words = array_map(fn($w) => preg_replace('/ing$|ed$|s$/', '', $w), $words);

        return array_filter($words, fn($w) => strlen($w) > 2);
    }

    private function computeTfIdf(array $doc, array $corpus): array {
        $tf = array_count_values($doc);
        $docCount = count($corpus);

        $tfidf = [];
        foreach ($tf as $word => $count) {
            $tf_score = $count / count($doc);
            $df = count(array_filter($corpus, fn($d) => in_array($word, $d)));
            $idf_score = log($docCount / max($df, 1));
            $tfidf[$word] = $tf_score * $idf_score;
        }

        return $tfidf;
    }

    private function cosineSimilarity(array $vec1, array $vec2): float {
        $allKeys = array_unique(array_merge(array_keys($vec1), array_keys($vec2)));

        $dotProduct = 0;
        $mag1 = 0;
        $mag2 = 0;

        foreach ($allKeys as $key) {
            $v1 = $vec1[$key] ?? 0;
            $v2 = $vec2[$key] ?? 0;
            $dotProduct += $v1 * $v2;
            $mag1 += $v1 * $v1;
            $mag2 += $v2 * $v2;
        }

        return $dotProduct / (sqrt($mag1) * sqrt($mag2) + 0.0001);
    }
}
```

**Hybrid Approach** (spec requirement):
1. **First pass**: TF-IDF keyword similarity (fast, €0 cost)
   - Threshold: >0.7 similarity = duplicate (skip)
   - 0.5-0.7 = ambiguous (send to embeddings)
   - <0.5 = unique (include)
2. **Second pass**: Embedding similarity for ambiguous cases (slow, costs tokens)
   - Use AI provider's embedding API (OpenAI: text-embedding-3-small, ~$0.0001/1k tokens)
   - Threshold: >0.9 cosine similarity = duplicate

**Alternatives Considered**:
- **php-ml** (kambo/ml): Rejected - 3MB library, many unused features, poor documentation
- **Rubix ML**: Rejected - 10MB, enterprise-grade overkill, complex API
- **Simhash** (Locality Sensitive Hashing): Rejected - less accurate than TF-IDF for short text

**Best Practices**:
- Cache TF-IDF vectors per article to avoid recomputation: Store in `digest_article` table
- Use stopword lists for user's language: Load from `i18n/<lang>/stopwords.txt`
- Batch embedding calls: Process 10 ambiguous articles at once to reduce API overhead

## 3. Email Delivery with PHPMailer

### Decision: Use FreshRSS's Built-in PHPMailer

**Rationale**: FreshRSS already includes PHPMailer for email notifications (user registration, password reset). No need for additional SMTP libraries.

**Implementation**:
```php
use FreshRSS_Context;
use FreshRSS_UserMailer; // Extends PHPMailer

class EmailService {
    public function sendDigest(Digest $digest, string $userEmail): bool {
        $mailer = new FreshRSS_UserMailer();

        // Configure SMTP from FreshRSS system config
        $systemConf = FreshRSS_Context::systemConf();
        $mailer->isSMTP();
        $mailer->Host = $systemConf->smtp_host;
        $mailer->Port = $systemConf->smtp_port;
        $mailer->SMTPAuth = !empty($systemConf->smtp_username);
        $mailer->Username = $systemConf->smtp_username;
        $mailer->Password = $systemConf->smtp_password;

        // Email content
        $mailer->setFrom($systemConf->email_from, 'FreshRSS AI Digest');
        $mailer->addAddress($userEmail);
        $mailer->isHTML(true);
        $mailer->Subject = 'Your Daily News Digest - ' . $digest->date();
        $mailer->Body = $this->renderEmailTemplate($digest);
        $mailer->AltBody = $this->renderPlainTextDigest($digest);

        try {
            return $mailer->send();
        } catch (\Exception $e) {
            Minz_Log::error('Email delivery failed: ' . $e->getMessage());
            return false;
        }
    }

    private function renderEmailTemplate(Digest $digest): string {
        $view = new FreshRSS_View();
        $view->digest = $digest;
        $view->blocks = $digest->getBlocks();
        return $view->renderToString('email-template.phtml');
    }
}
```

**Email Template Design**:
- HTML template: Responsive design, inline CSS for email client compatibility
- Plain text fallback: Structured markdown-style text for non-HTML clients
- CTA buttons: "Read Full Article" links to original sources
- Unsubscribe link: Toggle `email_delivery` preference

**Alternatives Considered**:
- **SendGrid API**: Rejected - external dependency, requires API key, costs money
- **Mailgun API**: Rejected - same issues as SendGrid
- **Direct SMTP**: Already available via PHPMailer, no need for raw socket implementation

**Best Practices**:
- Test SMTP config before sending: `$mailer->smtpConnect()`
- Queue failed emails for retry: Store in `digest` table with `email_status` column
- Respect user email preferences: Check `user_config['email_digest_enabled']`
- Include digest stats in email: "5 topics, 23 articles, 5 min read"

## 4. Background Job Scheduling in FreshRSS

### Decision: FreshrssUserMaintenance Hook + Actualize Script

**Rationale**: FreshRSS already has a cron job system (`actualize_script.php`) that runs maintenance tasks per-user. Extensions can hook into this via `FreshrssUserMaintenance`.

**Implementation**:
```php
// In extension.php
public function init(): void {
    parent::init();
    $this->registerHook(Minz_HookType::FreshrssUserMaintenance, [$this, 'generateDailyDigest']);
}

public function generateDailyDigest(): void {
    $prefs = $this->getUserConfigurationValue('preferences', []);

    // Check if digest generation is due
    $lastGenerated = $this->getUserConfigurationValue('last_digest_date');
    $schedule = $prefs['schedule'] ?? '06:00'; // Default 6am

    if ($this->shouldGenerateDigest($lastGenerated, $schedule)) {
        $generator = new DigestGenerator();

        try {
            $digest = $generator->generate(FreshRSS_Context::userConf());

            // Update last generated timestamp
            $this->setUserConfigurationValue('last_digest_date', date('Y-m-d'));

            Minz_Log::debug('Digest generated: ' . $digest->id());
        } catch (\Exception $e) {
            Minz_Log::error('Digest generation failed: ' . $e->getMessage());
        }
    }
}

private function shouldGenerateDigest(?string $lastDate, string $schedule): bool {
    if (empty($lastDate)) {
        return true; // First run
    }

    $lastDateTime = new DateTime($lastDate);
    $now = new DateTime();

    // Check if it's a new day and past scheduled time
    if ($lastDateTime->format('Y-m-d') === $now->format('Y-m-d')) {
        return false; // Already generated today
    }

    $scheduledTime = DateTime::createFromFormat('H:i', $schedule);
    return $now >= $scheduledTime;
}
```

**Cron Configuration**:
```bash
# Run every hour (FreshRSS default cron)
0 * * * * php /var/www/FreshRSS/app/actualize_script.php > /tmp/FreshRSS.log 2>&1
```

**Alternatives Considered**:
- **Custom cron job**: Rejected - requires admin setup, breaks FreshRSS multi-user architecture
- **External job queue** (Redis/Beanstalkd): Rejected - adds infrastructure dependency
- **PHP async** (ReactPHP/Amp): Rejected - requires long-running PHP process, not compatible with shared hosting

**Best Practices**:
- Keep generation time <3 minutes: Timeout issues on shared hosting
- Use try/catch for robustness: One user's failure shouldn't break other users
- Log execution time: `Minz_Log::debug('Digest generation took ' . $elapsed . 's')`
- Respect user timezone: Store schedule in user's local time

## 5. Cost Tracking and Enforcement

### Decision: Per-User Daily Spending Limits with Database Tracking

**Rationale**: AI APIs charge per token. Users need protection from runaway costs (e.g., 10k articles/day bug). Store daily token counts and costs in database, enforce limits before API calls.

**Implementation**:
```php
class CostTracker {
    private CostTrackerDAO $dao;
    private float $dailyLimit; // Euros

    public function checkAndRecordUsage(string $provider, string $operation, int $tokens): bool {
        $today = date('Y-m-d');
        $username = FreshRSS_Context::currentUser();

        // Get today's spending
        $todaySpending = $this->dao->getTodaySpending($username, $today);

        // Calculate cost for this operation
        $cost = $this->calculateCost($provider, $operation, $tokens);

        // Check limit
        if (($todaySpending + $cost) > $this->dailyLimit) {
            Minz_Log::warning("Cost limit exceeded for $username: " . ($todaySpending + $cost) . " > $this->dailyLimit");
            return false; // Block operation
        }

        // Record usage
        $this->dao->recordUsage($username, $today, $provider, $operation, $tokens, $cost);

        return true;
    }

    private function calculateCost(string $provider, string $operation, int $tokens): float {
        // Costs as of Dec 2024 (per 1M tokens)
        $rates = [
            'openai' => [
                'completion' => 0.15, // GPT-4o-mini input
                'embedding' => 0.02,  // text-embedding-3-small
            ],
            'anthropic' => [
                'completion' => 3.00, // Claude 3.5 Sonnet input
            ],
            'gemini' => [
                'completion' => 0.075, // Gemini 2.0 Flash input
                'embedding' => 0.0,    // Free embeddings
            ],
            'ollama' => [
                'completion' => 0.0,   // Local, free
                'embedding' => 0.0,
            ],
        ];

        $ratePerMillion = $rates[$provider][$operation] ?? 0;
        return ($tokens / 1_000_000) * $ratePerMillion;
    }

    public function getTodayStats(string $username): array {
        $today = date('Y-m-d');
        return $this->dao->getTodayStats($username, $today);
    }
}
```

**Database Schema** (`cost_tracker` table):
```sql
CREATE TABLE IF NOT EXISTS `freshrss_cost_tracker` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(39) NOT NULL,
    `date` DATE NOT NULL,
    `provider` VARCHAR(50) NOT NULL,
    `operation` VARCHAR(50) NOT NULL, -- 'completion' or 'embedding'
    `tokens` INT NOT NULL,
    `cost_eur` DECIMAL(10, 6) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `user_date_idx` (`username`, `date`)
);
```

**UI Integration**:
- Show daily spending in dashboard: "Today: €0.23 / €1.00 (23%)"
- Warn at 80% threshold: Yellow banner in configuration page
- Block at 100%: Red error message, disable auto-generation
- Reset counter daily at midnight (UTC or user timezone)

**Alternatives Considered**:
- **Token-only limits**: Rejected - users care about cost, not tokens
- **Monthly limits**: Rejected - daily limits prevent single-day runaway costs
- **No limits**: Rejected - users could accidentally spend €100s on misconfigured prompts

**Best Practices**:
- Update pricing regularly: Store rates in config, not hardcoded
- Support custom limits: Per-user override in configuration
- Provide cost estimates: "This digest will cost ~€0.15" before generation
- Log all API calls: Token count, cost, timestamp for debugging

## 6. Embedding API Strategies for Duplicate Detection

### Decision: Provider-Specific Embedding Models

**Rationale**: Each AI provider offers embedding APIs with different pricing/performance. Use provider's native embedding model for consistency.

**Provider Comparison**:

| Provider | Model | Dimensions | Cost (per 1M tokens) | Performance |
|----------|-------|------------|---------------------|-------------|
| OpenAI | text-embedding-3-small | 1536 | $0.02 | Best quality |
| OpenAI | text-embedding-3-large | 3072 | $0.13 | Overkill for duplicates |
| Anthropic | None | N/A | N/A | No embedding API |
| Google | text-embedding-004 | 768 | Free | Good quality, free |
| Ollama | nomic-embed-text | 768 | Free | Local, no API cost |

**Recommended Strategy**:
- **OpenAI users**: Use `text-embedding-3-small` (1536 dims, $0.02/1M tokens)
- **Gemini users**: Use `text-embedding-004` (768 dims, free)
- **Anthropic users**: Fallback to OpenAI embeddings (no native support)
- **Ollama users**: Use `nomic-embed-text` (local, free)

**Implementation**:
```php
interface AIProviderInterface {
    public function summarize(array $articles, string $prompt): string;
    public function embed(string $text): array;
    public function getCost(int $tokens, string $operation): float;
    public function supportsEmbeddings(): bool;
}

class AnthropicProvider implements AIProviderInterface {
    public function supportsEmbeddings(): bool {
        return false; // No embedding API
    }

    public function embed(string $text): array {
        // Fallback to OpenAI for Anthropic users
        $openaiProvider = new OpenAIProvider($this->fallbackApiKey);
        return $openaiProvider->embed($text);
    }
}
```

**Optimization**:
- Cache embeddings per article: Store in `digest_article` table as JSON
- Batch API calls: Process 10 articles per request (OpenAI supports batching)
- Prune old embeddings: Delete after 90 days (digest retention period)

## 7. FreshRSS Hook Integration Patterns

### Decision: Minimal Hook Usage for Extension Isolation

**Required Hooks**:
1. **FreshrssUserMaintenance**: Background digest generation during cron runs
2. **MenuConfigurationEntry**: Add "AI Digest" link to configuration menu
3. **ApiMisc**: Expose `/api/misc.php/AIDigest` for JSON API access
4. **JsVars**: Inject digest data into JavaScript for dashboard widgets

**Implementation Example**:
```php
public function init(): void {
    parent::init();

    // Background job
    $this->registerHook(Minz_HookType::FreshrssUserMaintenance, [$this, 'generateDailyDigest']);

    // UI integration
    $this->registerHook(Minz_HookType::MenuConfigurationEntry, [$this, 'addConfigMenu']);
    $this->registerHook(Minz_HookType::JsVars, [$this, 'addJsVars']);

    // API endpoint
    $this->registerHook(Minz_HookType::ApiMisc, [$this, 'handleApiRequest']);

    // Load assets
    Minz_View::appendScript($this->getFileUrl('script.js'));
    Minz_View::appendStyle($this->getFileUrl('style.css'));
}

public function addConfigMenu(): string {
    $url = _url('extension', 'configure', 'e', urlencode($this->getName()));
    return '<li><a href="' . $url . '">AI Digest</a></li>';
}

public function addJsVars(array $vars): array {
    $vars['aiDigest'] = [
        'latestDigestId' => $this->getLatestDigestId(),
        'todaySpending' => $this->getCostTracker()->getTodayStats()['total_cost'],
        'dailyLimit' => $this->getUserConfigurationValue('daily_limit', 1.0),
    ];
    return $vars;
}

public function handleApiRequest(): void {
    $action = Minz_Request::paramString('action');

    switch ($action) {
        case 'getLatest':
            $this->apiGetLatest();
            break;
        case 'generate':
            $this->apiGenerate();
            break;
        case 'listDigests':
            $this->apiListDigests();
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Unknown action']);
    }

    exit();
}
```

**Best Practices**:
- Keep hooks lightweight: Move logic to Services
- Use dependency injection: Pass DAOs to Services
- Log hook execution: `Minz_Log::debug('Hook FreshrssUserMaintenance executed')`
- Respect FreshRSS context: Always use `FreshRSS_Context::currentUser()`

## 8. Performance Optimization Strategies

### Decision: Async Processing + Caching + Batching

**Performance Targets** (from spec):
- Digest generation: <3 minutes for 500 articles
- API response: <200ms for `getLatest` endpoint
- Memory: <256MB per digest generation

**Optimization Techniques**:

1. **Lazy Loading**: Fetch articles in batches of 100
```php
public function fetchUnreadArticles(int $limit = 500): Generator {
    $offset = 0;
    $batchSize = 100;

    while ($offset < $limit) {
        $entries = $this->entryDAO->listWhere('a', 0, $batchSize, $offset, FreshRSS_Entry::STATE_NOT_READ);
        yield $entries;
        $offset += $batchSize;
    }
}
```

2. **Concurrent API Calls**: Use Guzzle's async requests for parallel summarization
```php
use GuzzleHttp\Promise;

public function summarizeBlocks(array $blocks): array {
    $promises = [];

    foreach ($blocks as $key => $block) {
        $promises[$key] = $this->client->postAsync($this->apiUrl, [
            'json' => $this->buildRequest($block),
        ]);
    }

    $responses = Promise\unwrap($promises);
    return array_map(fn($r) => json_decode($r->getBody(), true), $responses);
}
```

3. **Database Indexing**: Optimize DAO queries
```sql
CREATE INDEX idx_digest_user_date ON freshrss_digest(username, generated_at);
CREATE INDEX idx_cost_user_date ON freshrss_cost_tracker(username, date);
```

4. **Caching**: Store expensive computations
```php
// Cache TF-IDF vectors per article
$this->digestArticleDAO->saveTfIdfVector($articleId, $vector);

// Cache digest HTML for API responses
$this->digestDAO->saveRenderedHtml($digestId, $html);
```

5. **Memory Management**: Unset large variables after use
```php
unset($articles); // Free memory after processing
gc_collect_cycles(); // Force garbage collection
```

## Summary of Key Decisions

| Topic | Decision | Rationale |
|-------|----------|-----------|
| AI Provider Integration | Guzzle HTTP + JSON APIs | Minimal dependencies, no SDK bloat |
| TF-IDF Implementation | Custom lightweight (100 lines) | Avoid ml-php 3MB dependency |
| Duplicate Detection | Hybrid (TF-IDF + embeddings) | Balance cost vs accuracy |
| Email Delivery | FreshRSS PHPMailer | Already available, no new deps |
| Background Jobs | FreshrssUserMaintenance hook | Native FreshRSS integration |
| Cost Control | Per-user daily limits (€1 default) | Prevent runaway costs |
| Embeddings | Provider-specific models | Use native APIs, free when possible |
| Performance | Lazy loading + batching + caching | Meet <3min, <256MB targets |

## Next Steps (Phase 1)

1. Create `data-model.md` with detailed entity schemas
2. Generate API contracts in `contracts/` directory
3. Write developer quickstart guide
4. Update agent context with new technologies
