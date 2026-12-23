<?php

namespace App\Http\Controllers;

use App\Exceptions\ShopException;
use App\Http\Resources\ShopOfferResource;
use App\Services\Shop\ShopService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ShopController extends Controller
{
    public function index(Request $request, ShopService $shop): Response
    {
        return Inertia::render('Shop/Index', [
            'products' => ShopOfferResource::collection($shop->offers($request->user())),
        ]);
    }

    public function purchase(Request $request, string $product, ShopService $shop): RedirectResponse
    {
        abort_unless(array_key_exists($product, $shop->products()), 404);

        $validated = $request->validate(['purchased' => ['required', 'integer', 'min:0']]);

        try {
            $shop->purchase($request->user(), $product, (int) $validated['purchased']);
        } catch (ShopException $exception) {
            throw ValidationException::withMessages(['purchase' => __('shop.errors.'.$exception->reason)]);
        }

        return back()->with('purchased', ['product' => __("shop.products.{$product}.name")]);
    }
}
