<?php

namespace App\Console\Commands;

use App\Jobs\ProcessFileJob;
use Illuminate\Console\Command;
use Spatie\Watcher\Watch;
use Illuminate\Support\Facades\Log;

class WatchNas extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'nas:watch';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Watch the NAS folder for new files and dispatch jobs for processing.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $path = storage_path('app/raw');

        $this->info("Watching for new files in: {$path}");
        Log::info("NAS Watcher started for: {$path}");

        Watch::path($path)
            ->onFileCreated(function (string $path) {
                $this->info("New file detected: {$path}");
                Log::info("New file detected by watcher: {$path}");
                
                ProcessFileJob::dispatch($path);
                $this->info("Job dispatched for: {$path}");
            })
            ->onFileUpdated(function (string $path) {
                $this->info("File updated: {$path}");
                Log::info("File updated by watcher: {$path}");
                
                ProcessFileJob::dispatch($path);
                $this->info("Job dispatched for: {$path}");
            })
            ->start();

        return 0;
    }
}
