<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

/**
 * A temporary folder the app can always write to. Under Apache on Windows the PHP
 * temporary folder (C:\Windows\Temp) is not writable, so spreadsheets are built here.
 */
class TemporaryFolder
{
    /**
     * @return non-empty-string
     */
    public static function path(): string
    {
        $path = storage_path().DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'tmp';
        File::ensureDirectoryExists($path);

        return $path;
    }
}
