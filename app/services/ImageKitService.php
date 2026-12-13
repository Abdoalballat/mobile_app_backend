<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * من غير أي حزمة: بنكلّم ImageKit REST API مباشرة بـ Http client بتاع لارافيل.
 * محتاج بس IMAGEKIT_PRIVATE_KEY و IMAGEKIT_URL_ENDPOINT في الـ .env
 */
class ImageKitService
{
    private const UPLOAD_URL = 'https://upload.imagekit.io/api/v1/files/upload';
    private const API_URL    = 'https://api.imagekit.io/v1';

    /** @return array{file_id:string,url:string,thumbnail_url:string} */
    public function upload(UploadedFile $file, string $folder): array
    {
        $response = Http::withBasicAuth($this->privateKey(), '')
            ->timeout(30)
            ->attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
            ->post(self::UPLOAD_URL, [
                'fileName'          => Str::uuid() . '.' . $file->extension(),
                'folder'            => '/' . trim($folder, '/'),
                'useUniqueFileName' => 'true',
            ]);

        if ($response->failed()) {
            Log::error('ImageKit upload failed', ['status' => $response->status(), 'body' => $response->body()]);
            throw new RuntimeException('ImageKit upload failed: ' . ($response->json('message') ?? $response->status()));
        }

        $url = $response->json('url');

        return [
            'file_id'       => $response->json('fileId'),
            'url'           => $url,
            // الـ transformations بتتعمل بالـ URL، مفيش نسخ متخزنة
            'thumbnail_url' => $url . '?tr=w-400,h-300',
        ];
    }

    public function delete(string $fileId): bool
    {
        try {
            $response = Http::withBasicAuth($this->privateKey(), '')
                ->timeout(15)
                ->delete(self::API_URL . '/files/' . $fileId);

            if ($response->failed()) {
                Log::warning('ImageKit delete failed', ['file_id' => $fileId, 'status' => $response->status()]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('ImageKit delete exception', ['file_id' => $fileId, 'message' => $e->getMessage()]);
            return false;
        }
    }

    private function privateKey(): string
    {
        return config('services.imagekit.private_key')
            ?? throw new RuntimeException('IMAGEKIT_PRIVATE_KEY is not set.');
    }
}
