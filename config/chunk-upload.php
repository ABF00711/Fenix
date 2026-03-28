<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Storage settings
    |--------------------------------------------------------------------------
    |
    | Configure where chunked uploads are stored temporarily.
    |
    */

    'storage' => [
        // Disk to use (local is recommended for shared hosting)
        'disk' => 'local',

        // Folder for temporary chunks
        'directory' => 'chunks',

        // Lifetime of temporary chunks (minutes)
        'expire_time' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Chunk settings
    |--------------------------------------------------------------------------
    |
    | These control how chunked uploads are processed.
    |
    */

    'chunk' => [
        // Chunk field name
        'name' => 'chunk',

        // Original file name field
        'original_name' => 'name',

        // Total chunks field
        'total_chunks' => 'chunks',

        // Current chunk index field
        'chunk_index' => 'chunk',

        // Allow duplicate uploads
        'allow_duplicate_uploads' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Cleanup settings
    |--------------------------------------------------------------------------
    |
    | Auto cleanup of old chunks
    |
    */

    'cleanup' => [
        // Automatically delete unused chunks
        'enabled' => true,

        // Delete chunks older than X minutes
        'chunk_lifetime' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Upload handler
    |--------------------------------------------------------------------------
    |
    | Supported handlers:
    |  - \Pion\Laravel\ChunkUpload\Handler\ChunksInRequestUploadHandler::class
    |  - \Pion\Laravel\ChunkUpload\Handler\ContentRangeUploadHandler::class
    |
    */

    'upload_handler' => null,
];
