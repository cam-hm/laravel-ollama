<?php
namespace Camh\Ollama\Console\Commands;

use Illuminate\Console\Command;
use Camh\Ollama\Facades\Ollama;

class ShowModelCommand extends Command
{
    protected $signature = 'ollama:show {model}';
    protected $description = 'Show information for a model';

    public function handle(): int
    {
        $model = $this->argument('model');
        try {
            $details = Ollama::show($model);
            $this->line(json_encode($details, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
            return 0;
        } catch (\Exception $e) {
            $this->error('Failed to show model details: '.$e->getMessage());
            return 1;
        }
    }
}
