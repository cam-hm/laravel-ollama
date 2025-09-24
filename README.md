# Laravel Ollama

![Status](https://img.shields.io/badge/status-active-brightgreen)

A Laravel client for [Ollama](https://ollama.com/) (local LLM): text generation, chat, embeddings, PII masking, and JSON guardrails.

---

## Features
- **Text Generation**: Use local LLMs for text generation.
- **Chat**: Multi-turn conversations with context.
- **Embeddings**: Generate vector embeddings for text.
- **PII Masking**: Automatically mask sensitive info (emails, tokens, etc.).
- **JSON Guardrails**: Repair/validate JSON output from models.
- **Artisan Commands**: Manage models, chat, and more from CLI.

## Installation

```bash
composer require camh/laravel-ollama
php artisan vendor:publish --tag=config --provider="Camh\\Ollama\\OllamaServiceProvider"
```

## Configuration

Add to your `.env`:
```env
OLLAMA_BASE=http://127.0.0.1:11434
OLLAMA_GEN_MODEL=llama3.1
OLLAMA_EMBED_MODEL=nomic-embed-text
OLLAMA_TIMEOUT=60
OLLAMA_RETRIES=1
```

Edit `config/ollama.php` for advanced options:
- `base`: Ollama server URL
- `default_model`: Default model for generation
- `embed_model`: Model for embeddings
- `timeout`: Request timeout (seconds)
- `retries`: Number of retries
- `mask_pii`: Enable/disable PII masking
- `pii_patterns`: Custom regex patterns for PII

## Usage

You can interact with the package through the `Ollama` facade.

### Generate Text
To generate a simple text completion:
```php
use Camh\Ollama\Facades\Ollama;

$response = Ollama::generate('Why is the sky blue?');
echo $response;
```
You can also pass additional options, such as the model or temperature:
```php
$response = Ollama::generate('Why is the sky blue?', [
    'model' => 'llama3.1',
    'options' => [
        'temperature' => 0.7,
    ],
]);
```

### Chat Completions
For chat-based interactions, provide a history of messages:
```php
$messages = [
    ['role' => 'system', 'content' => 'You are a helpful assistant.'],
    ['role' => 'user', 'content' => 'Why is the sky blue?'],
];

$response = Ollama::chat($messages);
echo $response; // Outputs the assistant's message content
```

### Embeddings
To create embeddings for a given input:
```php
$embedding = Ollama::embed('Hello world');
// Returns an array of floats

$embeddings = Ollama::embed(['Hello', 'world']);
// Returns an array of embedding arrays
```

### Streaming Responses
For real-time responses, use the stream method with a callback:
```php
Ollama::stream('Tell me a long story.', function ($chunk) {
    echo $chunk;
});
```

### JSON Mode
To receive a response in JSON format (auto-repairs invalid JSON):
```php
$response = Ollama::json('Create a user profile for John Doe.');
// Returns an array
```
You can also provide a JSON schema for structured output:
```php
$schema = [
    'type' => 'object',
    'properties' => [
        'name' => ['type' => 'string'],
        'email' => ['type' => 'string', 'format' => 'email'],
    ],
    'required' => ['name', 'email'],
];

$response = Ollama::json('Create a user profile for John Doe.', [], $schema);
```

### Persistent, Rich Conversations
You can manage multi-turn, persistent conversations using the `Conversation` class:

```php
use Camh\Ollama\Support\Conversation;
use Camh\Ollama\Facades\Ollama;

// Start or load a conversation for a user/session
$conversation = Conversation::load('user123') ?? new Conversation('user123', 'You are a helpful assistant.');

// Add a user message and get the assistant's reply
$reply = Ollama::conversation($conversation, 'Why is the sky blue?');
echo $reply;

// Continue the conversation
$reply2 = Ollama::conversation($conversation, 'What about sunsets?');
echo $reply2;

// Save the conversation (automatically done after each reply)
$conversation->save();

// Retrieve full history
$history = $conversation->getMessages();

// Clear the conversation
$conversation->clear();
$conversation->save();
```

- Each conversation is identified by a unique ID (e.g., user/session ID).
- Conversations are automatically persisted in cache and can be loaded later.
- You can add metadata, limit history, or extend the Conversation class for more features.

## Artisan Commands

```bash
php artisan ollama:tags                # List available models/tags
php artisan ollama:pull llama3.1       # Download a model
php artisan ollama:chat "Say hello"    # Chat with a model
php artisan ollama:show llama3.1       # Show model details
php artisan ollama:delete llama3.1     # Delete a model
php artisan ollama:copy src dest       # Copy a model
php artisan ollama:create name         # Create a new model
```

## Testing

```bash
composer test
```

## Contributing
Pull requests and issues are welcome! Please see [CONTRIBUTING.md](CONTRIBUTING.md) if available.

## License
MIT
