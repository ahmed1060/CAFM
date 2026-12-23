<?php

namespace App\Support\Uploads;

use App\Rules\AllowedUpload;
use finfo;
use Illuminate\Http\UploadedFile;

/**
 * Allowed upload types, checked by file content and never by the client's name (SEC-04).
 *
 * Each kind lists the canonical extensions it accepts. A stored file always gets a
 * server-generated name and the extension of its detected type.
 */
final class UploadKind
{
    /** Photos: corrective and PPM completion, incidents. */
    public const IMAGE = 'image';

    /** Documents. */
    public const DOCUMENT = 'document';

    /** General media (temporary uploads and asset media): images or documents. */
    public const MEDIA = 'media';

    private const EXTENSIONS = [
        self::IMAGE => ['jpg', 'png', 'webp', 'heic'],
        self::DOCUMENT => ['pdf'],
        self::MEDIA => ['jpg', 'png', 'webp', 'heic', 'pdf'],
    ];

    /** Maximum size per kind, in kilobytes (Laravel's `max` unit). */
    private const MAX_KILOBYTES = [
        self::IMAGE => 20480,
        self::DOCUMENT => 20480,
        self::MEDIA => 20480,
    ];

    private const MIME_TO_EXTENSION = [
        'image/jpeg' => 'jpg',
        'image/pjpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/heic' => 'heic',
        'image/heif' => 'heic',
        'image/heic-sequence' => 'heic',
        'image/heif-sequence' => 'heic',
        'application/pdf' => 'pdf',
    ];

    /** ISO base media brands used by HEIC/HEIF photos, for libmagic builds that don't know them. */
    private const HEIF_BRANDS = ['heic', 'heix', 'hevc', 'hevx', 'heim', 'heis', 'mif1', 'msf1'];

    /**
     * @return array<int, string>
     */
    public static function extensions(string $kind): array
    {
        return self::EXTENSIONS[$kind] ?? [];
    }

    public static function maxKilobytes(string $kind): int
    {
        return self::MAX_KILOBYTES[$kind] ?? 0;
    }

    /**
     * The canonical extension of the file's detected content type, or null when the type is not one we accept.
     */
    public static function detect(string $absolutePath): ?string
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            return null;
        }

        $head = (string) file_get_contents($absolutePath, false, null, 0, 16);
        if (strlen($head) >= 12 && substr($head, 4, 4) === 'ftyp'
            && in_array(substr($head, 8, 4), self::HEIF_BRANDS, true)) {
            return 'heic';
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($absolutePath);

        return is_string($mime) ? (self::MIME_TO_EXTENSION[strtolower($mime)] ?? null) : null;
    }

    /**
     * The canonical extension when the file is allowed for the kind, otherwise null.
     */
    public static function allowedExtension(string $absolutePath, string $kind): ?string
    {
        $extension = self::detect($absolutePath);

        return $extension !== null && in_array($extension, self::extensions($kind), true) ? $extension : null;
    }

    public static function allowedUploadExtension(UploadedFile $file, string $kind): ?string
    {
        if (! $file->isValid()) {
            return null;
        }

        return self::allowedExtension((string) $file->getRealPath(), $kind);
    }

    /**
     * Validation rules for an uploaded file of the given kind.
     *
     * @return array<int, mixed>
     */
    public static function rules(string $kind): array
    {
        return ['required', 'file', 'max:'.self::maxKilobytes($kind), new AllowedUpload($kind)];
    }
}
