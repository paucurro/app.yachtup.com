<?php

namespace App\Actions\Attachments;

use App\Models\Attachment;
use App\Models\User;
use App\Services\UploadStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class StoreAttachments
{
    /**
     * Keep uploaded files on the private disk, under the job or report they belong to.
     *
     * @param  list<UploadedFile>  $files
     * @return list<Attachment>
     */
    public function handle(Model $owner, array $files, User $by): array
    {
        $folder = 'attachments/'.Str::kebab(class_basename($owner)).'/'.$owner->getKey();
        $stored = [];

        foreach ($files as $file) {
            $extension = strtolower($file->getClientOriginalExtension() ?: ($file->extension() ?? 'bin'));
            $path = UploadStorage::put($file, $folder, Str::uuid().'.'.$extension);

            $attachment = new Attachment([
                'disk' => 'local',
                'path' => $path,
                'name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => (int) $file->getSize(),
            ]);
            $attachment->uploaded_by = $by->id;
            $attachment->attachable()->associate($owner);
            $attachment->save();

            $stored[] = $attachment;
        }

        return $stored;
    }
}
