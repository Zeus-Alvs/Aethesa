<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\User;
use App\Services\CancelOrderService;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $orders = $user->orders()
            ->with('items')
            ->latest()
            ->paginate(15);

        return OrderResource::collection($orders);
    }

    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load('items'));
    }

    public function store(CheckoutRequest $request, CheckoutService $checkoutService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $order = $checkoutService->execute($user, $request->resolvedIdempotencyKey());

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function cancel(Order $order, CancelOrderService $cancelOrderService): OrderResource
    {
        Gate::authorize('cancel', $order);

        $cancelled = $cancelOrderService->execute($order);

        return new OrderResource($cancelled);
    }
}
