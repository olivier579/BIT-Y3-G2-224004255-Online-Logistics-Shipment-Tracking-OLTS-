<?php
declare(strict_types=1);

// Profile picture for any logged-in user (client, staff or admin): upload, replace, remove.
// Each person can only change their OWN picture: the user id always comes from the session.
final class AvatarController
{
    private const MAX_BYTES = 2 * 1024 * 1024;   // 2 MB
    private const MIN_SIDE  = 50;                // pixels
    private const MAX_SIDE  = 5000;              // pixels
    private const TYPES     = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private static function directory(): string
    {
        return BASE_PATH . '/public/uploads/avatars/';
    }

    private static function back(): never
    {
        redirect(Auth::isStaff() ? 'account_profile' : 'client_profile');
    }

    // Delete an old picture file (only names made by this controller are accepted).
    private static function deleteFile(?string $file): void
    {
        if ($file !== null && preg_match('/^u[0-9]+_[a-f0-9]{16}\.(jpg|png|webp)$/', $file) === 1) {
            $path = self::directory() . $file;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    // Returns [error message or null, file extension or null].
    private function validate(mixed $file): array
    {
        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['size'])) {
            return ['Choose a picture to upload.', null];
        }
        switch ((int) $file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                return ['Choose a picture to upload.', null];
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return ['The picture is too large. The limit is 2 MB.', null];
            default:
                return ['The upload failed. Please try again.', null];
        }
        if ((int) $file['size'] <= 0 || (int) $file['size'] > self::MAX_BYTES) {
            return ['The picture must be 2 MB or smaller.', null];
        }
        $tmp = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmp)) {
            return ['The upload failed. Please try again.', null];
        }

        // getimagesize() reads the real file content, so a renamed .php or .txt file is rejected.
        $info = @getimagesize($tmp);
        if ($info === false || !isset(self::TYPES[$info['mime'] ?? ''])) {
            return ['Only JPG, PNG or WebP pictures are allowed.', null];
        }
        if ($info[0] < self::MIN_SIDE || $info[1] < self::MIN_SIDE || $info[0] > self::MAX_SIDE || $info[1] > self::MAX_SIDE) {
            return ['The picture must be between 50 and 5000 pixels on each side.', null];
        }
        return [null, self::TYPES[$info['mime']]];
    }

    public function upload(): void
    {
        Auth::requireLogin();
        Csrf::requirePost();

        [$error, $ext] = $this->validate($_FILES['picture'] ?? null);
        if ($error !== null) {
            Flash::set('error', $error);
            self::back();
        }

        $userId = (int) Auth::id();
        $dir    = self::directory();
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            Flash::set('error', 'The picture could not be saved on the server.');
            self::back();
        }

        // The stored name is made by us (never the uploaded name) and the extension comes from the real content.
        $name = 'u' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file((string) $_FILES['picture']['tmp_name'], $dir . $name)) {
            Flash::set('error', 'The picture could not be saved on the server.');
            self::back();
        }

        $old = User::profilePicture($userId);
        User::setProfilePicture($userId, $name);
        Auth::setAvatar($name);
        self::deleteFile($old);

        Flash::set('success', 'Your profile picture was updated.');
        self::back();
    }

    public function remove(): void
    {
        Auth::requireLogin();
        Csrf::requirePost();

        $userId = (int) Auth::id();
        $old    = User::profilePicture($userId);
        User::setProfilePicture($userId, null);
        Auth::setAvatar(null);
        self::deleteFile($old);

        Flash::set('success', 'Your profile picture was removed.');
        self::back();
    }
}
