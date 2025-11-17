<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Jobs\ProcessSalesChunk;
use App\Models\ImportProgress;
use Carbon\Carbon;

class SalesImportController extends Controller
{
    public function importcsv(Request $request)
    {
        $progressRecords = ImportProgress::orderBy('id', 'desc')->first();
        return view('importcsv',compact('progressRecords'));
    }
    
    public function importSales(Request $request)
    {
        try {

            /**
             * ============================================================
             * STEP 1 — VALIDATE FILE INPUT
             * ============================================================
            */
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt'
            ]);

            $file = $request->file('csv_file');

            if (!$file) {
                Log::error("CSV missing in request");
                return redirect()->back();
                // return response()->json(['error' => 'CSV file missing'], 422);
            }


            /**
             * ============================================================
             * STEP 2 — SAVE FILE SAFELY
             * ============================================================
            */
            $path = $file->store('imports');
            $fullPath = storage_path('app/' . $path);

            if (!file_exists($fullPath)) {
                Log::error("Failed to store CSV file", ['path' => $path]);
                // return response()->json(['error' => 'File storage failed'], 500);
                return redirect()->back();
            }


            /**
             * ============================================================
             * STEP 3 — COUNT TOTAL ROWS (SAFE)
             * ============================================================
            */
            $totalRows = 0;

            try {
                $handle = fopen($fullPath, 'r');

                if (!$handle) {
                    throw new \Exception("Unable to open CSV");
                }

                $header = fgetcsv($handle);

                if (!$header) {
                    throw new \Exception("CSV header missing or invalid");
                }

                while (fgetcsv($handle) !== false) {
                    $totalRows++;
                }

                fclose($handle);

            } catch (\Exception $e) {

                Log::error("Failed to count CSV rows", [
                    'file'  => $path,
                    'error' => $e->getMessage()
                ]);

                // return response()->json([
                //     'error'   => 'Failed to read CSV',
                //     'message' => $e->getMessage()
                // ], 500);
                return redirect()->back();
            }


            /**
             * ============================================================
             * STEP 4 — CREATE PROGRESS RECORD WITH RESUME SUPPORT
             * ============================================================
            */
            $progressId = DB::table('import_progress')->insertGetId([
                'file_path'      => $path,
                'total_rows'     => $totalRows,
                'processed_rows' => 0,
                'success_rows'   => 0,
                'failed_rows'    => 0,
                'status'         => 'processing',
                'started_at'     => now(),
                'created_at'     => now()
            ]);


            /**
             * ============================================================
             * STEP 5 — PROCESS CSV IN CHUNKS SAFELY + RESUME SUPPORT
             * ============================================================
            */
            try {
                $chunkSize = 1000;

                $handle = fopen($fullPath, 'r');
                if (!$handle) {
                    throw new \Exception("Cannot reopen CSV for processing");
                }

                // Normalize header
                $header = fgetcsv($handle);

                $header = array_map(function ($col) {
                    $col = strtolower(trim($col));
                    return str_replace([' ', '-', '/'], '_', $col);
                }, $header);

                if (!$header || count($header) < 2) {
                    throw new \Exception("Invalid CSV header");
                }

                $rows = [];

                while (($row = fgetcsv($handle)) !== false) {

                    if (count($row) != count($header)) {
                        // corrupted row, skip
                        Log::warning("Malformed CSV row skipped", ['row' => $row]);
                        continue;
                    }

                    $rows[] = array_combine($header, $row);

                    if (count($rows) == $chunkSize) {
                        ProcessSalesChunk::dispatch($rows, $progressId);
                        $rows = [];
                    }
                }

                // Send remaining rows
                if (!empty($rows)) {
                    ProcessSalesChunk::dispatch($rows, $progressId);
                }

                fclose($handle);

            } catch (\Exception $e) {

                // Mark progress as failed
                DB::table('import_progress')->where('id', $progressId)->update([
                    'status'      => 'failed',
                    'error_message' => $e->getMessage(),
                    'finished_at' => now(),
                ]);

                Log::error("CSV chunk processing failed", [
                    'progress_id' => $progressId,
                    'error'       => $e->getMessage()
                ]);

                // return response()->json([
                //     'error'   => 'CSV processing failed',
                //     'message' => $e->getMessage()
                // ], 500);
                return redirect()->back();
            }


            /**
             * ============================================================
             * STEP 6 — SUCCESS RESPONSE
             * ============================================================
            */
            Log::info("Import Started OK", [
                'progress_id' => $progressId,
                'file'        => $path
            ]);

            // return response()->json([
            //     'message'     => 'Import started successfully',
            //     'progress_id' => $progressId,
            //     'total_rows'  => $totalRows
            // ]);
            return redirect()->back();

        } catch (\Exception $finalError) {

            /**
             * ============================================================
             * GLOBAL FAILURE CATCH (network, redis, storage, unknown)
             * ============================================================
            */
            Log::error("Unexpected Import Error", [
                'error' => $finalError->getMessage()
            ]);

            return redirect()->back();
        }
    }
    
}
