<?php
namespace Camh\Ollama\Tests\Feature;

use Orchestra\Testbench\TestCase;
use Camh\Ollama\OllamaServiceProvider;
use Illuminate\Support\Facades\Http;

class GenerateTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [OllamaServiceProvider::class];
    }

    public function test_generate_fake()
    {
        Http::fake([
            '*/api/generate' => Http::response(['response' => 'hello world'], 200),
        ]);

        $text = app(\Camh\Ollama\Contracts\OllamaClientContract::class)->generate('ping');
        $this->assertEquals('hello world', $text);
    }

    public function test_embed_method_masks_pii()
    {
        Http::fake([
            '*/api/embeddings' => Http::response(['embedding' => [0.1, 0.2]], 200),
        ]);

        $client = app(\Camh\Ollama\Contracts\OllamaClientContract::class);
        $client->embed('My email is test@example.com');

        // Assert that the request sent to Ollama had the PII masked.
        Http::assertSent(function ($request) {
            return $request['input'] === 'My email is ***';
        });
    }
}
