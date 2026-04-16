<?php

namespace App\Services;

use App\Models\FileProcessLog;
use App\Services\Parsers\CsvParser;
use App\Services\Parsers\JsonParser;
use App\Services\Transformers\NormalizeData;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

class FileProcessorService
{
    protected CsvParser $csvParser;
    protected JsonParser $jsonParser;
    protected NormalizeData $normalizeData;

    public function __construct(
        CsvParser $csvParser,
        JsonParser $jsonParser,
        NormalizeData $normalizeData
    ) {
        $this->csvParser = $csvParser;
        $this->jsonParser = $jsonParser;
        $this->normalizeData = $normalizeData;
    }

    /**
     * Dynamically create a table and move data into it.
     *
     * @param FileProcessLog $log
     * @return void
     */
    public function moveDataToDatabase(FileProcessLog $log): void
    {
        if (!$log->staging_path || !File::exists($log->staging_path)) {
            throw new \Exception("Staging file not found. Process the file first.");
        }

        $data = json_decode(File::get($log->staging_path), true);
        if (empty($data)) {
            throw new \Exception("Staging file is empty.");
        }

        $tableName = 'data_' . strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', $log->file_name));

        // 1. Create table dynamically if it doesn't exist
        if (!Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) use ($data) {
                $table->id();
                foreach (array_keys($data[0]) as $column) {
                    // Skip 'id' and Laravel's default timestamp columns to avoid duplicates
                    if (in_array($column, ['id', 'created_at', 'updated_at'])) continue;
                    $table->text($column)->nullable(); // Generic text for flexibility
                }
                $table->timestamps();
            });
        }

        // 2. Move data
        foreach ($data as $row) {
            // Prepare data for insertion, handling potential duplicate 'created_at' etc
            $insertData = [];
            foreach ($row as $key => $value) {
                if (in_array($key, ['created_at', 'updated_at'])) {
                    // You can choose to map file's 'created_at' to another column or ignore
                    // For now, let's just use Laravel's timestamps and skip the file's one
                    continue;
                }
                $insertData[$key] = $value;
            }
            
            DB::table($tableName)->insert(array_merge($insertData, [
                'created_at' => now(),
                'updated_at' => now()
            ]));
        }

        $log->update([
            'status' => 'completed',
            'metadata' => array_merge($log->metadata ?? [], ['db_table' => $tableName])
        ]);
    }

    /**
     * Export data from database back to NAS/Parquet.
     *
     * @param FileProcessLog $log
     * @return string
     */
    public function exportFromDatabase(FileProcessLog $log): string
    {
        $tableName = $log->metadata['db_table'] ?? null;
        if (!$tableName || !Schema::hasTable($tableName)) {
            throw new \Exception("Database table not found for this log.");
        }

        $data = DB::table($tableName)->get()->toArray();
        $data = json_decode(json_encode($data), true); // Convert stdClass to array

        // Export to NAS (CSV example)
        $exportFileName = "export_" . $log->file_name . "_" . now()->timestamp . ".csv";
        $exportPath = storage_path('app/raw/' . $exportFileName);

        if (!empty($data)) {
            $handle = fopen($exportPath, 'w');
            fputcsv($handle, array_keys($data[0]));
            foreach ($data as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }

        return $exportPath;
    }

    /**
     * Process a file from raw to parquet.
     *
     * @param string $filePath
     * @return FileProcessLog
     */
    public function process(string $filePath): FileProcessLog
    {
        Log::info("Processing file: {$filePath}");

        // Ensure path is consistent (e.g., handling \ vs / in Windows)
        $realPath = realpath($filePath) ?: $filePath;
        $fileName = File::name($realPath);
        $extension = File::extension($realPath);
        
        $processLog = FileProcessLog::updateOrCreate(
            ['original_path' => $realPath],
            [
                'file_name' => $fileName,
                'file_type' => $extension,
                'status' => 'processing',
                'error_message' => null
            ]
        );

        try {
            // 1. Detect file type & Parse
            $data = [];
            if ($extension === 'csv') {
                $data = $this->csvParser->parse($filePath);
            } elseif ($extension === 'json') {
                $data = $this->jsonParser->parse($filePath);
            } else {
                throw new \Exception("Unsupported file type: {$extension}");
            }

            $processLog->update(['row_count' => count($data)]);

            // 2. Normalize
            $normalizedData = $this->normalizeData->transform($data);

            // 3. Save to staging (optional)
            $stagingPath = storage_path("app/staging/{$fileName}_normalized.json");
            File::put($stagingPath, json_encode($normalizedData, JSON_PRETTY_PRINT));
            $processLog->update(['staging_path' => $stagingPath]);

            // 4. Save to Parquet (Partitioned)
            $parquetPath = $this->saveToParquet($normalizedData, $fileName);
            $processLog->update([
                'parquet_path' => $parquetPath,
                'status' => 'completed'
            ]);
            
            Log::info("Finished processing: {$filePath}");
            return $processLog;

        } catch (\Exception $e) {
            Log::error("Failed to process file: {$filePath}. Error: {$e->getMessage()}");
            $processLog->update([
                'status' => 'failed',
                'error_message' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Save data to Parquet format with partitioning.
     *
     * @param array $data
     * @param string $fileName
     * @return string
     */
    protected function saveToParquet(array $data, string $fileName): string
    {
        $date = now()->format('Y-m-d');
        $directory = storage_path("app/parquet/{$fileName}/date={$date}");
        
        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $parquetPath = "{$directory}/part-001.parquet";

        Log::info("Simulating Parquet save to: {$parquetPath}");
        File::put($parquetPath, "PAR1... (binary data simulation for {$fileName})");

        return $parquetPath;
    }
}
