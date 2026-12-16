<?php

namespace App\Providers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use App\Policies\OrderPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Order::class, OrderPolicy::class);

        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $email = strtolower((string) $request->input('email', ''));

            return Limit::perMinute(10)->by($email.'|'.$request->ip());
        });

        View::composer(['layout', 'home'], function (\Illuminate\View\View $view): void {
            /** @var User|null $usuario */
            $usuario = Auth::user();

            $carrinho = collect();
            $favorito = collect();
            $total = 0.0;

            if ($usuario) {
                $carrinho = $usuario->carts()->with('product')->get();
                $favorito = $usuario->favorites()->with('product')->get();
                $total = round((float) $carrinho->sum(function (Cart $item): float {
                    return $item->product ? ((float) $item->product->price) * $item->quantity : 0.0;
                }), 2);
            }

            $view->with([
                'usuario' => $usuario,
                'carrinho' => $carrinho,
                'favorito' => $favorito,
                'total' => number_format($total, 2, ',', '.'),
            ]);
        });
    }
}
