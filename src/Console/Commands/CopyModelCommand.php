<?php
namespace Camh\Ollama\Console\Commands;

use Illuminate\Console\Command;
use Camh\Ollama\Facades\Ollama;

class CopyModelCommand extends Command
{
    protected $signature = 'ollama:copy {source} {destination}';
    protected $description = 'Copy a model';

    public function handle(): int
    {
        $source = $this->argument('source');
        $destination = $this->argument('destination');
        try {
            Ollama::copy($source, $destination);
            $this->info("Model '{$source}' copied to '{$destination}' successfully.");
            return 0;
        } catch (\Exception $e) {
            $this->error('Failed to copy model: '.$e->getMessage());
            return 1;
        }
    }
}
