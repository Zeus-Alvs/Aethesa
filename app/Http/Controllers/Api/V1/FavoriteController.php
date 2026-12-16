<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FavoriteResource;
use App\Models\Favorite;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FavoriteController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $favorites = $user->favorites()->with('product')->latest()->get();

        return FavoriteResource::collection($favorites);
    }

    public function store(Request $request, Product $product): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $favorite = Favorite::firstOrCreate([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        return (new FavoriteResource($favorite->load('product')))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->favorites()->where('product_id', $product->id)->delete();

        return response()->json(status: 204);
    }

    public function clear(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->favorites()->delete();

        return response()->json(status: 204);
    }
}
