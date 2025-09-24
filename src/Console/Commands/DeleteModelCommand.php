<?php
namespace Camh\Ollama\Console\Commands;

use Illuminate\Console\Command;
use Camh\Ollama\Facades\Ollama;

class DeleteModelCommand extends Command
{
    protected $signature = 'ollama:delete {model}';
    protected $description = 'Delete an Ollama model';

    public function handle(): int
    {
        $model = $this->argument('model');
        if ($this->confirm("Are you sure you want to delete the model '{$model}'?")) {
            try {
                Ollama::delete($model);
                $this->info("Model '{$model}' deleted successfully.");
                return 0;
            } catch (\Exception $e) {
                $this->error('Failed to delete model: '.$e->getMessage());
                return 1;
            }
        }
        $this->info('Model deletion cancelled.');
        return 0;
    }
}
