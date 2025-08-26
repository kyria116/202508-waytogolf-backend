<?php

namespace App\Http\Controllers\api\public;

use App\Http\Controllers\Controller;
use App\Models\Payment;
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
    public function store(Request $request) {}

    /**
     * Display the specified resource.
     */
    public function show(Store $store)
    {
        $data = Store::find(1);
        $data->opentimedesc = !empty($data->opentimedesc) ? nl2br($data->opentimedesc) : "";
        $data->usagepolicy = !empty($data->usagepolicy) ? nl2br($data->usagepolicy) : "";
        $data->termofservice = !empty($data->termofservice) ? nl2br($data->termofservice) : "";
        return response()->json($data);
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

    public function getReceiptIssueTypes()
    {

        $data = [
            ['code' => Payment::RECEIPT_ISSUE_TYPE_MEMBER, 'name' => '會員載具 Member'],
            ['code' => Payment::RECEIPT_ISSUE_TYPE_MOBILE_CARRIER_NUM, 'name' => '手機載具 Mobile Carrier Number'],
            ['code' => Payment::RECEIPT_ISSUE_TYPE_COMPANY_INVOICE, 'name' => '公司發票 Company Invoice'],
        ];
        return response()->json($data);
    }
}
