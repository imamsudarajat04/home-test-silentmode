#!/usr/bin/env php
<?php

/**
 * Client Agent for File Download System
 * 
 * This script runs on on-premise clients to handle file download requests
 * from the cloud server.
 */

// Configuration
const SERVER_URL = 'http://localhost:8000';
const CLIENT_ID = '9d1f8c2a-3b4e-4f5a-8c9d-1e2f3a4b5c6d'; // Fixed UUID for this client
const CLIENT_NAME = 'Restaurant Branch 1';
const CLIENT_LOCATION = 'Jakarta';
const CHUNK_SIZE = 1048576; // 1MB
const HEARTBEAT_INTERVAL = 30; // seconds
const POLL_INTERVAL = 2; // seconds

class ClientAgent
{
    private bool $running = true;
    private ?string $clientId = null;

    public function __construct()
    {
        // Handle shutdown signals
        pcntl_signal(SIGINT, [$this, 'handleShutdown']);
        pcntl_signal(SIGTERM, [$this, 'handleShutdown']);
    }

    public function run(): void
    {
        echo "Client Agent Starting...\n";
        echo "Client ID: " . CLIENT_ID . "\n";
        echo "Server URL: " . SERVER_URL . "\n";

        // Register with server
        if (!$this->registerClient()) {
            echo "✗ Failed to register client\n";
            return;
        }

        echo "✓ Client registered successfully\n";
        echo "Listening for download requests...\n";
        echo "Press Ctrl+C to stop\n\n";

        $lastHeartbeat = time();
        $lastJobCheck = time();

        // Main loop
        while ($this->running) {
            pcntl_signal_dispatch();

            $now = time();

            // Send heartbeat
            if ($now - $lastHeartbeat >= HEARTBEAT_INTERVAL) {
                $this->sendHeartbeat();
                $lastHeartbeat = $now;
            }

            // Check for new jobs
            if ($now - $lastJobCheck >= POLL_INTERVAL) {
                $this->checkForNewJobs();
                $lastJobCheck = $now;
            }

            sleep(1);
        }

        $this->disconnect();
    }

    private function registerClient(): bool
    {
        echo "Registering client with server...\n";
        
        $response = $this->httpPost('/api/agent/register', [
            'id' => CLIENT_ID,
            'name' => CLIENT_NAME,
            'location' => CLIENT_LOCATION,
        ]);

        return $response !== null && ($response['success'] ?? false);
    }

    private function sendHeartbeat(): void
    {
        $this->httpPost('/api/agent/heartbeat', [
            'id' => CLIENT_ID,
        ]);
    }

    private function checkForNewJobs(): void
    {
        // Poll server for pending jobs
        $response = $this->httpGet('/api/downloads?client_id=' . CLIENT_ID . '&status=PENDING&limit=1');
        
        if ($response && isset($response['data']) && count($response['data']) > 0) {
            $job = $response['data'][0];
            echo "\n📥 New download request received\n";
            echo "Job ID: {$job['job_id']}\n";
            echo "File: {$job['file_path']}\n";
            
            $this->handleDownloadRequest($job);
        }
    }

    private function handleDownloadRequest(array $job): void
    {
        $filePath = $job['file_path'];
        
        // Expand environment variables
        $filePath = str_replace('$HOME', getenv('HOME'), $filePath);
        
        if (!file_exists($filePath)) {
            echo "✗ File not found: $filePath\n";
            $this->sendError($job['job_id'], "File not found: $filePath");
            return;
        }

        $fileSize = filesize($filePath);
        $chunksTotal = (int) ceil($fileSize / CHUNK_SIZE);

        echo "File size: " . $this->formatBytes($fileSize) . "\n";
        echo "Chunks: $chunksTotal\n";

        // Notify server that download is starting
        $this->httpPost('/api/agent/download/start', [
            'job_id' => $job['job_id'],
            'file_size' => $fileSize,
            'chunks_total' => $chunksTotal,
        ]);

        // Upload file in chunks
        $handle = fopen($filePath, 'rb');
        $chunkIndex = 1; // Start from 1 to match server expectation

        echo "Uploading";

        while (!feof($handle)) {
            $chunkData = fread($handle, CHUNK_SIZE);
            $encodedData = base64_encode($chunkData);

            $this->httpPost('/api/agent/download/chunk', [
                'job_id' => $job['job_id'],
                'chunk_index' => $chunkIndex,
                'chunk_data' => $encodedData,
            ]);

            $chunkIndex++;
            
            // Progress indicator
            if ($chunkIndex % 10 == 0) {
                echo ".";
            }
        }

        fclose($handle);
        echo " Done!\n";

        // Notify server that upload is complete
        $this->httpPost('/api/agent/download/complete', [
            'job_id' => $job['job_id'],
        ]);

        echo "✓ Upload completed successfully\n\n";
    }

    private function sendError(string $jobId, string $error): void
    {
        $this->httpPost('/api/agent/download/error', [
            'job_id' => $jobId,
            'error' => $error,
        ]);
    }

    private function disconnect(): void
    {
        echo "\nDisconnecting from server...\n";
        
        $this->httpPost('/api/agent/disconnect', [
            'id' => CLIENT_ID,
        ]);

        echo "✓ Disconnected\n";
    }

    private function httpPost(string $endpoint, array $data): ?array
    {
        $ch = curl_init(SERVER_URL . $endpoint);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return json_decode($response, true);
        }

        return null;
    }

    private function httpGet(string $endpoint): ?array
    {
        $ch = curl_init(SERVER_URL . $endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return json_decode($response, true);
        }

        return null;
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function handleShutdown(): void
    {
        $this->running = false;
    }
}

// Run the agent
$agent = new ClientAgent();
$agent->run();
