<?php

declare(strict_types=1);

namespace HeiHallo\McpKit\Tools\Concerns;

use HeiHallo\McpKit\Contracts\PrincipalResolver;
use HeiHallo\McpKit\Models\Upload;
use HeiHallo\McpKit\Uploads\Uploads;
use Laravel\Mcp\Request;

/**
 * Lets a tool take a staged file by handle.
 *
 * MCP carries JSON, not bytes: the file went up over HTTP first, with the
 * same token or through a request_upload link, and the tool receives the
 * handle. Declare the parameter by
 * merging UPLOAD_PROPERTY into the schema, then:
 *
 *     $upload = $this->stagedUpload($request);
 *     if (is_string($upload)) { return Response::error($upload); }
 *     // ... copy $this->stagedPath($upload) into the app's real home ...
 *     $this->uploadConsumed($upload, target: $paper->handle());
 */
trait AcceptsUploads
{
    /**
     * Merge into `$inputSchema['properties']` under the key `upload`.
     */
    public const UPLOAD_PROPERTY = [
        'type' => 'string',
        'description' => 'Handle of a staged file (`up_…`). Files go up over HTTP: with your bearer token to the upload endpoint, or to a link from request_upload when the token sits in your connector settings. list_uploads shows what is staged.',
    ];

    /**
     * The staged file, ownership checked — or a sentence saying why not.
     */
    protected function stagedUpload(Request $request, string $parameter = 'upload'): Upload|string
    {
        $handle = trim((string) $request->get($parameter, ''));

        if ($handle === '') {
            return 'Pass `'.$parameter.'` with the handle of a staged file (`up_…`). Upload one first: POST the file to the upload endpoint with your bearer token, or ask request_upload for a link if you cannot send the token.';
        }

        $principal = app(PrincipalResolver::class)->resolve($request->user());

        if ($principal === null) {
            return 'Authentication required.';
        }

        return app(Uploads::class)->resolve($handle, $principal);
    }

    /**
     * Absolute path of a readable local file with the staged bytes, for
     * copying into the real home. On a local staging disk it is the staged
     * file; on S3 or R2 it is a temp copy made once per request and deleted
     * when the request ends — copy from it, do not keep the path.
     */
    protected function stagedPath(Upload $upload): string
    {
        return app(Uploads::class)->localPath($upload);
    }

    /**
     * The staged bytes as a stream, read straight from the staging disk
     * with no temp copy. Close it when done.
     *
     * @return resource
     */
    protected function stagedStream(Upload $upload)
    {
        return app(Uploads::class)->readStream($upload);
    }

    /**
     * Say the tool took its copy, and where it went.
     */
    protected function uploadConsumed(Upload $upload, ?string $target = null): void
    {
        app(Uploads::class)->consumed($upload, method_exists($this, 'name') ? $this->name() : static::class, $target);
    }
}
