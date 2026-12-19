<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Copies an upload to the private disk. Laravel's storeAs() opens the upload by its real
 * path, which comes back empty under Apache on Windows (C:\Windows\Temp); the plain path
 * works there and everywhere else.
 */
class UploadStorage
{
    /**
     * @return string the path on the private disk
     */
    public static function put(UploadedFile $file, string $folder, string $name): string
    {
        $path = trim($folder, '/').'/'.$name;
        $stream = fopen($file->getPathname(), 'rb');

        if ($stream === false) {
            throw new RuntimeException("The upload {$file->getClientOriginalName()} can not be read.");
        }

        try {
            Storage::disk('local')->writeStream($path, $stream);
        } finally {
            fclose($stream);
        }

        return $path;
    }
}
