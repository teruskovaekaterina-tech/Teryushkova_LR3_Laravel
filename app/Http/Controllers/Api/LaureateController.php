<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LaureateResource;
use App\Models\Laureate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class LaureateController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $laureates = Laureate::with('user')->orderByDesc('created_at')->get();

        return LaureateResource::collection($laureates);
    }

    public function show(Laureate $laureate): LaureateResource
    {
        return new LaureateResource($laureate->load('user'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());

        $laureate = $request->user()->laureates()->create($data);

        return (new LaureateResource($laureate->load('user')))
            ->response()->setStatusCode(201);
    }

    public function update(Request $request, Laureate $laureate): LaureateResource
    {
        Gate::authorize('manage-laureate', $laureate);

        $data = $request->validate($this->rules(true));
        $laureate->update($data);

        return new LaureateResource($laureate->refresh()->load('user'));
    }

    private function rules(bool $updating = false): array
    {
        $required = $updating ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => [...$required, 'string', 'max:255'],
            'birth_date' => [...$required, 'date'],
            'citizenship' => [...$required, 'string', 'max:255'],
            'award_year' => [...$required, 'integer', 'between:1901,2100'],
            'works' => [...$required, 'array', 'min:1'],
            'works.*' => ['required', 'string', 'max:500'],
        ];
    }
}
