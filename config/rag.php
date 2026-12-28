<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Chunking
    |--------------------------------------------------------------------------
    | Documents are split into passages of about chunk_size characters, each
    | one starting with the last chunk_overlap characters of the previous one.
    */
    'chunk_size' => (int) env('RAG_CHUNK_SIZE', 1000),
    'chunk_overlap' => (int) env('RAG_CHUNK_OVERLAP', 150),
    'max_chunks_per_document' => (int) env('RAG_MAX_CHUNKS', 2000),

    /*
    |--------------------------------------------------------------------------
    | Text extraction
    |--------------------------------------------------------------------------
    */
    'pdftotext_binary' => env('RAG_PDFTOTEXT_BINARY', 'pdftotext'),
    'extract_timeout' => (int) env('RAG_EXTRACT_TIMEOUT', 90),
    'max_text_bytes' => (int) env('RAG_MAX_TEXT_BYTES', 5 * 1024 * 1024),

    /*
    |--------------------------------------------------------------------------
    | Embeddings (optional)
    |--------------------------------------------------------------------------
    | Any OpenAI-compatible /embeddings endpoint. Without an API key the
    | search uses keywords only; with one it becomes hybrid (keywords +
    | semantic similarity).
    */
    'embeddings' => [
        'api_key' => env('RAG_EMBEDDINGS_API_KEY'),
        'base_url' => rtrim((string) env('RAG_EMBEDDINGS_URL', 'https://api.openai.com/v1'), '/'),
        'model' => env('RAG_EMBEDDINGS_MODEL', 'text-embedding-3-small'),
        'batch_size' => 32,
        'timeout' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    */
    'search' => [
        'default_limit' => 8,
        'max_limit' => 25,
        'candidates' => 50,
        'max_semantic_chunks' => 20000,
    ],

];
