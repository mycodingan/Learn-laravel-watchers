<?php

namespace App\Jobs;

use App\Services\FileProcessorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessFileJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $filePath;

    /**
     * Create a new job instance.
     *
     * @param string $filePath
     */
    public function __construct(string $filePath)
    {
        $this->filePath = $filePath;
    }

    /**
     * Execute the job.
     *
     * @param FileProcessorService $fileProcessorService
     * @return void
     */
    public function handle(FileProcessorService $fileProcessorService): void
    {
        Log::info("Job started for: {$this->filePath}");

        try {
            $fileProcessorService->process($this->filePath);
        } catch (\Exception $e) {
            Log::error("Failed to process file: {$this->filePath}. Error: {$e->getMessage()}");
            throw $e;
        }

        Log::info("Job completed for: {$this->filePath}");
    }
}
