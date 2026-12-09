<?php

namespace App\Services\Profile;

use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores avatars safely. We never keep the uploaded file itself: the pixels are
 * redrawn into a new 256x256 JPEG, which drops hidden code and metadata (such
 * as GPS location), under a random name on the private disk.
 */
class AvatarService
{
    public const DISK = 'local';

    private const SIZE = 256;

    /**
     * @throws ValidationException
     */
    public function replace(User $user, UploadedFile $file): void
    {
        $path = 'avatars/'.Str::random(40).'.jpg';

        Storage::disk(self::DISK)->put($path, $this->toSquareJpeg($file));

        $this->swap($user, $path);
    }

    public function remove(User $user): void
    {
        $this->swap($user, null);
    }

    private function swap(User $user, ?string $newPath): void
    {
        $oldPath = $user->avatar_path;

        $user->avatar_path = $newPath;
        $user->save();

        if ($oldPath !== null) {
            Storage::disk(self::DISK)->delete($oldPath);
        }
    }

    private function toSquareJpeg(UploadedFile $file): string
    {
        $source = @imagecreatefromstring((string) $file->get());

        if ($source === false) {
            throw ValidationException::withMessages(['avatar' => 'That image could not be read.'])
                ->errorBag('updateAvatar');
        }

        $source = $this->applyOrientation($source, $file);

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);

        $target = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255)); // for transparent PNGs
        imagecopyresampled(
            $target,
            $source,
            0,
            0,
            intdiv($width - $side, 2), // crop from the centre
            intdiv($height - $side, 2),
            self::SIZE,
            self::SIZE,
            $side,
            $side,
        );

        ob_start();
        imagejpeg($target, null, 85);

        return (string) ob_get_clean();
    }

    /** Phones often store photos sideways and record the rotation in EXIF data. */
    private function applyOrientation(GdImage $image, UploadedFile $file): GdImage
    {
        if (! function_exists('exif_read_data') || $file->getMimeType() !== 'image/jpeg') {
            return $image;
        }

        $angle = match (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : imagerotate($image, $angle, 0);
    }
}
