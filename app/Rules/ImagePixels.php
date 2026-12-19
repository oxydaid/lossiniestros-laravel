<?php

namespace App\Rules;

use App\Services\MediaStorageService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Refuses pictures whose pixel count would exhaust memory when the server decodes them.
 * The file size cap does not help: a small, highly compressed file can still hold a huge picture.
 */
class ImagePixels implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $size = $value instanceof UploadedFile ? @getimagesize((string) $value->getRealPath()) : false;

        if ($size !== false && $size[0] * $size[1] > MediaStorageService::MAX_PIXELS) {
            $fail('Resolusi gambar terlalu besar (maksimal 16 megapiksel). Perkecil gambar lalu coba lagi.');
        }
    }
}
