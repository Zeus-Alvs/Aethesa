<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddToCartRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Http\Resources\CartItemResource;
use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $items = $user->carts()->with('product')->orderBy('id')->get();
        $total = round((float) $items->sum(function (Cart $item): float {
            return $item->product ? ((float) $item->product->price) * $item->quantity : 0.0;
        }), 2);

        return response()->json([
            'data' => CartItemResource::collection($items),
            'meta' => [
                'items_count' => (int) $items->sum('quantity'),
                'total_amount' => $total,
            ],
        ]);
    }

    public function store(AddToCartRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $productId = (int) $request->validated('product_id');
        $quantity = (int) ($request->validated('quantity') ?? 1);

        $item = Cart::query()
            ->where('user_id', $user->id)
            ->where('product_id', $productId)
            ->first();

        if ($item) {
            $item->increment('quantity', $quantity);
            $item->refresh();
        } else {
            $item = Cart::create([
                'user_id' => $user->id,
                'product_id' => $productId,
                'quantity' => $quantity,
            ]);
        }

        return (new CartItemResource($item->load('product')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateCartItemRequest $request, Product $product): CartItemResource|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $item = $user->carts()->where('product_id', $product->id)->first();

        if (! $item) {
            return response()->json(['message' => 'Item não encontrado no carrinho.'], 404);
        }

        $item->update(['quantity' => (int) $request->validated('quantity')]);

        return new CartItemResource($item->load('product'));
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->carts()->where('product_id', $product->id)->delete();

        return response()->json(status: 204);
    }

    public function clear(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->carts()->delete();

        return response()->json(status: 204);
    }
}
