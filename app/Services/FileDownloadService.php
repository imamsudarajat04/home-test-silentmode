<?php

namespace App\Services;

use App\Models\Client;
use App\Models\FileDownloadJob;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class FileDownloadService
{
    const CHUNK_SIZE = 1048576; // 1MB
    const DEFAULT_FILE_PATH = '$HOME/file_to_download.txt';

    /**
     * Create a new download job.
     */
    public function createDownloadJob(string $clientId, ?string $filePath = null): FileDownloadJob
    {
        $client = Client::where('id', $clientId)->firstOrFail();

        if (!$client->isOnline()) {
            throw new \Exception("Client {$clientId} is not online");
        }

        $job = FileDownloadJob::create([
            'client_id' => $client->id,
            'file_path' => $filePath ?? self::DEFAULT_FILE_PATH,
            'status' => 'pending',
        ]);

        Log::info("Download job created", [
            'job_id' => $job->job_id,
            'client_id' => $clientId,
            'file_path' => $job->file_path,
        ]);

        return $job;
    }

    /**
     * Get chunk storage path for a job.
     */
    public function getChunkPath(FileDownloadJob $job, int $chunkIndex): string
    {
        $client = $job->client;
        return "downloads/{$client->id}/{$job->job_id}/chunks/chunk_" . str_pad($chunkIndex, 5, '0', STR_PAD_LEFT) . ".bin";
    }

    /**
     * Get final file storage path for a job.
     */
    public function getFinalPath(FileDownloadJob $job): string
    {
        $client = $job->client;
        $filename = basename($job->file_path);
        return "downloads/{$client->id}/{$job->job_id}/{$filename}";
    }

    /**
     * Store a file chunk.
     */
    public function storeChunk(FileDownloadJob $job, int $chunkIndex, string $chunkData): void
    {
        $chunkPath = $this->getChunkPath($job, $chunkIndex);
        
        // Decode base64 data
        $decodedData = base64_decode($chunkData);
        
        // Store chunk
        Storage::put($chunkPath, $decodedData);
        
        // Update job progress
        $job->updateProgress(strlen($decodedData));

        Log::debug("Chunk stored", [
            'job_id' => $job->job_id,
            'chunk_index' => $chunkIndex,
            'chunk_size' => strlen($decodedData),
            'progress' => $job->fresh()->progress,
        ]);
    }

    /**
     * Merge all chunks into final file.
     */
    public function mergeChunks(FileDownloadJob $job): string
    {
        $finalPath = $this->getFinalPath($job);
        $client = $job->client;
        $chunkDir = "downloads/{$client->id}/{$job->job_id}/chunks";

        // Create temporary file for merging
        $tempFile = tmpfile();
        $tempPath = stream_get_meta_data($tempFile)['uri'];

        try {
            // Merge all chunks in order
            for ($i = 1; $i <= $job->chunks_total; $i++) {
                $chunkPath = $this->getChunkPath($job, $i);
                
                if (!Storage::exists($chunkPath)) {
                    throw new \Exception("Missing chunk {$i} of {$job->chunks_total}");
                }

                $chunkContent = Storage::get($chunkPath);
                fwrite($tempFile, $chunkContent);
            }

            // Rewind and store final file
            rewind($tempFile);
            Storage::put($finalPath, stream_get_contents($tempFile));

            // Clean up chunks
            Storage::deleteDirectory($chunkDir);

            Log::info("Chunks merged successfully", [
                'job_id' => $job->job_id,
                'final_path' => $finalPath,
                'file_size' => Storage::size($finalPath),
            ]);

            return $finalPath;

        } finally {
            fclose($tempFile);
        }
    }

    /**
     * Verify file integrity.
     */
    public function verifyFile(FileDownloadJob $job, string $storedPath): bool
    {
        $actualSize = Storage::size($storedPath);
        $expectedSize = $job->file_size;

        if ($actualSize !== $expectedSize) {
            Log::error("File size mismatch", [
                'job_id' => $job->job_id,
                'expected' => $expectedSize,
                'actual' => $actualSize,
            ]);
            return false;
        }

        return true;
    }

    /**
     * Cancel a download job.
     */
    public function cancelJob(FileDownloadJob $job, string $reason = 'Cancelled by user'): void
    {
        $job->markCancelled($reason);

        // Clean up any stored chunks
        $client = $job->client;
        $jobDir = "downloads/{$client->id}/{$job->job_id}";
        
        if (Storage::exists($jobDir)) {
            Storage::deleteDirectory($jobDir);
        }

        Log::info("Download job cancelled", [
            'job_id' => $job->job_id,
            'reason' => $reason,
        ]);
    }
}
