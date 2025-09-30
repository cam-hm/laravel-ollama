<?php
namespace Camh\Ollama\Contracts;

use Camh\Ollama\Support\Conversation;

interface OllamaClientContract {
    public function generate(string $prompt, array $opts = []): string;
    public function chat(array $messages, array $opts = []): string|iterable;
    public function embed(string|array $input, array $opts = []): array;
    public function stream(string $prompt, callable $onChunk, array $opts = []): void;
    public function json(string $instruction, array $opts = [], ?array $schema = null): array;
    public function show(string $model): array;
    public function delete(string $model): bool;
    public function copy(string $source, string $destination): bool;
    public function create(string $model, string $path): \Iterator;
    public function conversation(Conversation $conversation, string $prompt, array $opts = []): string;
}
