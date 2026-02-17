<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FileDownloadJob;
use App\Services\FileDownloadService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class DownloadController extends Controller
{
    public function __construct(
        private FileDownloadService $downloadService
    ) {}

    /**
     * Trigger a file download from a client.
     */
    public function trigger(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => 'required|uuid|exists:clients,id',
            'file_path' => 'nullable|string|max:500',
        ]);

        try {
            $job = $this->downloadService->createDownloadJob(
                $validated['client_id'],
                $validated['file_path'] ?? null
            );

            // Broadcast download request to client via WebSocket
            $client = Client::findOrFail($validated['client_id']);
            
            broadcast(new \App\Events\DownloadRequested($client, $job));

            return response()->json([
                'success' => true,
                'data' => [
                    'job_id' => $job->job_id,
                    'client_id' => $client->id,
                    'file_path' => $job->file_path,
                    'status' => $job->status,
                    'created_at' => $job->created_at->toIso8601String(),
                ],
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to trigger download', [
                'client_id' => $validated['client_id'],
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get download job status.
     */
    public function show(string $jobId): JsonResponse
    {
        $job = FileDownloadJob::where('job_id', $jobId)->firstOrFail();
        $job->load('client');

        return response()->json([
            'success' => true,
            'data' => [
                'job_id' => $job->job_id,
                'client_id' => $job->client->id,
                'client_name' => $job->client->name,
                'file_path' => $job->file_path,
                'status' => $job->status,
                'progress' => $job->progress,
                'file_size' => $job->file_size,
                'downloaded_size' => $job->downloaded_size,
                'chunks_received' => $job->chunks_received,
                'chunks_total' => $job->chunks_total,
                'stored_path' => $job->stored_path,
                'error_message' => $job->error_message,
                'started_at' => $job->started_at?->toIso8601String(),
                'completed_at' => $job->completed_at?->toIso8601String(),
                'created_at' => $job->created_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * List all download jobs.
     */
    public function index(Request $request): JsonResponse
    {
        $query = FileDownloadJob::with('client');

        if ($request->has('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $limit = $request->input('limit', 50);
        $jobs = $query->orderBy('created_at', 'desc')->limit($limit)->get();

        return response()->json([
            'success' => true,
            'data' => $jobs->map(fn($job) => [
                'job_id' => $job->job_id,
                'client_id' => $job->client->id,
                'client_name' => $job->client->name,
                'file_path' => $job->file_path,
                'status' => $job->status,
                'progress' => $job->progress,
                'file_size' => $job->file_size,
                'downloaded_size' => $job->downloaded_size,
                'created_at' => $job->created_at->toIso8601String(),
            ]),
        ]);
    }

    /**
     * Cancel a download job.
     */
    public function cancel(string $jobId): JsonResponse
    {
        $job = FileDownloadJob::where('job_id', $jobId)->firstOrFail();

        if ($job->isCompleted()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot cancel completed job',
            ], 400);
        }

        try {
            $this->downloadService->cancelJob($job);

            // Broadcast cancellation to client
            broadcast(new \App\Events\DownloadCancelled($job));

            return response()->json([
                'success' => true,
                'message' => 'Download job cancelled successfully',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
