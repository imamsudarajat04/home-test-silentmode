<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\FileDownloadJob;
use App\Services\FileDownloadService;
use App\Services\ClientService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ClientAgentController extends Controller
{
    private ClientService $clientService;

    public function __construct(
        private FileDownloadService $downloadService,
        ClientService $clientService
    ) {
        $this->clientService = $clientService;
    }

    /**
     * Handle client registration.
     */
    public function handleClientRegister(Request $request)
    {
        $data = $request->all();
        
        $response = $this->clientService->registerClient($data);

        if (!$response['success']) {
             return response()->json(['success' => false, 'error' => $response['message']], 500);
        }

        /** @var Client $client */
        $client = $response['data'];

        Log::info('Client registered', [
            'id' => $client->id,
            'name' => $client->name,
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Handle download start acknowledgment from client.
     */
    public function handleDownloadStart(Request $request)
    {
        $data = $request->all();
        
        $job = FileDownloadJob::where('job_id', $data['job_id'])->first();
        
        if (!$job) {
            return response()->json(['success' => false, 'error' => 'Job not found'], 404);
        }

        $job->markProcessing($data['file_size'], $data['chunks_total']);

        Log::info('Download started', [
            'job_id' => $job->job_id,
            'file_size' => $data['file_size'],
            'chunks_total' => $data['chunks_total'],
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Handle file chunk upload from client.
     */
    public function handleDownloadChunk(Request $request)
    {
        $data = $request->all();
        
        $job = FileDownloadJob::where('job_id', $data['job_id'])->first();
        
        if (!$job) {
            return response()->json(['success' => false, 'error' => 'Job not found'], 404);
        }

        try {
            $this->downloadService->storeChunk(
                $job,
                $data['chunk_index'],
                $data['chunk_data']
            );

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            Log::error('Failed to store chunk', [
                'job_id' => $job->job_id,
                'chunk_index' => $data['chunk_index'],
                'error' => $e->getMessage(),
            ]);

            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Handle download completion from client.
     */
    public function handleDownloadComplete(Request $request)
    {
        $data = $request->all();
        
        $job = FileDownloadJob::where('job_id', $data['job_id'])->first();
        
        if (!$job) {
            return response()->json(['success' => false, 'error' => 'Job not found'], 404);
        }

        try {
            // Merge all chunks
            $storedPath = $this->downloadService->mergeChunks($job);

            // Verify file integrity
            if (!$this->downloadService->verifyFile($job, $storedPath)) {
                throw new \Exception('File verification failed');
            }

            $job->markCompleted($storedPath);

            Log::info('Download completed', [
                'job_id' => $job->job_id,
                'stored_path' => $storedPath,
            ]);

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            $job->markFailed($e->getMessage());

            Log::error('Download failed', [
                'job_id' => $job->job_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Handle download error from client.
     */
    public function handleDownloadError(Request $request)
    {
        $data = $request->all();
        
        $job = FileDownloadJob::where('job_id', $data['job_id'])->first();
        
        if (!$job) {
            return response()->json(['success' => false, 'error' => 'Job not found'], 404);
        }

        $job->markFailed($data['error']);

        Log::error('Download error reported by client', [
            'job_id' => $job->job_id,
            'error' => $data['error'],
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Handle client heartbeat.
     */
    public function handleHeartbeat(Request $request)
    {
        $data = $request->all();
        
        $this->clientService->updateHeartbeat($data['id']);

        return response()->json(['success' => true]);
    }

    /**
     * Handle client disconnect.
     */
    public function handleClientDisconnect(Request $request)
    {
        $data = $request->all();
        
        $response = $this->clientService->disconnectClient($data['id']);
        
        if ($response['success']) {
            Log::info('Client disconnected', [
                'id' => $data['id'],
            ]);
        }

        return response()->json(['success' => true]);
    }
}
