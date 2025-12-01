# Quick Start: AI Daily Digest Extension

**Development Setup Guide** | **Estimated Time**: 30 minutes

This guide helps developers install, configure, and test the AI Daily Digest extension for FreshRSS.

---

## Prerequisites

- **FreshRSS**: Version 1.27.0+ installed and running
- **PHP**: 8.1+ with extensions: `openssl`, `pdo`, `curl`, `json`
- **Database**: PostgreSQL 10+, MariaDB 10.6+, MySQL 8.0+, or SQLite 3
- **AI Provider Account**: One of:
  - OpenAI API key (https://platform.openai.com/api-keys)
  - Anthropic API key (https://console.anthropic.com/)
  - Google Gemini API key (https://ai.google.dev/)
  - Ollama running locally (http://localhost:11434)
- **Composer**: For dependency management
- **Git**: For extension installation

---

## Installation

### Option 1: Development Installation (Recommended)

```bash
# Clone extension into FreshRSS extensions directory
cd /var/www/FreshRSS/extensions/
git clone https://github.com/FreshRSS/xExtension-AIDigest.git

# Install dependencies
cd xExtension-AIDigest
composer install

# Set permissions
chmod -R 755 .
chown -R www-data:www-data .

# Verify PHPStan compliance
composer run phpstan

# Run tests
composer run test
```

### Option 2: Docker Development

```bash
# From FreshRSS root
make start extensions="$(pwd)/../xExtension-AIDigest"

# Access FreshRSS at http://localhost:8080
```

### Option 3: Production Installation

```bash
# Download latest release
cd /var/www/FreshRSS/extensions/
wget https://github.com/FreshRSS/xExtension-AIDigest/releases/latest/download/xExtension-AIDigest.zip
unzip xExtension-AIDigest.zip
rm xExtension-AIDigest.zip

# Install composer dependencies (production only)
cd xExtension-AIDigest
composer install --no-dev --optimize-autoloader

# Set permissions
chmod -R 755 .
chown -R www-data:www-data .
```

---

## Enable Extension

1. **Login to FreshRSS** as admin or user
2. **Navigate to**: Configuration → Extensions
3. **Find**: "AI Daily Digest" in extension list
4. **Click**: "Enable" button
5. **Verify**: Database tables created successfully

**Expected Tables** (check your database):
```sql
freshrss_digest
freshrss_digest_block
freshrss_digest_article
freshrss_user_preference
freshrss_cost_tracker
```

---

## Configure Extension

### Step 1: Choose AI Provider

Navigate to: **Configuration → AI Digest**

**Option A: OpenAI** (Recommended for beginners)
```
Provider: OpenAI
Model: gpt-4o-mini
API Key: sk-proj-...your-key...
Embedding Model: text-embedding-3-small
```

**Cost**: ~$0.20/day for 100 articles

**Option B: Anthropic**
```
Provider: Anthropic
Model: claude-3-5-sonnet-20241022
API Key: sk-ant-...your-key...
```

**Cost**: ~$0.50/day for 100 articles (more expensive, higher quality)

**Option C: Google Gemini** (Free tier available)
```
Provider: Gemini
Model: gemini-2.0-flash-exp
API Key: AIza...your-key...
```

**Cost**: Free for up to 1500 requests/day

**Option D: Ollama** (Local, privacy-focused)
```
Provider: Ollama
Model: llama3.2:latest
Ollama URL: http://localhost:11434
```

**Cost**: Free (local compute)

### Step 2: Set Preferences

```
Schedule: 06:00 (Daily generation at 6am)
Auto-generate: ✓ Enabled
RSS Delivery: ✓ Enabled
Email Delivery: ☐ Disabled (enable if SMTP configured)

Daily Limit: €1.00 (safety limit)
Token Limit: 4000 (per article)
Max Articles: 500 (per digest)
Duplicate Threshold: 0.7 (TF-IDF similarity)
Language: en (English)
```

### Step 3: Customize System Prompt (Optional)

Default prompt:
```
You are a helpful news summarization assistant. Given a collection of news articles on a similar topic, create a concise 200-300 word summary that:
1. Identifies the main story or theme
2. Highlights key facts and developments
3. Presents multiple perspectives when available
4. Uses clear, neutral language
5. Maintains journalistic accuracy

Focus on what readers need to know without unnecessary details.
```

**Customization tips**:
- Add domain expertise: "You are a tech industry analyst..."
- Change tone: "Write in a casual, conversational style..."
- Adjust length: "Create a 100-150 word summary..." (saves tokens/cost)
- Focus topics: "Prioritize AI and machine learning news..."

### Step 4: Save Configuration

Click **"Save Settings"** button. Verify success message appears.

---

## First Digest Generation

### Manual Generation (Testing)

1. **Navigate to**: Configuration → AI Digest
2. **Click**: "Generate Digest Now" button
3. **Wait**: 1-3 minutes for completion (progress indicator shown)
4. **Check**: Dashboard for new digest

**Troubleshooting**:
- **Error**: "API key invalid" → Verify API key in configuration
- **Error**: "Daily limit reached" → Check Cost Stats, increase limit if needed
- **Error**: "No unread articles" → Mark some articles as unread
- **Timeout**: Reduce `max_articles` to 100 for faster generation

### Automatic Generation (Cron)

**Set up FreshRSS cron job** (if not already configured):

```bash
# Add to crontab (every hour)
0 * * * * php /var/www/FreshRSS/app/actualize_script.php > /tmp/FreshRSS.log 2>&1

# Or use systemd timer (recommended)
sudo systemctl enable --now freshrss-actualize.timer
```

**Verify automatic generation**:
- Set schedule to current time + 5 minutes
- Wait for cron execution
- Check digest dashboard for new entry

**Check logs**:
```bash
# User-specific log
tail -f /var/www/FreshRSS/data/users/alice/log.txt

# System log
tail -f /var/www/FreshRSS/data/users/_/log.txt
```

---

## Access Your Digest

### Method 1: Web Dashboard

1. **Navigate to**: FreshRSS home
2. **Look for**: "AI Digest" widget (right sidebar)
3. **Click**: Digest title to view full page

### Method 2: RSS Feed

**Get your feed URL**:
1. Configuration → AI Digest → **"Get RSS Feed URL"** button
2. Copy URL: `https://your-freshrss.com/p/api/digests/feed.xml?user=alice&token=abc123`

**Subscribe in RSS reader**:
- Paste URL into any RSS reader (Feedly, Inoreader, NetNewsWire, etc.)
- Digests appear as new items daily

### Method 3: Email Delivery (Optional)

**Prerequisites**:
- FreshRSS SMTP configured (Configuration → System → Email)

**Enable email delivery**:
1. Configuration → AI Digest
2. **Check**: "Email Delivery" checkbox
3. **Save settings**

**Test email**:
- Generate digest manually
- Check your inbox (may take 1-2 minutes)
- Check spam folder if not received

### Method 4: JSON API

**Endpoint**: `/api/misc.php/AIDigest`

**Get latest digest**:
```bash
curl -H "Authorization: Bearer YOUR_API_TOKEN" \
     https://your-freshrss.com/api/misc.php/AIDigest?action=getLatest
```

**Response**:
```json
{
  "id": 123,
  "date": "2025-12-01",
  "status": "completed",
  "articleCount": 47,
  "blockCount": 5,
  "readTimeMinutes": 5,
  "blocks": [
    {
      "title": "Technology: Apple Vision Pro Launch",
      "summary": "Apple has officially launched...",
      "articles": [...]
    }
  ]
}
```

**See** `contracts/openapi-digest-api.yaml` for full API documentation.

---

## Verify Everything Works

### Checklist

- [ ] Extension enabled in FreshRSS
- [ ] Database tables created
- [ ] API key configured and validated
- [ ] Preferences saved
- [ ] Manual digest generated successfully
- [ ] Digest visible in dashboard
- [ ] RSS feed accessible
- [ ] Cron job scheduled (for automatic generation)
- [ ] Cost tracking showing accurate spending
- [ ] No errors in logs

### Test Cost Controls

1. **Set low daily limit**: €0.10
2. **Generate digest**: Should work
3. **Generate again immediately**: Should fail with "Daily limit reached" error
4. **Check Cost Stats**: Should show ~€0.10 spent

**Reset for tomorrow**:
- Cost limits reset at midnight UTC
- Or manually reset in database: `DELETE FROM freshrss_cost_tracker WHERE date = CURDATE()`

---

## Development Workflow

### Running Tests

```bash
# All tests
composer run test

# Contract tests (AI provider interface)
vendor/bin/phpunit tests/contract/

# Integration tests (full pipeline)
vendor/bin/phpunit tests/integration/

# Unit tests
vendor/bin/phpunit tests/unit/

# With coverage report
composer run test -- --coverage-html coverage/
```

### Code Quality

```bash
# PHPStan (level 10)
composer run phpstan

# PHP CS Fixer (PSR-12)
composer run cs-fix

# Check before commit
composer run check
```

### Debugging

**Enable debug logging**:
```php
// In FreshRSS data/config.php
return [
    'environment' => 'development',
    'disable_update' => true,
];
```

**Check logs**:
```bash
# Extension-specific logs
grep "AI Digest" /var/www/FreshRSS/data/users/alice/log.txt

# API calls (with token counts)
grep "OpenAI" /var/www/FreshRSS/data/users/alice/log.txt

# Errors only
grep "ERROR" /var/www/FreshRSS/data/users/alice/log.txt
```

**Test with mock AI provider**:
```php
// In tests/
$mockProvider = new MockAIProvider();
$mockProvider->setSummarizeResponse('Test summary', 100, 0.01);

$generator = new DigestGenerator($mockProvider);
$digest = $generator->generate($userConf);
```

---

## Common Issues

### "API key invalid"

**Cause**: Incorrect or expired API key

**Solution**:
1. Generate new API key from provider dashboard
2. Copy full key (starts with `sk-` for OpenAI)
3. Paste into configuration (no extra spaces)
4. Save and retry

### "No unread articles"

**Cause**: All articles already read or no feeds configured

**Solution**:
1. Add RSS feeds to FreshRSS
2. Refresh feeds (Actualize)
3. Mark articles as unread if needed
4. Retry digest generation

### "Daily limit reached"

**Cause**: Cost limit exceeded for today

**Solution**:
1. Wait until tomorrow (resets at midnight UTC)
2. Or increase daily limit in configuration
3. Or manually reset: `DELETE FROM freshrss_cost_tracker WHERE date = CURDATE()`

### "Digest generation timeout"

**Cause**: Too many articles or slow AI API

**Solution**:
1. Reduce `max_articles` to 100
2. Reduce `token_limit` to 2000
3. Increase PHP `max_execution_time` to 300 seconds
4. Use faster model (gpt-4o-mini instead of gpt-4o)

### "Database error: Table doesn't exist"

**Cause**: Extension not installed properly

**Solution**:
1. Disable extension
2. Re-enable extension (runs install() hook)
3. Check database for tables
4. Or manually run SQL from `SQL/install.sql.mysql.php`

---

## Performance Optimization

### For Large Feeds (1000+ articles/day)

```
max_articles: 200 (process fewer articles)
token_limit: 2000 (shorter summaries)
duplicate_threshold: 0.8 (more aggressive deduplication)
```

### For Cost Savings

```
provider: ollama (free local model)
OR
provider: gemini (free tier)
OR
model: gpt-4o-mini (cheapest OpenAI model)
token_limit: 2000 (reduce tokens)
```

### For Quality

```
provider: anthropic
model: claude-3-5-sonnet-20241022
token_limit: 6000 (longer, detailed summaries)
daily_limit: 5.00 (higher budget)
```

---

## Next Steps

1. **Read Full Spec**: `specs/001-ai-daily-digest/spec.md`
2. **Review Data Model**: `specs/001-ai-daily-digest/data-model.md`
3. **Study API Contracts**: `specs/001-ai-daily-digest/contracts/`
4. **Contribute**: https://github.com/FreshRSS/xExtension-AIDigest/blob/main/CONTRIBUTING.md

---

## Support

- **Documentation**: https://freshrss.github.io/FreshRSS/
- **Issues**: https://github.com/FreshRSS/xExtension-AIDigest/issues
- **Discussions**: https://github.com/FreshRSS/FreshRSS/discussions
- **Matrix Chat**: #FreshRSS:matrix.org

---

**Happy digesting! 🤖📰**
