<?php

namespace App\Http\Controllers\Api;

use App\Models\Upload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UploadController extends ApiController
{
    public function store(Request $request): JsonResponse
    {
        $category = $request->input('category', 'image');
        $fileRule = $this->fileRule($category);

        $data = $request->validate([
            'category' => ['nullable', Rule::in([
                'image',
                'profile',
                'event',
                'project',
                'gallery',
                'prompt',
                'document',
                'event_file',
            ])],
            'file' => $fileRule,
        ]);

        $file = $data['file'];
        $safeCategory = $data['category'] ?? 'image';
        $optimized = $this->storeOptimizedImage($file, $safeCategory);

        $path = $optimized['path'] ?? $file->store('uploads/'.$safeCategory, 'public');
        $url = Storage::disk('public')->url($path);
        $imageSize = $this->imageSize($file->getPathname());
        $storedSize = Storage::disk('public')->size($path);

        $upload = Upload::create([
            'user_id' => $request->user()->id,
            'disk' => 'public',
            'path' => $path,
            'url' => $url,
            'category' => $safeCategory,
            'visibility' => 'public',
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $optimized ? 'image/webp' : $file->getClientMimeType(),
            'size' => $storedSize,
            'original_size' => $file->getSize(),
            'width' => $optimized['width'] ?? ($imageSize[0] ?? null),
            'height' => $optimized['height'] ?? ($imageSize[1] ?? null),
            'is_optimized' => (bool) $optimized,
            'metadata' => [
                'originalMimeType' => $file->getClientMimeType(),
                'extension' => $file->getClientOriginalExtension(),
            ],
        ]);

        return $this->data([
            'id' => $upload->id,
            'url' => $upload->url,
            'path' => $upload->path,
            'category' => $upload->category,
            'mimeType' => $upload->mime_type,
            'size' => $upload->size,
            'originalSize' => $upload->original_size,
            'width' => $upload->width,
            'height' => $upload->height,
            'optimized' => $upload->is_optimized,
            'originalName' => $upload->original_name,
        ], 201);
    }

    private function fileRule(?string $category): array
    {
        return match ($category) {
            'prompt' => ['required', 'file', 'mimes:md,txt', 'max:2048'],
            'document', 'event_file' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,gif,webp', 'max:10240'],
            default => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        };
    }

    private function storeOptimizedImage($file, string $category): ?array
    {
        $mimeType = $file->getMimeType();
        if (! extension_loaded('gd') || ! in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        $source = match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($file->getPathname()),
            'image/png' => @imagecreatefrompng($file->getPathname()),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file->getPathname()) : null,
            default => null,
        };

        if (! $source) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $maxDimension = 1920;
        $scale = min(1, $maxDimension / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        $relativePath = 'uploads/'.$category.'/'.Str::uuid().'.webp';
        $absolutePath = Storage::disk('public')->path($relativePath);
        if (! is_dir(dirname($absolutePath))) {
            mkdir(dirname($absolutePath), 0755, true);
        }

        $saved = function_exists('imagewebp') && imagewebp($target, $absolutePath, 82);
        imagedestroy($source);
        imagedestroy($target);

        if (! $saved) {
            return null;
        }

        return [
            'path' => $relativePath,
            'width' => $targetWidth,
            'height' => $targetHeight,
        ];
    }

    private function imageSize(string $path): ?array
    {
        $size = @getimagesize($path);

        return $size ? [$size[0], $size[1]] : null;
    }
}
