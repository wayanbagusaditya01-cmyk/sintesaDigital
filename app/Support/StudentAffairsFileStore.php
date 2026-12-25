<?php

namespace App\Support;

use App\Models\Core\FileAsset;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class StudentAffairsFileStore
{
    public static function store(UploadedFile $file, User $user, string $directory): FileAsset
    {
        $path = $file->store($directory, 'public');
        if ($path === false) {
            throw new \RuntimeException('Berkas Kesiswaan gagal disimpan.');
        }

        try {
            return FileAsset::query()->create([
                'original_name' => $file->getClientOriginalName(),
                'storage_path' => $path,
                'disk' => 'public',
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'checksum' => hash_file('sha256', $file->getRealPath()),
                'uploaded_by' => $user->id,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }
    }
}
