<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\EcommerceClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StorefrontV1AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $cred = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $client = EcommerceClient::where('email', $cred['email'])->first();
        if (! $client || ! Hash::check($cred['password'], $client->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 422);
        }

        if ((int) $client->status === 0) {
            return response()->json(['message' => 'Account pending approval.'], 403);
        }

        return response()->json([
            'data' => [
                'user' => [
                    'id' => $client->id,
                    'client_id' => $client->client_id,
                    'name' => $client->username,
                    'email' => $client->email,
                ],
            ],
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'email' => ['required', 'email', 'max:190', 'unique:ecommerce_clients,email'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $nextCode = ((int) Client::max('code')) + 1;
        $client = Client::create([
            'name' => $data['name'],
            'code' => $nextCode,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? '0000000000',
            'country' => 'Bangladesh',
            'city' => 'Dhaka',
            'adresse' => 'N/A',
        ]);

        $ecom = EcommerceClient::create([
            'client_id' => $client->id,
            'username' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'status' => 1,
        ]);

        return response()->json([
            'data' => [
                'user' => [
                    'id' => $ecom->id,
                    'client_id' => $ecom->client_id,
                    'name' => $ecom->username,
                    'email' => $ecom->email,
                ],
            ],
        ], 201);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()]);
    }

    public function logout(): JsonResponse
    {
        return response()->json(['message' => 'Logged out.']);
    }
}
