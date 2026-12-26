<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use App\Services\AddressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function __construct(private readonly AddressService $addresses)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()->addresses()->orderBy('id')->get();

        return response()->json([
            'success' => true,
            'addresses' => AddressResource::collection($addresses)->resolve(),
        ]);
    }

    public function show(Request $request, string $address): JsonResponse
    {
        return $this->respond($request->user()->addresses()->findOrFail($address));
    }

    public function store(Request $request): JsonResponse
    {
        $address = $this->addresses->save($request->user(), $this->details($request));

        return $this->respond($address, 'Address added.', 201);
    }

    public function update(Request $request, string $address): JsonResponse
    {
        $address = $this->addresses->save($request->user(), $this->details($request), $address);

        return $this->respond($address, 'Address updated.');
    }

    public function destroy(Request $request, string $address): JsonResponse
    {
        $this->addresses->delete($request->user(), $address);

        return response()->json(['success' => true, 'message' => 'Address removed.']);
    }

    private function details(Request $request): array
    {
        return $request->validate(...AddressService::validation());
    }

    private function respond($address, ?string $message = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'address' => (new AddressResource($address))->resolve(),
        ], $status);
    }
}
