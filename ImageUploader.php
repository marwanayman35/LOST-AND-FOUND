<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use Closure;

/**
 * Checks an uploaded photo and saves it in the uploads folder with a random name.
 *
 * Rules: optional; only jpg, jpeg, png or webp; at most 3 MB; must really be an image.
 * The random name means nobody can guess or overwrite another photo.
 */
final class ImageUploader
{
    private string $dir;
    private int $maxSize;
    /** @var list<string> */
    private array $allowed;
    private Closure $moveFile;

    /**
     * @param list<string>|null $allowed
     * @param Closure|null       $moveFile how the file is moved; tests pass copy() because
     *                                     move_uploaded_file() only works for real uploads
     */
    public function __construct(
        ?string $dir = null,
        ?int $maxSize = null,
        ?array $allowed = null,
        ?Closure $moveFile = null
    ) {
        $this->dir      = rtrim($dir ?? (string) Config::get('upload.dir'), '/') . '/';
        $this->maxSize  = $maxSize ?? (int) Config::get('upload.max_size', 3 * 1024 * 1024);
        $this->allowed  = $allowed ?? Config::get('upload.allowed', ['jpg', 'jpeg', 'png', 'webp']);
        $this->moveFile = $moveFile ?? Closure::fromCallable('move_uploaded_file');
    }

    /**
     * Gives back the error message for this upload, or null when it is fine (or when no photo was chosen).
     *
     * @param array<string, mixed>|null $file one entry of $_FILES
     */
    public function validate(?array $file): ?string
    {
        if (!$this->wasChosen($file)) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return $file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
                ? $this->tooBigMessage()
                : 'The photo could not be uploaded. Please try again.';
        }

        if ((int) $file['size'] > $this->maxSize) {
            return $this->tooBigMessage();
        }

        if (!in_array($this->extension($file), $this->allowed, true)) {
            return 'Only ' . strtoupper(implode(', ', array_diff($this->allowed, ['jpeg']))) . ' photos are allowed.';
        }

        if (@getimagesize((string) $file['tmp_name']) === false) {
            return 'The chosen file is not a real image.';
        }

        return null;
    }

    /**
     * Saves a valid photo and gives back its new file name (null when no photo was chosen).
     * Call validate() first.
     *
     * @param array<string, mixed>|null $file
     */
    public function store(?array $file): ?string
    {
        if (!$this->wasChosen($file)) {
            return null;
        }

        $newName = 'img_' . bin2hex(random_bytes(12)) . '.' . $this->extension($file);
        if (!($this->moveFile)((string) $file['tmp_name'], $this->dir . $newName)) {
            throw new UploadException('The photo could not be saved. Please try again.');
        }

        return $newName;
    }

    /** Delete a photo from the uploads folder (when an item is deleted or gets a new photo). */
    public function delete(?string $fileName): void
    {
        if ($fileName === null || $fileName === '') {
            return;
        }

        // basename() keeps only the file name, so a file outside the uploads folder can never be deleted
        $path = $this->dir . basename($fileName);
        if (is_file($path)) {
            unlink($path);
        }
    }

    /** @param array<string, mixed>|null $file */
    private function wasChosen(?array $file): bool
    {
        return $file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    /** @param array<string, mixed> $file */
    private function extension(array $file): string
    {
        return strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    }

    private function tooBigMessage(): string
    {
        return 'The photo is too big. The maximum size is ' . round($this->maxSize / 1024 / 1024, 1) . ' MB.';
    }
}
