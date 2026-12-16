<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $userId = (int) $request->user()?->getKey();

        $existing = Favorite::query()
            ->where('user_id', $userId)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            Favorite::create([
                'user_id' => $userId,
                'product_id' => $product->id,
            ]);
        }

        return back()->with('sucesso', 'Lista de desejos atualizada!');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        Favorite::query()
            ->where('user_id', $request->user()?->getKey())
            ->where('product_id', $product->id)
            ->delete();

        return back()->with('sucesso', 'Produto desfavoritado!');
    }

    public function clear(Request $request): RedirectResponse
    {
        Favorite::query()
            ->where('user_id', $request->user()?->getKey())
            ->delete();

        return back()->with('sucesso', 'Favoritos limpos!');
    }
}
