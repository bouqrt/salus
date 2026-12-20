<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class DoctorController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        return $this->search($request);
    }

    public function search(Request $request)
    {
        $fields = $request->validate(['specialty' => 'nullable|string|max:100', 'city' => 'nullable|string|max:100', 'name' => 'nullable|string|max:100']);
        $query = Doctor::orderBy('name');
        foreach (array_filter($fields) as $field => $value) {
            $query->where($field, 'like', '%'.$value.'%');
        }

        return $this->successResponse($query->get());
    }

    public function show($id)
    {
        return $this->successResponse(Doctor::findOrFail($id));
    }
}
