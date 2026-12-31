# Retrieval benchmark

`php artisan rag:benchmark` measures how well search finds the right document. It indexes a small dataset, asks every question in **keyword**, **semantic** and **hybrid** mode, and reports how often the expected document comes back.

It uses a throwaway user and base, and removes them at the end. It still writes to your configured database, so on a shared server prefer a scratch database. With embeddings on, it calls your embeddings endpoint once per chunk and per question (a few dozen calls for the bundled dataset).

## Run it

```bash
# Docker Compose
docker compose exec app php artisan rag:benchmark

# Local
php artisan rag:benchmark
```

Options:

| Option | Meaning |
| --- | --- |
| `--dataset=path.json` | Dataset to use. Default: `benchmarks/handbook-en.json`. |
| `--modes=keyword,semantic,hybrid` | Which rankings to compare. |
| `--json` | Print JSON, for scripts and CI. |

Without embeddings configured, only `keyword` is measured. Set `RAG_EMBEDDINGS_URL` (and `RAG_EMBEDDINGS_API_KEY` if the endpoint needs one) to compare all three. See the README for local embeddings with Ollama.

## Reading the result

For each mode and group the table shows:

- **Hit@1 / Hit@3 / Hit@5:** share of questions whose expected document is among the first 1, 3 or 5 distinct documents returned.
- **MRR:** mean of 1 / (position of the expected document). 1.0 means always first, 0 means never found in the top 10.
- **Avg ms:** average time of one search, including the embedding call for the question.

The bundled dataset has two groups. **lexical** questions reuse words from the answer, so keyword search should do well. **paraphrase** questions use different words ("how much vacation do I get" for a page about "paid time off"), which is where semantic search should help. A large gap between the groups tells you what embeddings add.

## Your own dataset

A JSON file with documents and questions:

```json
{
  "name": "my-docs",
  "documents": [
    { "id": "d1", "title": "Refund policy", "text": "Paragraph one.\n\nParagraph two." }
  ],
  "queries": [
    { "query": "can I get my money back", "expected": "d1", "category": "paraphrase" }
  ]
}
```

Use real questions from your users and documents from your own domain. Results on the bundled English dataset say little about, for example, Portuguese legal text.

## Tuning

- `RAG_MIN_SIMILARITY` (default `0.25`) drops semantic matches below that cosine similarity. Models differ, so rerun the benchmark when you change the embedding model and adjust it if semantic hits are missing or noisy.
- After changing the model, press **Reindex** on your bases (or run `php artisan rag:reindex --force`). Vectors from different models are not compared.

## Limits

The bundled dataset is tiny (12 documents, 24 questions) and meant as a smoke test and a starting point, not as proof of quality. Each question has one expected document. Numbers from it are not comparable with public benchmarks.
