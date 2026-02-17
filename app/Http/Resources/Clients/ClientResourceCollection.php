<?php

namespace App\Http\Resources\Clients;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use App\Models\Client;

class ClientResourceCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        return parent::toArray($request);
        // return $this->collection->transform(function (Client $client) {
        //     return [
        //         'id' => $client->id,
        //         'name' => $client->name,
        //         'location' => $client->location,
        //         'status' => $client->status,
        //         'last_seen_at' => $client->last_seen_at?->toIso8601String(),
        //         'created_at' => $client->created_at->toIso8601String(),
        //     ];
        // })->toArray();
    }
}
