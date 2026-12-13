<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use ImageKit\ImageKit;
use RuntimeException;

/**
 * composer require imagekit/imagekit
 * راجع توثيق الـ SDK بتاع النسخة اللي نزلتها (أسماء الميثودز ممكن تختلف بين النسخ).
 */
class ImageKitService
{
    private ?ImageKit $client = null;

    private function client(): ImageKit
    {
        return $this->client ??= new ImageKit(
            config('services.imagekit.public_key'),
            config('services.imagekit.private_key'),
            config('services.imagekit.url_endpoint'),
        );
    }

    /** @return array{file_id:string,url:string,thumbnail_url:string} */
    public function upload(UploadedFile $file, string $folder): array
    {
        $response = $this->client()->uploadFile([
            'file'              => base64_encode(file_get_contents($file->getRealPath())),
            'fileName'          => Str::uuid() . '.' . $file->extension(),
            'folder'            => $folder,
            'useUniqueFileName' => true,
        ]);

        if (! empty($response->error)) {
            throw new RuntimeException('ImageKit upload failed: ' . ($response->error->message ?? 'unknown error'));
        }

        $result = $response->result;

        return [
            'file_id'       => $result->fileId,
            'url'           => $result->url,
            // الـ transformations بتتعمل بالـ URL، مفيش نسخ متخزنة
            'thumbnail_url' => $result->url . '?tr=w-400,h-300',
        ];
    }

    public function delete(string $fileId): bool
    {
        try {
            $response = $this->client()->deleteFile($fileId);

            if (! empty($response->error)) {
                Log::warning('ImageKit delete failed', ['file_id' => $fileId, 'error' => $response->error]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('ImageKit delete exception', ['file_id' => $fileId, 'message' => $e->getMessage()]);
            return false;
        }
    }
}
