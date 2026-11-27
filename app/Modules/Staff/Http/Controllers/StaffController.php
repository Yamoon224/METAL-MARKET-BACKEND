<?php

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Staff\Http\Requests\StoreStaffRequest;
use App\Modules\Staff\Http\Requests\UpdateStaffRequest;
use App\Modules\Staff\Http\Resources\StaffResource;
use App\Modules\Staff\Services\StaffService;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function __construct(private readonly StaffService $staffService) {}

    public function index()
    {
        return StaffResource::collection($this->staffService->all());
    }

    public function store(StoreStaffRequest $request)
    {
        $user = $this->staffService->create($request->validated());

        return (new StaffResource($user))->response()->setStatusCode(201);
    }

    public function update(UpdateStaffRequest $request, User $user)
    {
        return new StaffResource($this->staffService->update($request->user(), $user, $request->validated()));
    }

    public function destroy(Request $request, User $user)
    {
        $this->staffService->delete($request->user(), $user);

        return response()->noContent();
    }
}
