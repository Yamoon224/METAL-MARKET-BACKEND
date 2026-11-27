<?php

namespace App\Modules\Media\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageUploadService
{
    /**
     * @return array{path: string, url: string}
     */
    public function store(UploadedFile $image): array
    {
        $path = $image->storePubliclyAs(
            'images',
            bin2hex(random_bytes(16)).'.'.$image->guessExtension(),
            'public',
        );

        return [
            'path' => $path,
            'url' => url(Storage::disk('public')->url($path)),
        ];
    }
}
