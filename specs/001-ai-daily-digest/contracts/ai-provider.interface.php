<?php
declare(strict_types=1);

/**
 * AI Provider Interface Contract
 *
 * All AI providers (OpenAI, Anthropic, Gemini, Ollama) must implement this interface
 * to ensure consistent behavior and interchangeability.
 *
 * Contract Requirements:
 * - PHP 8.1+ with strict typing
 * - Return types must match exactly
 * - Exceptions: RequestException for API errors, InvalidArgumentException for invalid inputs
 * - Logging: Use Minz_Log for all API calls (mask API keys)
 * - Cost tracking: Always return accurate token counts and costs
 */
interface AIProviderInterface {
    /**
     * Summarize a collection of articles into a cohesive summary
     *
     * @param array<int, FreshRSS_Entry> $articles Articles to summarize (max 20)
     * @param string $systemPrompt System prompt template for AI
     * @param int $maxTokens Maximum tokens for response (default 500)
     * @return array{summary: string, tokenCount: int, cost: float}
     * @throws \GuzzleHttp\Exception\RequestException If API call fails
     * @throws \InvalidArgumentException If articles empty or maxTokens invalid
     */
    public function summarize(array $articles, string $systemPrompt, int $maxTokens = 500): array;

    /**
     * Generate an embedding vector for text (duplicate detection)
     *
     * @param string $text Text to embed (max 8000 characters)
     * @return array{embedding: array<int, float>, tokenCount: int, cost: float}
     * @throws \GuzzleHttp\Exception\RequestException If API call fails
     * @throws \InvalidArgumentException If text empty or too long
     */
    public function embed(string $text): array;

    /**
     * Generate a title for a topic cluster
     *
     * @param array<int, FreshRSS_Entry> $articles Articles in cluster (max 10)
     * @param int $maxTokens Maximum tokens for title (default 50)
     * @return array{title: string, tokenCount: int, cost: float}
     * @throws \GuzzleHttp\Exception\RequestException If API call fails
     */
    public function generateTitle(array $articles, int $maxTokens = 50): array;

    /**
     * Check if provider supports embeddings
     *
     * @return bool True if embed() is natively supported
     */
    public function supportsEmbeddings(): bool;

    /**
     * Get provider name
     *
     * @return string Provider name (openai, anthropic, gemini, ollama)
     */
    public function getProviderName(): string;

    /**
     * Get current model name
     *
     * @return string Model identifier (e.g., gpt-4o-mini, claude-3-5-sonnet)
     */
    public function getModelName(): string;

    /**
     * Calculate cost for given operation
     *
     * @param string $operation Operation type (completion, embedding)
     * @param int $inputTokens Input token count
     * @param int $outputTokens Output token count (0 for embeddings)
     * @return float Cost in euros
     */
    public function calculateCost(string $operation, int $inputTokens, int $outputTokens = 0): float;

    /**
     * Validate API configuration
     *
     * @return bool True if API key valid and endpoint reachable
     * @throws \GuzzleHttp\Exception\RequestException If connection fails
     */
    public function validateConfiguration(): bool;

    /**
     * Get rate limit information
     *
     * @return array{requests_per_minute: int, tokens_per_minute: int}
     */
    public function getRateLimits(): array;
}

/**
 * Example Implementation Signature: OpenAI Provider
 */
class OpenAIProvider implements AIProviderInterface {
    private \GuzzleHttp\Client $client;
    private string $apiKey;
    private string $model;
    private string $embeddingModel;

    /**
     * @param string $apiKey OpenAI API key
     * @param string $model Model name (gpt-4o-mini, gpt-4o, gpt-3.5-turbo)
     * @param string $embeddingModel Embedding model (text-embedding-3-small, text-embedding-3-large)
     */
    public function __construct(string $apiKey, string $model = 'gpt-4o-mini', string $embeddingModel = 'text-embedding-3-small') {
        $this->client = new \GuzzleHttp\Client([
            'base_uri' => 'https://api.openai.com/v1/',
            'timeout' => 30,
        ]);
        $this->apiKey = $apiKey;
        $this->model = $model;
        $this->embeddingModel = $embeddingModel;
    }

    public function summarize(array $articles, string $systemPrompt, int $maxTokens = 500): array {
        // Implementation details...
    }

    public function embed(string $text): array {
        // Implementation details...
    }

    public function generateTitle(array $articles, int $maxTokens = 50): array {
        // Implementation details...
    }

    public function supportsEmbeddings(): bool {
        return true;
    }

    public function getProviderName(): string {
        return 'openai';
    }

    public function getModelName(): string {
        return $this->model;
    }

    public function calculateCost(string $operation, int $inputTokens, int $outputTokens = 0): float {
        // OpenAI pricing (Dec 2024)
        $rates = [
            'gpt-4o-mini' => ['input' => 0.15, 'output' => 0.60], // per 1M tokens in USD
            'gpt-4o' => ['input' => 2.50, 'output' => 10.00],
            'text-embedding-3-small' => ['input' => 0.02, 'output' => 0.0],
        ];

        $model = $operation === 'embedding' ? $this->embeddingModel : $this->model;
        $rate = $rates[$model] ?? ['input' => 0, 'output' => 0];

        $costUsd = ($inputTokens / 1_000_000 * $rate['input']) + ($outputTokens / 1_000_000 * $rate['output']);
        return $costUsd * 0.92; // USD to EUR conversion (approximate)
    }

    public function validateConfiguration(): bool {
        try {
            $response = $this->client->get('models', [
                'headers' => ['Authorization' => 'Bearer ' . $this->apiKey],
            ]);
            return $response->getStatusCode() === 200;
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            Minz_Log::error('OpenAI validation failed: ' . $e->getMessage());
            return false;
        }
    }

    public function getRateLimits(): array {
        return [
            'requests_per_minute' => 500,
            'tokens_per_minute' => 200_000,
        ];
    }
}

/**
 * Contract Test Cases
 *
 * All implementations must pass these tests:
 *
 * 1. Summarize 5 articles → returns valid summary (50-500 words)
 * 2. Embed "test text" → returns float array (768-3072 dimensions)
 * 3. Generate title for 3 articles → returns 3-10 word title
 * 4. Calculate cost for 1000 input tokens → returns positive float
 * 5. Validate with correct API key → returns true
 * 6. Validate with incorrect API key → throws RequestException
 * 7. Summarize empty array → throws InvalidArgumentException
 * 8. Embed empty string → throws InvalidArgumentException
 * 9. Get provider name → returns one of: openai, anthropic, gemini, ollama
 * 10. Get rate limits → returns positive integers
 */
