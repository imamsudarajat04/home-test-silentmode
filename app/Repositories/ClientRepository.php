<?php

namespace App\Repositories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Collection;
use App\Exceptions\EmptyDataException;

class ClientRepository
{
    /**
     * @param array $data
     * @return Client
     */
    public static function createNewClient(array $data): Client
    {
        return Client::query()->create($data);
    }

    /**
     * @return Collection
     */
    public static function getAllClients(): Collection
    {
        return Client::query()->orderBy('created_at', 'desc')->get();
    }

    /**
     * @param string $id
     * @return Client
     * @throws EmptyDataException
     */
    public static function getClientById(string $id): Client
    {
        $client = Client::query()->find($id);

        if (!$client) {
            throw new EmptyDataException("Data not found");
        }

        return $client;
    }

    /**
     * @param array $attributes
     * @param array $values
     * @return Client
     */
    public static function updateOrCreateClient(array $attributes, array $values): Client
    {
        return Client::query()->updateOrCreate($attributes, $values);
    }
}