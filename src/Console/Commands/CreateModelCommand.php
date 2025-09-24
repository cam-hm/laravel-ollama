<?php

namespace Camh\Ollama\Console\Commands;

use Illuminate\Console\Command;
use Camh\Ollama\Facades\Ollama;

class CreateModelCommand extends Command
{
    protected $signature = 'ollama:create {model} {path}';
    protected $description = 'Create a model from a Modelfile';

    public function handle(): int
    {
        $model = $this->argument('model');
        $path = $this->argument('path');

        if (!file_exists($path)) {
            $this->error("The file at '{$path}' does not exist.");
            return 1;
        }

        try {
            $stream = Ollama::create($model, $path);
            foreach ($stream as $chunk) {
                $this->line($chunk);
            }
            // Corrected line below:
            $this->info("Model '{$model}' created successfully.");
            return 0;
        } catch (\Exception $e) {
            $this->error('Failed to create model: '.$e->getMessage());
            return 1;
        }
    }
}
