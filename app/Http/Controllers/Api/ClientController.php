<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\Clients\StoreClientRequest;
use App\Services\ClientService;
use App\Http\Resources\Clients\ClientResourceCollection;
use App\Http\Resources\Clients\ClientResource;

class ClientController extends Controller
{
    public function __construct()
    {
        $this->responseMessage = [
            "register" => "Client registered successfully",
            "index"    => "Client list retrieved successfully",
            "show"     => "Client retrieved successfully",
        ];
    }

    /**
     * @param ClientService $service
     * @param StoreClientRequest $request
     * @return JsonResponse
     */
    public function register(ClientService $service, StoreClientRequest $request): JsonResponse
    {
        $response = $service->registerClient($request->validated());
        return response()->json([
            'success' => $response['success'],
            'message' => $this->getResponseMessage(__FUNCTION__)
        ]);
    }

    /**
     * @param ClientService $service
     * @return JsonResponse
     */
    public function index(ClientService $service): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new ClientResourceCollection($service->getAllData()),
            'message' => $this->getResponseMessage(__FUNCTION__)
        ]);
    }

    /**
     * @param ClientService $service
     * @param string $id
     * @return JsonResponse
     */
    public function show(ClientService $service, string $id): JsonResponse
    {
        $response = $service->getDataById($id);
        if ($this->isJsonError($response)) return $this->getJsonErrorResponse();

        return response()->json([
            'success' => $response['success'],
            'data' => new ClientResource($response['data']),
            'message' => $this->getResponseMessage(__FUNCTION__)
        ]);
    }
}
