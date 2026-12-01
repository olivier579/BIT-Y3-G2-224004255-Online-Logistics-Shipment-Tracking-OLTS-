<?php
declare(strict_types=1);

// Checks an uploaded picture by reading its real content (a renamed .php or .txt file is refused).
final class ImageUpload
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    // True when the person actually chose a file in the form.
    public static function wasSent(mixed $file): bool
    {
        return is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    // Returns [error message or null, file extension or null].
    public static function check(mixed $file, int $maxBytes, int $minSide, int $maxSide): array
    {
        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['size'])) {
            return ['Choose a picture to upload.', null];
        }
        switch ((int) $file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return ['The picture is too large. The limit is ' . intdiv($maxBytes, 1048576) . ' MB.', null];
            default:
                return ['The upload failed. Please try again.', null];
        }
        if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
            return ['The picture must be ' . intdiv($maxBytes, 1048576) . ' MB or smaller.', null];
        }
        $tmp = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmp)) {
            return ['The upload failed. Please try again.', null];
        }
        $info = @getimagesize($tmp);
        if ($info === false || !isset(self::TYPES[$info['mime'] ?? ''])) {
            return ['Only JPG, PNG or WebP pictures are allowed.', null];
        }
        if ($info[0] < $minSide || $info[1] < $minSide || $info[0] > $maxSide || $info[1] > $maxSide) {
            return ['The picture must be between ' . $minSide . ' and ' . $maxSide . ' pixels on each side.', null];
        }
        return [null, self::TYPES[$info['mime']]];
    }
}
