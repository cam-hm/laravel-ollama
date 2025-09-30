<?php
namespace Camh\Ollama\Clients;

use Camh\Ollama\Contracts\OllamaClientContract;
use Illuminate\Support\Facades\Http;
use Camh\Ollama\Support\PiiMasker;
use Camh\Ollama\Support\JsonRepairer;
use Camh\Ollama\Support\Conversation;

class OllamaHttpClient implements OllamaClientContract
{
    public function __construct(private array $cfg) {}

    private function base() { return rtrim($this->cfg['base'], '/'); }
    private function timeout() { return (int)($this->cfg['timeout'] ?? 60); }
    private function defaultModel() { return $this->cfg['default_model'] ?? 'llama3.1'; }
    private function embedModel() { return $this->cfg['embed_model'] ?? 'nomic-embed-text'; }

    public function generate(string $prompt, array $opts = []): string
    {
        $prompt = $this->mask($prompt);
        $payload = array_merge([
            'model'  => $opts['model'] ?? $this->defaultModel(),
            'prompt' => $prompt,
            'stream' => false,
        ], $opts);

        $res = Http::timeout($this->timeout())->post($this->base().'/api/generate', $payload);
        $res->throw();
        return $res->json('response', '');
    }

    public function chat(array $messages, array $opts = []): string|iterable
    {
        if (($this->cfg['mask_pii'] ?? true)) {
            foreach ($messages as &$m) {
                if (isset($m['content'])) {
                    $m['content'] = PiiMasker::mask($m['content'], $this->cfg['pii_patterns']);
                }
            }
        }

        $isStreaming = $opts['stream'] ?? false;

        $payload = array_merge([
            'model'    => $opts['model'] ?? $this->defaultModel(),
            'messages' => $messages,
            'stream'   => $isStreaming,
        ], $opts);

        $response = Http::timeout(300)
            ->withOptions(['stream' => $isStreaming])
            ->post($this->base().'/api/chat', $payload)
            ->throw();

        if ($isStreaming) {
            $stream = $response->toPsrResponse()->getBody();
            $buffer = '';

            return (function () use ($stream, &$buffer) {
                while (!$stream->eof()) {
                    $buffer .= $stream->read(1024);
                    while (($pos = strpos($buffer, "\n")) !== false) {
                        $line = substr($buffer, 0, $pos);
                        $buffer = substr($buffer, $pos + 1);
                        if (trim($line) !== '') {
                            yield $line;
                        }
                    }
                }
                if (trim($buffer) !== '') {
                    yield $buffer;
                }
            })();
        }

        return data_get($response->json(), 'message.content')
            ?? data_get($response->json(), 'choices.0.message.content')
            ?? '';
    }

    public function embed(string|array $input, array $opts = []): array
    {
        // Mask the input before sending it.
        $input = is_string($input) ? $this->mask($input) : array_map([$this, 'mask'], $input);

        $res = Http::timeout($this->timeout())->post($this->base().'/api/embeddings', [
            'model' => $opts['model'] ?? $this->embedModel(),
            'prompt' => $input,
        ]);
        $res->throw();

        return $res->json('embedding') ?? $res->json('embeddings') ?? [];
    }

    public function stream(string $prompt, callable $onChunk, array $opts = []): void
    {
        $prompt = $this->mask($prompt);
        $payload = array_merge([
            'model'  => $opts['model'] ?? $this->defaultModel(),
            'prompt' => $prompt,
            'stream' => true,
        ], $opts);

        $response = Http::timeout(300)
            ->withOptions(['stream' => true])
            ->post($this->base().'/api/generate', $payload)
            ->throw()
            ->toPsrResponse();

        $body = $response->getBody();
        $buffer = '';

        while (!$body->eof()) {
            // Read a small chunk from the stream and add it to our buffer
            $buffer .= $body->read(1024);

            // Check if the buffer contains a newline character
            while (($pos = strpos($buffer, "\n")) !== false) {
                // Extract a single line (a complete JSON object)
                $line = substr($buffer, 0, $pos);
                // Remove that line from the buffer
                $buffer = substr($buffer, $pos + 1);

                // If the line is not empty, process it
                if (trim($line) !== '') {
                    $onChunk($line);
                }
            }
        }

        // Process any final data left in the buffer after the stream ends
        if (trim($buffer) !== '') {
            $onChunk($buffer);
        }
    }

    public function json(string $instruction, array $opts = [], ?array $schema = null): array
    {
        $guard = "Return pure JSON only, do not include any text outside of the JSON.";
        if ($schema) $guard .= " Schema (JSON Schema): ".json_encode($schema);

        $raw = $this->generate($instruction."\n\n".$guard, $opts);
        $parsed = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE) return $parsed;

        $repaired = JsonRepairer::repairToJson($raw, $schema);
        $parsed = json_decode($repaired, true);
        if (json_last_error() === JSON_ERROR_NONE) return $parsed;

        return ['_raw' => $raw, '_error' => 'invalid_json'];
    }

    public function show(string $model): array
    {
        $res = Http::timeout($this->timeout())->post($this->base().'/api/show', ['name' => $model]);
        $res->throw();
        return $res->json();
    }

    public function delete(string $model): bool
    {
        $res = Http::timeout($this->timeout())->delete($this->base().'/api/delete', ['name' => $model]);
        $res->throw();
        return $res->ok();
    }

    public function copy(string $source, string $destination): bool
    {
        $res = Http::timeout($this->timeout())->post($this->base().'/api/copy', [
            'source' => $source,
            'destination' => $destination,
        ]);
        $res->throw();
        return $res->ok();
    }

    public function create(string $model, string $path): \Iterator
    {
        $payload = [
            'name' => $model,
            'modelfile' => file_get_contents($path),
            'stream' => true,
        ];

        $response = Http::timeout($this->timeout())
            ->withOptions(['stream' => true])
            ->post($this->base().'/api/create', $payload)
            ->throw()
            ->getBody();

        foreach ($response as $chunk) {
            yield $chunk;
        }
    }

    public function conversation(Conversation $conversation, string $prompt, array $opts = []): string
    {
        $conversation->addUserMessage($prompt);
        $reply = $this->chat($conversation->getMessages(), $opts);
        $conversation->addAssistantMessage($reply);
        $conversation->save();
        return $reply;
    }

    private function mask(string $s): string
    {
        return ($this->cfg['mask_pii'] ?? true) ? PiiMasker::mask($s, $this->cfg['pii_patterns']) : $s;
    }
}
