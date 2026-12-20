<?php

namespace App\Http\Controllers;

use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class SymptomsController extends Controller
{
    use ApiResponse;

    private function fields(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'severity' => 'required|in:mild,moderate,severe',
            'description' => 'nullable|string|max:1000',
            'date_recorded' => 'required|date|before_or_equal:now',
            'notes' => 'nullable|string|max:1000',
        ]);
    }

    public function index(Request $request)
    {
        return $this->successResponse($request->user()->symptoms()->latest('date_recorded')->get());
    }

    public function store(Request $request)
    {
        return $this->successResponse($request->user()->symptoms()->create($this->fields($request)), 'Observation enregistrée.', 201);
    }

    public function show(Request $request, $id)
    {
        return $this->successResponse($request->user()->symptoms()->findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $item = $request->user()->symptoms()->findOrFail($id);
        $item->update($this->fields($request));

        return $this->successResponse($item);
    }

    public function destroy(Request $request, $id)
    {
        $request->user()->symptoms()->findOrFail($id)->delete();

        return $this->successResponse(null, 'Observation supprimée.');
    }
}
