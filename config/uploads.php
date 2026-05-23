<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Document upload limits
    |--------------------------------------------------------------------------
    |
    | Laravel's "max" rule on file/image fields is expressed in kilobytes
    | (1024-byte units). Keep PHP upload_max_filesize and post_max_size
    | at least this large so the server accepts the upload before validation.
    |
    */
    'document_upload_max_kb' => 25600,

    'document_upload_max_bytes' => 25 * 1024 * 1024,

    'document_upload_max_mb' => 25,
];
