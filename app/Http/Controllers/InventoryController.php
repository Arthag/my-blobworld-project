<?php

namespace App\Http\Controllers;

use App\Http\Resources\InventoryItemResource;
use App\Services\Economy\InventoryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(Request $request, InventoryService $inventory): Response
    {
        return Inertia::render('Inventory/Index', [
            'items' => InventoryItemResource::collection($inventory->stacks($request->user())),
        ]);
    }
}
