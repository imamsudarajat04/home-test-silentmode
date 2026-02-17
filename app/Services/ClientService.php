<?php

namespace App\Services;

use App\Repositories\ClientRepository;
use App\Enums\ClientStatus;
use Illuminate\Database\Eloquent\Collection;
use App\Exceptions\EmptyDataException;

class ClientService
{
    private $clientRepository;
    
    public function __construct(ClientRepository $clientRepository)
    {
        $this->clientRepository = $clientRepository;
    }
    
    /**
     * @param array $requestedData
     * @return array
     */
    public function registerClient(array $requestedData): array
    {
        try {
            // Use updateOrCreate to handle both new and existing clients
            $attributes = [];
            $values = [
                'name' => $requestedData['name'] ?? 'New Client',
                'location' => $requestedData['location'] ?? null,
                'status' => ClientStatus::ONLINE->name,
                'last_seen_at' => now(),
            ];

            // If ID is provided, use it as the unique identifier
            if (!empty($requestedData['id'])) {
                $attributes['id'] = $requestedData['id'];
                $values['id'] = $requestedData['id'];
            }

            $client = $this->clientRepository->updateOrCreateClient($attributes, $values);

            $response = [
                "success" => true,
                "data" => $client
            ];
        } catch (\Exception $e) {
            $response = [
                "success" => false,
                "message" => $e->getMessage()
            ];
        }

        return $response;
    }

    /**
     * @return Collection
     */
    public function getAllData(): Collection
    {
        return $this->clientRepository->getAllClients();
    }

    /**
     * @param string $id
     * @return array
     */
    public function getDataById(string $id): array
    {
        try {
            /** @var Client $client */
            $client = $this->clientRepository->getClientById($id);

            $response = [
                "success" => true,
                "data" => $client
            ];
        } catch (EmptyDataException $e) {
            $response = [
                "success" => false,
                "message" => $e->getMessage()
            ];
        } catch (\Exception $e) {
            $response = [
                "success" => false,
                "message" => $e->getMessage()
            ];
        }

        return $response;
    }
    /**
     * @param string $id
     * @return array
     */
    public function updateHeartbeat(string $id): array
    {
        try {
            /** @var Client $client */
            $client = $this->clientRepository->getClientById($id);
            $client->updateLastSeen();

            $response = [
                "success" => true
            ];
        } catch (\Exception $e) {
            $response = [
                "success" => false,
                "message" => $e->getMessage()
            ];
        }

        return $response;
    }

    /**
     * @param string $id
     * @return array
     */
    public function disconnectClient(string $id): array
    {
        try {
            /** @var Client $client */
            $client = $this->clientRepository->getClientById($id);
            $client->markOffline();

            $response = [
                "success" => true,
                "data" => $client
            ];
        } catch (\Exception $e) {
            $response = [
                "success" => false,
                "message" => $e->getMessage()
            ];
        }

        return $response;
    }
}