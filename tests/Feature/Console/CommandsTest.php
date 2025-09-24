<?php

namespace Camh\Ollama\Tests\Feature\Console;

use Orchestra\Testbench\TestCase;
use Camh\Ollama\OllamaServiceProvider;
use Illuminate\Support\Facades\Http;
use Camh\Ollama\Contracts\OllamaClientContract;

class CommandsTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [OllamaServiceProvider::class];
    }

    /** @test */
    public function it_can_show_model_details()
    {
        Http::fake([
            '*/api/show' => Http::response(['name' => 'test-model'], 200),
        ]);

        $this->artisan('ollama:show', ['model' => 'test-model', '--no-ansi' => true])
            ->expectsOutput(json_encode(['name' => 'test-model'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))
            ->assertExitCode(0);
    }

    /** @test */
    public function it_can_delete_a_model()
    {
        Http::fake([
            '*/api/delete' => Http::response(null, 200),
        ]);

        $this->artisan('ollama:delete', ['model' => 'test-model', '--no-ansi' => true])
            ->expectsConfirmation('Are you sure you want to delete the model \'test-model\'?', 'yes')
            ->expectsOutput('Model \'test-model\' deleted successfully.')
            ->assertExitCode(0);
    }

    /** @test */
    public function it_can_copy_a_model()
    {
        Http::fake([
            '*/api/copy' => Http::response(null, 200),
        ]);

        $this->artisan('ollama:copy', ['source' => 'source-model', 'destination' => 'destination-model', '--no-ansi' => true])
            ->expectsOutput('Model \'source-model\' copied to \'destination-model\' successfully.')
            ->assertExitCode(0);
    }

    /** @test */
    public function it_can_create_a_model()
    {
        $this->mock(OllamaClientContract::class, function ($mock) {
            $mock->shouldReceive('create')->andReturn(
                new \ArrayIterator(['{"status":"success"}'])
            );
        });

        $modelfile = 'FROM llama3.1';
        $path = storage_path('app/Modelfile');
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        file_put_contents($path, $modelfile);

        $this->artisan('ollama:create', [
            'model' => 'test-model',
            'path' => $path,
            '--no-ansi' => true,
        ])
            ->expectsOutput('{"status":"success"}')
            ->expectsOutput("Model 'test-model' created successfully.")
            ->assertExitCode(0);
    }
}
