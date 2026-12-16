<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $userId = (int) $request->user()?->getKey();

        $existing = Cart::query()
            ->where('user_id', $userId)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            Cart::create([
                'user_id' => $userId,
                'product_id' => $product->id,
                'quantity' => 1,
            ]);
        }

        return back()->with('sucesso', 'Carrinho atualizado!');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        Cart::query()
            ->where('user_id', $request->user()?->getKey())
            ->where('product_id', $product->id)
            ->delete();

        return back()->with('sucesso', 'Produto removido!');
    }

    public function clear(Request $request): RedirectResponse
    {
        Cart::query()
            ->where('user_id', $request->user()?->getKey())
            ->delete();

        return back()->with('sucesso', 'Carrinho limpo!');
    }
}
