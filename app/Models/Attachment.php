<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * A photo or PDF kept on the private disk and served only through the app.
 *
 * @property int $id
 * @property string $attachable_type
 * @property int $attachable_id
 * @property string $disk
 * @property string $path
 * @property string $name
 * @property string $mime_type
 * @property int $size
 * @property int|null $uploaded_by
 * @property CarbonImmutable $created_at
 * @property-read Model $attachable
 * @property-read User|null $uploader
 */
#[Fillable(['disk', 'path', 'name', 'mime_type', 'size'])]
class Attachment extends Model
{
    /**
     * Largest file accepted, in kilobytes (20 MB).
     */
    public const MAX_KILOBYTES = 20480;

    /**
     * File extensions accepted: photos (also from iPhones) and PDF.
     */
    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif', 'pdf'];

    /**
     * Content types accepted, as read from the file itself (the name can lie). They are
     * also the only ones the app shows in the browser; anything else is downloaded.
     */
    public const MIME_TYPES = [
        'image/jpeg', 'image/png', 'image/webp',
        'image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence',
        'application/pdf',
    ];

    protected static function booted(): void
    {
        // The file goes with its record.
        static::deleted(fn (Attachment $attachment) => Storage::disk($attachment->disk)->delete($attachment->path));
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    /**
     * Whether the browser may open it in place: only photos and PDFs, never HTML or scripts.
     */
    public function opensInBrowser(): bool
    {
        return in_array($this->mime_type, self::MIME_TYPES, true);
    }
}
