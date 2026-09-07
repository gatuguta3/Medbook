<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $customers = Customer::orderBy('effective_priority', 'asc')
                            ->orderBy('arrival_time', 'asc')
                            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $customers
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'arrival_time' => 'required|date',
            'original_priority' => 'required|integer|min:1',
            'effective_priority' => 'required|integer|min:1',
            'status' => 'required|string|in:waiting,being_served,cancelled,completed' // Fixed: underscore
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Check for duplicate submission (same name within last 5 seconds)
        $duplicate = Customer::where('name', $request->name)
            ->where('arrival_time', '>=', Carbon::now()->subSeconds(5))
            ->where('status', 'waiting')
            ->first();

        if ($duplicate) {
            return response()->json([
                'success' => true,
                'message' => 'Customer already exists',
                'data' => $duplicate,
                'duplicate' => true
            ], 200);
        }

        $customer = Customer::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Customer created successfully',
            'data' => $customer
        ], 201);
    }
   
    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
