<?php

namespace App\Http\Controllers\api\admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStoreRequest;
use App\Models\Store;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreStoreRequest $request)
    {
        $validated = $request->validated();

        $store = Store::find(Store::DEFAULT_STORE_ID);
        //  $store->update($validated);
        $store->update($validated);

        return response()->json($store->fresh());
    }

    public function storeTermOfService(Request $request)
    {
        $store = Store::find(Store::DEFAULT_STORE_ID);
        $store->update([Store::FIELD_TERMOFSERVICE => $request->get('termofservice')]);
        return response()->json($store->fresh());
    }

    /**
     * Display the specified resource.
     */
    public function show()
    {
        $store = Store::find(Store::DEFAULT_STORE_ID);
        return response()->json($store);
    }

    /**
     * Display the specified resource.
     */
    public function showTermOfService()
    {
        $store = Store::find(Store::DEFAULT_STORE_ID);
        return response()->json($store->termofservice);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Store $store)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Store $store)
    {
        //
    }
}
