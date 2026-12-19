<?php

namespace App\Http\Requests\ClientImports;

use App\Http\Requests\FormRequest;
use App\Models\Client;
use Illuminate\Http\UploadedFile;

class UploadClientImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Client::class);
    }

    /**
     * Only XLSX, as Factusol exports it.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:10240', 'extensions:xlsx', 'mimes:xlsx'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.extensions' => __('Choose the XLSX file exported from Factusol.'),
            'file.mimes' => __('Choose the XLSX file exported from Factusol.'),
        ];
    }

    /**
     * The validated XLSX file.
     */
    public function upload(): UploadedFile
    {
        $file = $this->file('file');

        abort_unless($file instanceof UploadedFile, 422);

        return $file;
    }
}
