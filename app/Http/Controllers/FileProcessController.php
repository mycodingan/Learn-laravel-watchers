<?php

namespace App\Http\Controllers;

use App\Models\FileProcessLog;
use App\Jobs\ProcessFileJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

use App\Services\FileProcessorService;

class FileProcessController extends Controller
{
    public function index(Request $request)
    {
        // Limit to last 10 logs to keep the page and AJAX requests super fast
        $logs = FileProcessLog::latest()->limit(10)->get();
        if ($request->ajax()) {
            return response()->json($logs);
        }
        return view('pipeline.index', compact('logs'));
    }

    public function showData($id)
    {
        $log = FileProcessLog::findOrFail($id);
        if (!$log->staging_path || !File::exists($log->staging_path)) {
            return response()->json(['error' => 'Staging file not found'], 404);
        }

        $data = json_decode(File::get($log->staging_path), true);
        return response()->json([
            'file_name' => $log->file_name,
            'data' => $data
        ]);
    }

    public function moveToDb($id, FileProcessorService $service)
    {
        $log = FileProcessLog::findOrFail($id);
        try {
            $service->moveDataToDatabase($log);
            return back()->with('success', "Data moved to database successfully!");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function exportBack($id, FileProcessorService $service)
    {
        $log = FileProcessLog::findOrFail($id);
        try {
            $path = $service->exportFromDatabase($log);
            return back()->with('success', "Data exported back to NAS/Raw: " . basename($path));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,json,txt'
        ]);

        $file = $request->file('file');
        $fileName = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        
        // Simulate NAS drop by moving file to storage/app/raw
        $path = storage_path('app/raw/' . $fileName);
        File::copy($file->getRealPath(), $path);
        
        // Ensure we use the real absolute path for consistent database lookups
        $realPath = realpath($path) ?: $path;

        // CREATE LOG ENTRY IMMEDIATELY (PENDING)
        FileProcessLog::updateOrCreate(
            ['original_path' => $realPath],
            [
                'file_name' => $fileName,
                'file_type' => $extension,
                'status' => 'pending',
                'error_message' => null
            ]
        );

        // IMPORTANT: We do NOT dispatch the job here manually.
        // Because the 'nas:watch' command is already watching the 'raw' folder.
        // File::copy() above will trigger the watcher, which will dispatch the job.
        // This prevents double processing and duplicate entries!

        return back()->with('success', "File {$fileName} dropped to NAS and waiting for processor...");
    }

    public function retry($id)
    {
        $log = FileProcessLog::findOrFail($id);
        
        if (!File::exists($log->original_path)) {
            return back()->with('error', "Original file not found on NAS at: " . basename($log->original_path));
        }

        // Update status to pending before dispatching
        $log->update(['status' => 'pending', 'error_message' => null]);
        
        ProcessFileJob::dispatch($log->original_path);

        return back()->with('success', "Retrying process for {$log->file_name}");
    }

    public function destroy($id)
    {
        $log = FileProcessLog::findOrFail($id);
        
        try {
            // 1. Delete staging file if exists
            if ($log->staging_path && File::exists($log->staging_path)) {
                File::delete($log->staging_path);
            }
            
            // 2. Delete parquet directory if exists
            if ($log->parquet_path) {
                $parquetDir = dirname($log->parquet_path); // date= folder
                $parentDir = dirname($parquetDir); // file name folder
                if (File::isDirectory($parentDir)) {
                    File::deleteDirectory($parentDir);
                }
            }
            
            // 3. Drop DB table if exists
            if (isset($log->metadata['db_table'])) {
                $tableName = $log->metadata['db_table'];
                \Illuminate\Support\Facades\Schema::dropIfExists($tableName);
            }
            
            // 4. Delete log entry
            $log->delete();
            
            return back()->with('success', "File process log and associated data deleted successfully.");
        } catch (\Exception $e) {
            return back()->with('error', "Error during deletion: " . $e->getMessage());
        }
    }
}
