<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class AppController extends Controller
{
    public function index(): View
    {
        $novidades = Product::query()->latest('created_at')->take(6)->get();
        $destaques = Product::query()->orderByDesc('sold_count')->take(4)->get();

        return view('home', [
            'novidades' => $novidades,
            'destaques' => $destaques,
            'usuario' => Auth::user(),
        ]);
    }
}
