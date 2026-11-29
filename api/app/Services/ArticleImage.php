<?php

namespace App\Services;

use Illuminate\Image\Image;
use Illuminate\Image\ImageException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ArticleImage
{
    public function store(Image $image): string
    {
        try {
            $path = $image
                ->orient()
                ->scale(2000, 2000)
                ->toWebp()
                ->quality(80)
                ->storePublicly('articles', 'public');
        } catch (ImageException) {
            throw ValidationException::withMessages([
                'image' => 'The image field must be an image.',
            ]);
        }

        if ($path === false) {
            throw new RuntimeException('The article image could not be stored.');
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
