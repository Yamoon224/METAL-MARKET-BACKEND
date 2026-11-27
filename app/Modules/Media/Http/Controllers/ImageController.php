<?php

namespace App\Modules\Media\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Media\Http\Requests\UploadImageRequest;
use App\Modules\Media\Services\ImageUploadService;

class ImageController extends Controller
{
    public function __construct(private readonly ImageUploadService $imageUploadService) {}

    public function store(UploadImageRequest $request)
    {
        return response()->json($this->imageUploadService->store($request->file('image')), 201);
    }
}
