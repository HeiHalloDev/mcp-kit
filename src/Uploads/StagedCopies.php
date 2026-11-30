<?php

declare(strict_types=1);

namespace HeiHallo\McpKit\Uploads;

use HeiHallo\McpKit\Models\Upload;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Local copies of staged files that live on a remote disk.
 *
 * A tool wants a file path: it builds an UploadedFile from it, or copies
 * from it. On S3 or R2 the staged object has a key, not a path, so the
 * bytes are streamed once into a temp file and that path is handed out.
 * The same upload asked for twice in one request is copied once. The temp
 * files go when the request (or the command) terminates, and at shutdown
 * at the latest.
 */
class StagedCopies
{
    /**
     * @var array<string, string> disk + path => temp file
     */
    private array $copies = [];

    private bool $cleanupRegistered = false;

    private static bool $shutdownRegistered = false;

    public function pathFor(Upload $upload): string
    {
        $key = $upload->disk."\0".$upload->path;

        if (isset($this->copies[$key]) && is_file($this->copies[$key])) {
            return $this->copies[$key];
        }

        $source = Storage::disk($upload->disk)->readStream($upload->path);

        if (! is_resource($source)) {
            throw new RuntimeException("mcp-kit: staged file `{$upload->handle}` could not be read from disk '{$upload->disk}'.");
        }

        $temp = tempnam(sys_get_temp_dir(), 'mcp-upload-');
        $target = $temp === false ? false : fopen($temp, 'wb');

        if ($target === false) {
            fclose($source);

            throw new RuntimeException('mcp-kit: no temp file for a staged upload in '.sys_get_temp_dir().'.');
        }

        try {
            stream_copy_to_stream($source, $target);
        } finally {
            fclose($source);
            fclose($target);
        }

        $this->copies[$key] = $temp;
        $this->registerCleanup();

        return $temp;
    }

    /**
     * Delete every temp copy this request made.
     */
    public function flush(): void
    {
        foreach ($this->copies as $temp) {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }

        $this->copies = [];
        // Under Octane each request is a fresh sandbox with its own
        // terminating callbacks, so the next copy registers again.
        $this->cleanupRegistered = false;
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return array_values($this->copies);
    }

    private function registerCleanup(): void
    {
        if (! $this->cleanupRegistered) {
            $this->cleanupRegistered = true;
            app()->terminating(fn () => $this->flush());
        }

        if (! self::$shutdownRegistered) {
            self::$shutdownRegistered = true;
            register_shutdown_function(fn () => $this->flush());
        }
    }
}
