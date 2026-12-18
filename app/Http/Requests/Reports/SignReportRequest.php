<?php

namespace App\Http\Requests\Reports;

/**
 * The client signs on the phone. A draft is checked as if it were sent.
 */
class SignReportRequest extends CompleteReportRequest
{
    /**
     * Largest signature accepted, in characters of its data URL (about 700 KB).
     */
    private const MAX_SIGNATURE_LENGTH = 1_000_000;

    public function authorize(): bool
    {
        return $this->user()->can('sign', $this->report());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->completenessRules(),
            'signature' => ['required', 'string', 'starts_with:data:image/png;base64,', 'max:'.self::MAX_SIGNATURE_LENGTH],
            'signed_by' => ['required', 'string', 'max:120'],
            'send_email' => ['boolean'],
            'email' => ['nullable', 'required_if_accepted:send_email', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'signature.required' => __('The client has to sign.'),
            'signature.starts_with' => __('The signature could not be read. Sign again.'),
        ];
    }

    /**
     * The PNG of the signature, or null when it is not a valid image.
     */
    public function signaturePng(): ?string
    {
        $png = base64_decode(substr($this->string('signature')->toString(), strlen('data:image/png;base64,')), true);

        if ($png === false || @getimagesizefromstring($png) === false) {
            return null;
        }

        return $png;
    }
}
