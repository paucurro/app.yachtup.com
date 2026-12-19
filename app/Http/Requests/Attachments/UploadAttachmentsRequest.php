<?php

namespace App\Http\Requests\Attachments;

use App\Http\Requests\FormRequest;
use App\Models\Attachment;
use Illuminate\Http\UploadedFile;

/**
 * Several photos or PDFs at once, 20 MB each at most. Photos are already reduced to
 * 1600 px in the browser before they are sent.
 */
abstract class UploadAttachmentsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['file', 'max:'.Attachment::MAX_KILOBYTES, 'extensions:'.implode(',', Attachment::EXTENSIONS), 'mimetypes:'.implode(',', Attachment::MIME_TYPES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'files.*.max' => __('Each file can be 20 MB at most.'),
            'files.*.extensions' => __('Only photos and PDF files can be attached.'),
            'files.*.mimetypes' => __('Only photos and PDF files can be attached.'),
        ];
    }

    /**
     * @return list<UploadedFile>
     */
    public function uploadedFiles(): array
    {
        return array_values(array_filter((array) $this->file('files', []), fn (mixed $file) => $file instanceof UploadedFile));
    }
}
