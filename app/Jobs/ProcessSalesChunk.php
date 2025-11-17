<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ProcessSalesChunk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $rows;
    public $progressId;

    /** NETWORK FAILURE PROTECTION */
    public $tries = 5;           // retry 5 times
    public $timeout = 120;       // max job execution time
    public $backoff = [5, 10, 20, 40]; // exponential retry delays

    public function __construct($rows, $progressId)
    {
        $this->rows = $rows;
        $this->progressId = $progressId;
    }

    /**
     * ======================================================
     * SAFE NETWORK/DB CALL WRAPPER
     * ======================================================
     */
    private function safeCall($callback)
    {
        try {
            return $callback();

        } catch (\Illuminate\Database\QueryException $e) {

            $message = $e->getMessage();

            // Network & DB failure detection
            if (
                str_contains($message, 'server has gone away') ||
                str_contains($message, 'Lost connection') ||
                str_contains($message, 'Connection refused') ||
                str_contains($message, 'MySQL server has gone away') ||
                str_contains($message, 'gone away')
            ) {
                Log::warning("NETWORK/DB FAILURE DETECTED — RETRYING", [
                    'progress_id' => $this->progressId,
                    'error' => $message
                ]);

                $this->release(10); // retry after 10 seconds
                return;
            }

            throw $e;
        }
    }

    /**
     * ======================================================
     * HANDLE CHUNK PROCESSING
     * ======================================================
     */
    public function handle()
    {
        $success = 0;
        $failed = 0;

        // Already saved IDs → avoids duplicates across chunks
        $existingOrderIds = DB::table('sales')->pluck('order_id')->toArray();
        $chunkOrderIds = [];

        $insertSales = [];
        $insertFailed = [];

        foreach ($this->rows as $row) {

            // Normalize keys (lowercase + underscore)
            $row = $this->normalizeRow($row);

            try {
                $orderId = $row['order_id'] ?? null;

                // Missing order_id
                if (!$orderId || trim($orderId) === '') {
                    $failed++;
                    Log::warning("Missing order_id", ['row' => $row]);
                    $insertFailed[] = $this->buildFailedRow($row, "Missing order_id");
                    continue;
                }

                // Duplicate inside chunk
                if (in_array($orderId, $chunkOrderIds)) {
                    $failed++;
                    Log::warning("Duplicate order_id in chunk", ['order_id' => $orderId]);
                    $insertFailed[] = $this->buildFailedRow($row, "Duplicate order_id in chunk");
                    continue;
                }

                // Duplicate in DB
                if (in_array($orderId, $existingOrderIds)) {
                    $failed++;
                    Log::warning("Duplicate order_id in DB", ['order_id' => $orderId]);
                    $insertFailed[] = $this->buildFailedRow($row, "Duplicate order_id in DB");
                    continue;
                }

                // VALID → add to sales insert list
                $insertSales[] = [
                    'uuid' => (string) Str::uuid(),
                    'order_id' => $row['order_id'],
                    'region' => $row['region'],
                    'country' => $row['country'],
                    'item_type' => $row['item_type'],
                    'sales_channel' => $row['sales_channel'],
                    'order_priority' => $row['order_priority'],
                    'order_date' => Carbon::parse($row['order_date']),
                    'ship_date' => Carbon::parse($row['ship_date']),
                    'units_sold' => $row['units_sold'],
                    'unit_price' => $row['unit_price'],
                    'unit_cost' => $row['unit_cost'],
                    'total_revenue' => $row['total_revenue'],
                    'total_cost' => $row['total_cost'],
                    'total_profit' => $row['total_profit'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $chunkOrderIds[] = $orderId;
                $success++;

            } catch (\Exception $e) {

                $failed++;

                Log::error("Row Error", [
                    'error' => $e->getMessage(),
                    'row' => $row
                ]);

                $insertFailed[] = $this->buildFailedRow($row, $e->getMessage());
            }
        }

        /**
         * ==========================
         * BATCH INSERT — SAFE
         * ==========================
         */
        $this->safeCall(function () use ($insertSales) {
            if (!empty($insertSales)) {
                DB::table('sales')->insert($insertSales);
            }
        });

        $this->safeCall(function () use ($insertFailed) {
            if (!empty($insertFailed)) {
                DB::table('failed_or_duplicate_orders')->insert($insertFailed);
            }
        });

        /**
         * ==========================
         * UPDATE PROGRESS
         * ==========================
         */
        $this->safeCall(function () use ($success, $failed) {
            DB::table('import_progress')->where('id', $this->progressId)->increment('processed_rows', count($this->rows));
            DB::table('import_progress')->where('id', $this->progressId)->increment('success_rows', $success);
            DB::table('import_progress')->where('id', $this->progressId)->increment('failed_rows', $failed);
        });

        /**
         * ==========================
         * MARK COMPLETE IF DONE
         * ==========================
         */
        $progress = DB::table('import_progress')->where('id', $this->progressId)->first();

        if ($progress->processed_rows >= $progress->total_rows) {

            $start = strtotime($progress->started_at);
            $end = time();
            $executionTime = gmdate("H:i:s", $end - $start);

            DB::table('import_progress')->where('id', $this->progressId)->update([
                'status' => 'completed',
                'finished_at' => now(),
                'execution_time' => $executionTime,
                'peak_memory_usage' =>
                    round(memory_get_peak_usage(true) / 1024 / 1024, 2) . " MB",
            ]);
        }

        Log::info("CHUNK SUMMARY", [
            'success' => $success,
            'failed' => $failed
        ]);
    }

    /**
     * ============================================
     * NORMALIZE CSV ROW KEYS
     * ============================================
     */
    private function normalizeRow($row)
    {
        $normalized = [];
        foreach ($row as $key => $value) {
            $key = strtolower(trim($key));
            $key = str_replace([' ', '-'], '_', $key);
            $normalized[$key] = $value;
        }
        return $normalized;
    }

    /**
     * ============================================
     * INSERT FAILED ROW FORMAT
     * ============================================
     */
    private function buildFailedRow($row, $reason)
    {
        return [
            'uuid' => (string) Str::uuid(),
            'order_id' => $row['order_id'] ?? null,
            'region' => $row['region'] ?? null,
            'country' => $row['country'] ?? null,
            'item_type' => $row['item_type'] ?? null,
            'sales_channel' => $row['sales_channel'] ?? null,
            'order_priority' => $row['order_priority'] ?? null,
            'order_date' => Carbon::parse($row['order_date'] ?? "") ?? null,
            'ship_date' => Carbon::parse($row['ship_date'] ?? "") ?? null,
            'units_sold' => $row['units_sold'] ?? null,
            'unit_price' => $row['unit_price'] ?? null,
            'unit_cost' => $row['unit_cost'] ?? null,
            'total_revenue' => $row['total_revenue'] ?? null,
            'total_cost' => $row['total_cost'] ?? null,
            'total_profit' => $row['total_profit'] ?? null,
            'error_reason' => $reason,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * ============================================
     * FINAL FAIL HANDLER (after retries)
     * ============================================
     */
    public function failed(\Throwable $exception)
    {
        Log::error("JOB FAILED PERMANENTLY", [
            'progress_id' => $this->progressId,
            'error' => $exception->getMessage()
        ]);

        DB::table('import_progress')->where('id', $this->progressId)->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
            'failed_at' => now()
        ]);
    }
}
