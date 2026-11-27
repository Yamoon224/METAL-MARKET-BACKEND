<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Http\Requests\StoreOrderRequest;
use App\Modules\Orders\Http\Resources\OrderResource;
use App\Modules\Orders\Services\OrderService;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function store(StoreOrderRequest $request)
    {
        $data = $request->validated();
        $items = $data['items'];
        unset($data['items']);

        $order = $this->orderService->createFromCart($data, $items);
        $whatsappLink = $this->orderService->buildWhatsappLink($order);

        return (new OrderResource($order))
            ->additional(['whatsapp_link' => $whatsappLink])
            ->response()
            ->setStatusCode(201);
    }
}
