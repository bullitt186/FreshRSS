# FreshRSS Extension Development Guide

## Project Overview

FreshRSS is a self-hosted RSS feed aggregator with a powerful extension system. This guide focuses on **extension development** - creating custom functionality without modifying the core codebase.

**Why Extensions?**
- No core code modifications needed
- No fork required
- Can be shared independently
- User or system-wide scope
- Access to 30+ hook points

## Extension Architecture

### Directory Structure
```
extensions/xExtension-MyName/  # User extensions (prefix with 'x')
├── extension.php              # Main class (required)
├── metadata.json              # Extension metadata (required)
├── configure.phtml            # Configuration UI (optional)
├── static/                    # CSS/JS files (optional)
│   ├── style.css
│   └── script.js
├── Controllers/               # Custom controllers (optional)
├── i18n/                      # Translations (optional)
├── layout/                    # Custom layouts (optional)
└── views/                     # Custom views (optional)

lib/core-extensions/           # Bundled system extensions
├── UserCSS/                   # Example: user CSS customization
└── UserJS/                    # Example: user JS customization
```

### Naming Conventions
- **Directory**: `xExtension-HelloWorld` (prefix with `x`)
- **Class**: `HelloWorldExtension` (entrypoint + "Extension" suffix)
- **Entrypoint**: `HelloWorld` (in metadata.json)

## Quick Start

### 1. Create Extension Structure
```bash
mkdir -p extensions/xExtension-HelloWorld
cd extensions/xExtension-HelloWorld
```

### 2. Create metadata.json (Required)
```json
{
  "name": "Hello World",
  "author": "Your Name <your@email.com>",
  "description": "My first FreshRSS extension",
  "version": "1.0.0",
  "entrypoint": "HelloWorld",
  "type": "user"
}
```

**Fields:**
- `name` (required): Display name
- `entrypoint` (required): Class name prefix (HelloWorld → HelloWorldExtension)
- `type`: `"user"` (per-user) or `"system"` (all users)
- `author`, `description`, `version`: Optional metadata

### 3. Create extension.php (Required)
```php
<?php
declare(strict_types=1);

final class HelloWorldExtension extends Minz_Extension {
    #[\Override]
    public function init(): void {
        parent::init();

        // Register hooks, translations, controllers, etc.
        $this->registerHook(Minz_HookType::EntryBeforeDisplay, [$this, 'modifyEntry']);
    }

    public function modifyEntry(FreshRSS_Entry $entry): FreshRSS_Entry {
        // Modify entry before display
        $entry->_content('<h1>Hello!</h1>' . $entry->content());
        return $entry;
    }

    #[\Override]
    public function install() {
        // Run once when extension is enabled
        // e.g., create database tables, set defaults
        return true; // or error message string
    }

    #[\Override]
    public function uninstall() {
        // Run once when extension is disabled
        // e.g., cleanup database, remove files
        return true; // or error message string
    }
}
```

### 4. Test with Docker
```bash
# From FreshRSS root
make start extensions="$(pwd)/extensions/xExtension-HelloWorld"
```

## Hook System (30+ Events)

Register hooks in `init()` to intercept and modify FreshRSS behavior. Priority: lower values execute first (default: 0).

### Hook Registration
```php
$this->registerHook(Minz_HookType::EntryBeforeDisplay, [$this, 'methodName'], priority: 10);
$this->registerHook(Minz_HookType::CheckUrlBeforeAdd, [self::class, 'staticMethod'], priority: -10);
```

### Most Common Hooks

**Entry Manipulation:**
- `EntryBeforeDisplay` - `function(FreshRSS_Entry $entry): FreshRSS_Entry|null`
  Modify entry before rendering (content, title, author, etc.)
- `EntryBeforeInsert` - `function(FreshRSS_Entry $entry): FreshRSS_Entry|null`
  Modify entry when first imported from feed
- `EntryBeforeAdd` - `function(FreshRSS_Entry $entry): FreshRSS_Entry|null`
  Modify entry just before adding to database (after filters applied)
- `EntryBeforeUpdate` - `function(FreshRSS_Entry $entry): FreshRSS_Entry|null`
  Modify entry just before updating in database
- `EntryAutoRead` - `function(FreshRSS_Entry $entry, string $why): void`
  Triggered when entry auto-marked read ($why: `filter`, `upon_reception`, `same_title_in_feed`)
- `EntryAutoUnread` - `function(FreshRSS_Entry $entry, string $why): void`
  Triggered when entry auto-marked unread ($why: `updated_article`)

**Feed Manipulation:**
- `FeedBeforeActualize` - `function(FreshRSS_Feed $feed): FreshRSS_Feed|null`
  Modify feed before refresh/update
- `FeedBeforeInsert` - `function(FreshRSS_Feed $feed): FreshRSS_Feed|null`
  Modify feed when first added
- `CheckUrlBeforeAdd` - `function(string $url): string|null`
  Validate/transform URL before adding feed (return null to reject)

**SimplePie Hooks (RSS/Atom only):**
- `SimplepieBeforeInit` - `function(FreshRSS_SimplePieCustom $simplePie, FreshRSS_Feed $feed): void`
  Configure SimplePie before fetching feed
- `SimplepieAfterInit` - `function(FreshRSS_SimplePieCustom $simplePie, FreshRSS_Feed $feed, bool $result): void`
  Access HTTP headers after fetch: `$simplePie->data['headers']`

**UI Hooks:**
- `MenuAdminEntry` - `function(): string`
  Add HTML to Administration menu: `<li><a href="...">Label</a></li>`
- `MenuConfigurationEntry` - `function(): string`
  Add HTML to Configuration menu
- `MenuOtherEntry` - `function(): string`
  Add HTML to header dropdown (after "About")
- `NavEntries` - `function(): string`
  Add DOM elements before navigation buttons
- `NavMenu` - `function(): string`
  Modify navigation menu
- `BeforeLoginBtn` - `function(): string`
  Insert HTML before login button (e.g., captcha)

**JavaScript/CSS:**
- `JsVars` - `function(array $vars): array|null`
  Inject variables into `window.context` (access via `freshrss:globalContextLoaded` event)

**System Hooks:**
- `FreshrssInit` - `function(): void`
  Called after FreshRSS initialization (access checks, component init)
- `FreshrssUserMaintenance` - `function(): void`
  Called for each user during `actualize_script` (maintenance tasks)
- `PostUpdate` - `function(): void`
  Called after FreshRSS update
- `ApiMisc` - `function(): void`
  Custom API endpoint at `/api/misc.php/Extension%20Name/`

**Advanced:**
- `CustomFaviconBtnUrl` - `function(FreshRSS_Feed $feed): string|null`
  Provide custom favicon button URL
- `CustomFaviconHash` - `function(FreshRSS_Feed $feed): string|null`
  Modify favicon hash (check `$feed->customFaviconExt` matches extension name)
- `ViewModes` - `function(array $viewModes): array|null`
  Register custom view modes beyond normal/reader/global
- `NavReadingModes` - `function(array $readingModes): array|null`
  Modify reading modes

### Hook Examples

```php
// Modify entry content
public function modifyContent(FreshRSS_Entry $entry): FreshRSS_Entry {
    $content = $entry->content();
    $content = str_replace('old', 'new', $content);
    $entry->_content($content);
    return $entry;
}

// Add menu item
public function addMenuItem(): string {
    $url = _url('extension', 'configure', 'e', urlencode($this->getName()));
    return '<li><a href="' . $url . '">My Extension</a></li>';
}

// Validate feed URL
public static function validateUrl(string $url): ?string {
    if (str_starts_with($url, 'https://')) {
        return $url;
    }
    return null; // Reject non-HTTPS URLs
}

// Access SimplePie headers
public function logHeaders(FreshRSS_SimplePieCustom $simplePie, FreshRSS_Feed $feed, bool $result): void {
    $headers = $simplePie->data['headers'] ?? [];
    Minz_Log::debug('Feed headers: ' . json_encode($headers));
}
```

## Extension Base Class Methods

### Lifecycle Methods (Override These)
```php
public function init(): void {
    parent::init();  // ALWAYS call parent first
    // Register hooks, translations, controllers, views
    $this->registerHook(Minz_HookType::EntryBeforeDisplay, [$this, 'method']);
    $this->registerTranslates();
    $this->registerController('myController');  // for FreshExtension_myController_Controller
    $this->registerViews();
}

public function install(): string|true {
    // Called when extension enabled (create DB tables, files, defaults)
    return true;  // or error message string
}

public function uninstall(): string|true {
    // Called when extension disabled (cleanup DB, files)
    return true;  // or error message string
}

public function handleConfigureAction(): void {
    parent::handleConfigureAction();
    $this->registerTranslates();

    if (Minz_Request::isPost()) {
        $value = Minz_Request::paramString('my-field');
        $this->setUserConfigurationValue('my_key', $value);
        // or for system extensions:
        $this->setSystemConfigurationValue('my_key', $value);
    }
}
```

### Built-in Methods (Use These)

**Configuration:**
- `getUserConfigurationValue(string $key, mixed $default = null): mixed`
- `setUserConfigurationValue(string $key, mixed $value): void`
- `removeUserConfigurationValue(string $key): void`
- `getSystemConfigurationValue(string $key, mixed $default = null): mixed`
- `setSystemConfigurationValue(string $key, mixed $value): void`
- `removeSystemConfigurationValue(string $key): void`

**File Operations (User-Specific):**
- `getFile(string $filename): string|false` - Read file from user's extension data
- `saveFile(string $filename, string $content): bool` - Save file to user's extension data
- `hasFile(string $filename): bool` - Check if file exists
- `getFileUrl(string $filename, bool $isStatic = true): string` - Get URL to file
  - `$isStatic = true`: `/extensions/xExtension-Name/static/file.css`
  - `$isStatic = false`: User-specific file in `data/extensions-data/`

**Registration:**
- `registerHook(Minz_HookType $type, callable $callback, int $priority = 0): void`
- `registerTranslates(): void` - Load translations from `i18n/` directory
- `registerController(string $name): void` - Register controller in `Controllers/` directory
- `registerViews(): void` - Register views from `views/` directory

**Metadata Getters:**
- `getName(): string` - Extension display name
- `getEntrypoint(): string` - Class name prefix
- `getPath(): string` - Full path to extension directory
- `getAuthor(): string`
- `getDescription(): string`
- `getVersion(): string`
- `getType(): 'system'|'user'`

**JavaScript/CSS:**
```php
// In init() or handleConfigureAction()
Minz_View::appendScript($this->getFileUrl('script.js'));
Minz_View::appendStyle($this->getFileUrl('style.css'));

// For user-specific files
if ($this->hasFile('custom.css')) {
    Minz_View::appendStyle($this->getFileUrl('custom.css', isStatic: false));
}
```

## Configuration UI (configure.phtml)

Create `configure.phtml` to provide a settings page for your extension:

```php
<?php
declare(strict_types=1);
/** @var MyExtensionExtension $this */
?>
<form action="<?= _url('extension', 'configure', 'e', urlencode($this->getName())) ?>"
      method="post" data-auto-leave-validation="1">
    <input type="hidden" name="_csrf" value="<?= FreshRSS_Auth::csrfToken() ?>" />

    <div class="form-group">
        <label class="group-name" for="my-field"><?= _t('ext.my_ext.field_label') ?></label>
        <div class="group-controls">
            <input type="text" name="my-field" id="my-field"
                   value="<?= htmlspecialchars($this->my_value ?? '', ENT_COMPAT, 'UTF-8') ?>" />
        </div>
    </div>

    <div class="form-group">
        <label class="group-name" for="my-textarea"><?= _t('ext.my_ext.textarea_label') ?></label>
        <div class="group-controls">
            <textarea name="my-textarea" id="my-textarea" class="w100 h50"><?=
                htmlspecialchars($this->my_text ?? '', ENT_NOQUOTES, 'UTF-8')
            ?></textarea>
        </div>
    </div>

    <div class="form-group form-actions">
        <div class="group-controls">
            <button type="submit" class="btn btn-important"><?= _t('gen.action.submit') ?></button>
            <button type="reset" class="btn"><?= _t('gen.action.cancel') ?></button>
        </div>
    </div>
</form>
```

**Key Points:**
- CSRF token required: `<?= FreshRSS_Auth::csrfToken() ?>`
- Use `_url('extension', 'configure', 'e', urlencode($this->getName()))` for form action
- Access form data in `handleConfigureAction()` via `Minz_Request::paramString('field-name')`
- Set `$this->propertyName` in `handleConfigureAction()` to pass data to view
- Use `htmlspecialchars()` for XSS prevention
- Translation keys: `_t('ext.extension_name.key')`

## Internationalization (i18n)

### Directory Structure
```
extensions/xExtension-MyName/i18n/
├── en/
│   └── ext.php
├── fr/
│   └── ext.php
└── de/
    └── ext.php
```

### Translation File Format (`i18n/en/ext.php`)
```php
<?php
return [
    'my_ext' => [
        'field_label' => 'My Field',
        'textarea_label' => 'My Textarea',
        'save_success' => 'Settings saved successfully!',
        'error' => [
            'invalid_input' => 'Invalid input provided',
        ],
    ],
];
```

### Usage in Code
```php
// In extension.php or configure.phtml
$text = _t('ext.my_ext.field_label');
$error = _t('ext.my_ext.error.invalid_input');
```

### Register Translations
```php
public function init(): void {
    parent::init();
    $this->registerTranslates();  // Load i18n/ directory
}

public function handleConfigureAction(): void {
    parent::handleConfigureAction();
    $this->registerTranslates();  // Also needed in configure action
}
```

## JavaScript Integration

### Injecting Variables into Frontend
```php
// In extension.php init()
$this->registerHook(Minz_HookType::JsVars, [$this, 'addJsVars']);

public function addJsVars(array $vars): array {
    $vars['myExtension'] = [
        'enabled' => true,
        'apiUrl' => '/api/misc.php/' . urlencode($this->getName()),
        'config' => $this->getUserConfigurationValue('settings', []),
    ];
    return $vars;
}
```

### Accessing Variables in JavaScript
```javascript
// In static/script.js
function initMyExtension() {
    const config = window.context.myExtension;
    console.log('API URL:', config.apiUrl);
}

// Wait for context to load
if (document.readyState !== 'loading' &&
    typeof window.context !== 'undefined' &&
    typeof window.context.myExtension !== 'undefined') {
    initMyExtension();
} else {
    document.addEventListener('freshrss:globalContextLoaded', initMyExtension, false);
}
```

### Loading External Scripts/Styles
```php
public function init(): void {
    parent::init();

    // Load extension's static files
    Minz_View::appendScript($this->getFileUrl('script.js'));
    Minz_View::appendStyle($this->getFileUrl('style.css'));

    // Load CDN content (requires CSP configuration)
    Minz_View::appendScript('https://cdn.example.com/lib.js');
}

// Configure CSP for CDN
protected array $csp_policies = [
    'script-src' => 'cdn.example.com',
    'style-src' => 'cdn.example.com',
];
```

## Custom Controllers

Create custom controllers for extension-specific pages.

### Controller File (`Controllers/myController.php`)
```php
<?php
declare(strict_types=1);

class FreshExtension_my_Controller extends FreshRSS_ActionController {
    public function indexAction(): void {
        $this->view->myData = 'Hello from extension controller';
    }

    public function ajaxAction(): void {
        header('Content-Type: application/json; charset=UTF-8');

        $result = [
            'success' => true,
            'data' => ['message' => 'AJAX response'],
        ];

        echo json_encode($result);
    }
}
```

### Register Controller
```php
// In extension.php init()
public function init(): void {
    parent::init();
    $this->registerController('my');  // Registers FreshExtension_my_Controller
}
```

### Access Controller
- URL: `/i/?c=extension&a=index&ext=MyExtension&sub=my`
- Helper: `_url('extension', 'index', 'ext', 'MyExtension', 'sub', 'my')`

## Custom Views

Override or create new views for your extension.

### View File (`views/my/index.phtml`)
```php
<?php
declare(strict_types=1);
/** @var FreshRSS_View $this */
?>
<div class="my-extension-content">
    <h1>My Extension Page</h1>
    <p><?= htmlspecialchars($this->myData ?? '', ENT_COMPAT, 'UTF-8') ?></p>
</div>
```

### Register Views
```php
// In extension.php init()
public function init(): void {
    parent::init();
    $this->registerViews();  // Loads all views from views/ directory
}
```

## Custom API Endpoints

Create custom API endpoints for your extension.

### Register API Hook
```php
public function init(): void {
    parent::init();
    $this->registerHook(Minz_HookType::ApiMisc, [$this, 'handleApi']);
}

public function handleApi(): void {
    header('Content-Type: application/json; charset=UTF-8');

    $action = Minz_Request::paramString('action');

    switch ($action) {
        case 'getData':
            $data = $this->getUserConfigurationValue('data', []);
            echo json_encode(['success' => true, 'data' => $data]);
            break;

        case 'saveData':
            $newData = Minz_Request::paramString('data');
            $this->setUserConfigurationValue('data', $newData);
            echo json_encode(['success' => true]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Unknown action']);
    }

    exit();  // Prevent further processing
}
```

### Access API
- URL: `/api/misc.php?ext=MyExtension&action=getData`
- Alternative: `/api/misc.php/MyExtension?action=getData`

## Database Operations

Access FreshRSS models and DAOs from your extension.

### Working with Entries
```php
use FreshRSS_Factory;
use FreshRSS_Entry;

public function modifyEntries(): void {
    $entryDAO = FreshRSS_Factory::createEntryDao();

    // Get unread entries
    $entries = $entryDAO->listWhere('a', 0, 10, 0, FreshRSS_Entry::STATE_NOT_READ);

    foreach ($entries as $entry) {
        // Modify entry
        $entry->_tags(['my-tag']);
        $entryDAO->updateEntry($entry->id(), $entry->toArray());
    }
}
```

### Working with Feeds
```php
public function listFeeds(): array {
    $feedDAO = FreshRSS_Factory::createFeedDao();
    return $feedDAO->listFeeds();
}

public function getFeed(int $feedId): ?FreshRSS_Feed {
    $feedDAO = FreshRSS_Factory::createFeedDao();
    return $feedDAO->searchById($feedId);
}
```

### Creating Custom Tables
```php
public function install(): string|true {
    $db = FreshRSS_Context::systemConf()->db;
    $prefix = $db['prefix'];

    try {
        $pdo = new PDO(
            "mysql:host={$db['host']};dbname={$db['base']};charset=utf8mb4",
            $db['user'],
            $db['password']
        );

        $sql = "CREATE TABLE IF NOT EXISTS `{$prefix}my_extension_data` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` VARCHAR(39) NOT NULL,
            `data` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `user_idx` (`user_id`)
        )";

        $pdo->exec($sql);
        return true;
    } catch (PDOException $e) {
        return 'Database error: ' . $e->getMessage();
    }
}

public function uninstall(): string|true {
    // Drop table when uninstalling
    $db = FreshRSS_Context::systemConf()->db;
    $prefix = $db['prefix'];

    try {
        $pdo = new PDO(
            "mysql:host={$db['host']};dbname={$db['base']};charset=utf8mb4",
            $db['user'],
            $db['password']
        );

        $pdo->exec("DROP TABLE IF EXISTS `{$prefix}my_extension_data`");
        return true;
    } catch (PDOException $e) {
        return 'Database error: ' . $e->getMessage();
    }
}
```

## Security & Best Practices

### CSRF Protection
Always include CSRF token in forms:
```php
<input type="hidden" name="_csrf" value="<?= FreshRSS_Auth::csrfToken() ?>" />
```

### XSS Prevention
```php
// For HTML attributes (ENT_COMPAT)
<input value="<?= htmlspecialchars($value, ENT_COMPAT, 'UTF-8') ?>" />

// For text content between tags (ENT_NOQUOTES)
<textarea><?= htmlspecialchars($text, ENT_NOQUOTES, 'UTF-8') ?></textarea>

// For URLs
<a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>">Link</a>
```

### Content Security Policy
Define CSP policies if loading external resources:
```php
protected array $csp_policies = [
    'script-src' => "'self' cdn.example.com",
    'style-src' => "'self' cdn.example.com",
    'img-src' => "'self' * data:",
];
```

### Data Validation
```php
public function handleConfigureAction(): void {
    parent::handleConfigureAction();

    if (Minz_Request::isPost()) {
        // Get and validate input
        $value = Minz_Request::paramString('my-field');

        if (empty($value)) {
            $this->error = _t('ext.my_ext.error.required');
            return;
        }

        if (strlen($value) > 255) {
            $this->error = _t('ext.my_ext.error.too_long');
            return;
        }

        // Save validated data
        $this->setUserConfigurationValue('my_key', $value);
        $this->success = _t('ext.my_ext.save_success');
    }
}
```

### Logging
```php
// Use Minz_Log for debugging
Minz_Log::debug('Extension debug message', ADMIN_LOG);
Minz_Log::warning('Extension warning', ADMIN_LOG);
Minz_Log::error('Extension error', ADMIN_LOG);

// User-specific logs (uses user's log file)
Minz_Log::debug('User-specific message');
```

## Common Patterns & Helpers

### Request Handling
```php
// Get parameters (string or empty)
$value = Minz_Request::paramString('param-name');
$plaintext = Minz_Request::paramString('content', plaintext: true);

// Check if POST request
if (Minz_Request::isPost()) {
    // Handle form submission
}

// Check controller/action
if (Minz_Request::is('extension', 'configure')) {
    // Specific action
}
```

### URL Generation
```php
// Extension configuration URL
$url = _url('extension', 'configure', 'e', urlencode($this->getName()));

// Custom controller URL
$url = _url('extension', 'index', 'ext', 'MyExtension', 'sub', 'myController');

// With parameters
$url = _url('extension', 'action', 'param1', 'value1', 'param2', 'value2');
```

### Loading User Context
```php
// Access user configuration
$userConf = FreshRSS_Context::userConf();
$language = $userConf->language;
$timezone = $userConf->timezone;

// Access system configuration
$systemConf = FreshRSS_Context::systemConf();
$basePath = $systemConf->base_url;
```

### Working with FreshRSS Models
```php
// Entry manipulation
$entry->_content($newContent);     // Set content
$entry->_title($newTitle);         // Set title
$entry->_author($author);          // Set author
$entry->_tags(['tag1', 'tag2']);   // Set tags
$entry->_favorite(true);           // Mark as favorite

// Feed manipulation
$feed->_name($name);               // Set feed name
$feed->_url($url);                 // Set feed URL
$feed->_category($categoryId);     // Set category
```

## Testing & Development

### Docker Development
```bash
# Start with your extension
make start extensions="$(pwd)/extensions/xExtension-MyName"

# Multiple extensions
make start extensions="/path/to/ext1 /path/to/ext2"

# Custom port
PORT=8080 make start extensions="$(pwd)/extensions/xExtension-MyName"
```

### Debugging
```php
// In extension.php
public function init(): void {
    parent::init();

    // Debug logging
    Minz_Log::debug('Extension initialized: ' . $this->getName());
    Minz_Log::debug('User config: ' . json_encode($this->getUserConfigurationValue('all')));
}
```

### Example Extensions
Study these bundled extensions for patterns:
- `lib/core-extensions/UserCSS/` - Simple user-specific file storage
- `lib/core-extensions/UserJS/` - JavaScript injection pattern

### Common Issues

**Extension not loading:**
- Check `metadata.json` is valid JSON
- Ensure `entrypoint` matches class name prefix
- Verify directory name starts with `xExtension-`
- Check file permissions

**Hooks not firing:**
- Call `parent::init()` first
- Use correct `Minz_HookType` enum value
- Check hook signature matches documentation
- Verify extension is enabled for user

**Configuration not saving:**
- CSRF token present in form
- Call `$this->registerTranslates()` in `handleConfigureAction()`
- Check form field names match `Minz_Request::paramString()` calls

**Assets not loading:**
- Use `$this->getFileUrl()` for static files
- Verify files exist in `static/` directory
- Check CSP policies if loading external resources

## Advanced Topics

### User vs System Extensions

**User Extensions (`"type": "user"`):**
- Can be enabled/disabled per user
- Configuration stored per-user
- Files saved to user-specific directories
- Use for user preferences, personalization
- Example: UserCSS, custom filters

**System Extensions (`"type": "system"`):**
- Enabled for all users globally
- Single system-wide configuration
- Use for core functionality, admin tools
- Requires careful design for multi-user environments

### File Storage Locations

**Static files (read-only):**
- Location: `extensions/xExtension-Name/static/`
- URL: `$this->getFileUrl('file.css', isStatic: true)`
- Shared across all users

**User-specific files:**
- Location: `data/extensions-data/<username>/xExtension-Name/`
- URL: `$this->getFileUrl('file.css', isStatic: false)`
- Per-user storage (e.g., custom CSS, user data)

### Autoloading Classes
If your extension has multiple PHP files:
```php
public function autoload(string $class_name): void {
    if (str_starts_with($class_name, 'MyExtension_')) {
        $filename = $this->getPath() . '/lib/' . str_replace('_', '/', $class_name) . '.php';
        if (file_exists($filename)) {
            include $filename;
        }
    }
}
```

### Performance Best Practices

- Cache expensive operations in configuration
- Minimize database queries in hooks
- Use `EntryBeforeInsert` over `EntryBeforeDisplay` when possible
- Lazy-load resources only when needed
- Consider hook priority to control execution order

### Multi-Database Support

If creating custom tables, write SQL for all databases:
```php
public function install(): string|true {
    $db = FreshRSS_Context::systemConf()->db;
    $prefix = $db['prefix'];

    switch ($db['type']) {
        case 'sqlite':
            $sql = "CREATE TABLE IF NOT EXISTS `{$prefix}my_table` (...)";
            break;
        case 'pgsql':
            $sql = "CREATE TABLE IF NOT EXISTS \"{$prefix}my_table\" (...)";
            break;
        default: // mysql/mariadb
            $sql = "CREATE TABLE IF NOT EXISTS `{$prefix}my_table` (...)";
            break;
    }

    // Execute SQL...
}
```

## FreshRSS Core Context

### MVC Architecture (Minz Framework)
- **Controllers**: `app/Controllers/FreshRSS_*_Controller.php`
- **Models**: `app/Models/` (Entry, Feed, Category, Tag + DAOs)
- **Views**: `app/views/*.phtml` templates
- **Routing**: `?c=controller&a=action` (both default to `index`)

### Database Abstraction
- Base: `FreshRSS_FeedDAO`
- PostgreSQL: `FreshRSS_FeedDAOPGSQL`
- SQLite: `FreshRSS_FeedDAOSQLite`
- Factory: `FreshRSS_Factory::createFeedDao()` (auto-selects type)

### Key Directories
- `extensions/`: Third-party extensions (your code here)
- `lib/core-extensions/`: Bundled system extensions
- `p/`: Public web root (only directory exposed to web)
- `data/`: User data, configs, databases (NEVER expose)
- `cli/`: Command-line administration tools

### Logging & Debugging
- System logs: `data/users/_/log.txt`
- User logs: `data/users/<username>/log.txt`
- Enable development mode: Set `environment => 'development'` in `data/config.php`
- Use `Minz_Log::debug()`, `::warning()`, `::error()`

## Release Process

- Versions follow semver, defined in `constants.php` (e.g., `1.27.2-dev`).
- Rolling edge branch for development; stable releases every 2-3 months.
- Update scripts in `data/update.php` handle migrations.

## Resources

- **Documentation**: https://freshrss.github.io/FreshRSS/
- **Extension Examples**: https://github.com/FreshRSS/Extensions
- **HelloWorld Template**: https://github.com/FreshRSS/xExtension-HelloWorld
- **Core Extensions**: `lib/core-extensions/UserCSS/`, `lib/core-extensions/UserJS/`
- **Issue Tracker**: https://github.com/FreshRSS/FreshRSS/issues

## Quick Reference

### Most Used Hooks
1. `EntryBeforeDisplay` - Modify article display
2. `EntryBeforeInsert` - Process new articles
3. `MenuConfigurationEntry` - Add menu items
4. `JsVars` - Pass data to JavaScript
5. `SimplepieBeforeInit` - Configure feed fetching

### Common Extension Patterns
- **Content modification**: `EntryBeforeDisplay` + entry manipulation
- **Custom UI**: `configure.phtml` + user config storage
- **API integration**: `ApiMisc` hook + custom endpoints
- **Feed filtering**: `CheckUrlBeforeAdd` + URL validation
- **Auto-tagging**: `EntryBeforeInsert` + tag assignment
