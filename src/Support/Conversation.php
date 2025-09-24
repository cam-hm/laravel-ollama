<?php
namespace Camh\Ollama\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Conversation
{
    protected string $id;
    protected Collection $messages;
    protected array $meta = [];
    protected int $ttl;

    public function __construct(string $id, string $systemMessage = 'You are a helpful assistant.', int $ttl = 3600)
    {
        $this->id = $id;
        $this->ttl = $ttl;
        $this->messages = new Collection([
            ['role' => 'system', 'content' => $systemMessage, 'timestamp' => now()->toIso8601String()],
        ]);
    }

    public function addMessage(string $role, string $content): self
    {
        $this->messages->push([
            'role' => $role,
            'content' => $content,
            'timestamp' => now()->toIso8601String(),
        ]);
        return $this;
    }

    public function addUserMessage(string $content): self
    {
        return $this->addMessage('user', $content);
    }

    public function addAssistantMessage(string $content): self
    {
        return $this->addMessage('assistant', $content);
    }

    public function getMessages(): array
    {
        return $this->messages->all();
    }

    public function clear(): void
    {
        $this->messages = new Collection();
    }

    public function setMeta(array $meta): self
    {
        $this->meta = $meta;
        return $this;
    }

    public function getMeta(): array
    {
        return $this->meta;
    }

    public function save(): void
    {
        Cache::put($this->cacheKey(), serialize($this), $this->ttl);
    }

    public static function load(string $id): ?self
    {
        $data = Cache::get(self::makeCacheKey($id));
        return $data ? unserialize($data) : null;
    }

    public static function makeCacheKey(string $id): string
    {
        return 'ollama:conversation:' . $id;
    }

    protected function cacheKey(): string
    {
        return self::makeCacheKey($this->id);
    }

    public function getId(): string
    {
        return $this->id;
    }
}

