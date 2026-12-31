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
    | OCR (scanned PDFs and images)
    |--------------------------------------------------------------------------
    | A PDF with almost no text layer is rendered page by page (pdftoppm) and
    | read with Tesseract. Images are read directly. Languages use Tesseract
    | codes joined with "+" and must be installed on the server.
    */
    'ocr' => [
        'enabled' => (bool) env('RAG_OCR_ENABLED', true),
        'tesseract_binary' => env('RAG_TESSERACT_BINARY', 'tesseract'),
        'pdftoppm_binary' => env('RAG_PDFTOPPM_BINARY', 'pdftoppm'),
        'languages' => env('RAG_OCR_LANGUAGES', 'por+eng+spa'),
        'dpi' => (int) env('RAG_OCR_DPI', 200),
        'max_pages' => (int) env('RAG_OCR_MAX_PAGES', 100),
        'min_chars' => (int) env('RAG_OCR_MIN_CHARS', 40),
        'page_timeout' => (int) env('RAG_OCR_PAGE_TIMEOUT', 120),
    ],

    /*
    |--------------------------------------------------------------------------
    | Embeddings (optional)
    |--------------------------------------------------------------------------
    | Any OpenAI-compatible /embeddings endpoint: OpenAI, OpenRouter, or a
    | local server such as Ollama (RAG_EMBEDDINGS_URL=http://localhost:11434/v1,
    | no key needed). Embeddings turn on when a key or an endpoint URL is set
    | (or force it with RAG_EMBEDDINGS_ENABLED). Otherwise search uses keywords
    | only; with embeddings it becomes hybrid (keywords + semantic similarity).
    */
    'embeddings' => [
        'enabled' => env('RAG_EMBEDDINGS_ENABLED') !== null && env('RAG_EMBEDDINGS_ENABLED') !== ''
            ? filter_var(env('RAG_EMBEDDINGS_ENABLED'), FILTER_VALIDATE_BOOL)
            : ((string) env('RAG_EMBEDDINGS_API_KEY') !== '' || (string) env('RAG_EMBEDDINGS_URL') !== ''),
        'api_key' => env('RAG_EMBEDDINGS_API_KEY'),
        'base_url' => rtrim((string) (env('RAG_EMBEDDINGS_URL') ?: 'https://api.openai.com/v1'), '/'),
        'model' => env('RAG_EMBEDDINGS_MODEL') ?: 'text-embedding-3-small',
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
        // Semantic matches below this cosine similarity are dropped, so a
        // query unrelated to the content returns nothing instead of the
        // nearest passage anyway.
        'min_similarity' => (float) env('RAG_MIN_SIMILARITY', 0.25),
    ],

];
