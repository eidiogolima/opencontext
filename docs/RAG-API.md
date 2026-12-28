# OpenContext como base de RAG

Cada página e arquivo (txt, md, csv, json e PDF com texto) é dividido em trechos e indexado automaticamente. Agentes consultam os trechos pela API.

## Autenticação

Crie um token em **Configurações → Tokens de API**. Ele é exibido uma única vez. Envie em todas as chamadas:

```
Authorization: Bearer oc_...
```

## Endpoints

```bash
# listar bases
curl -H "Authorization: Bearer oc_..." https://SEU_DOMINIO/api/v1/bases

# listar documentos de uma base
curl -H "Authorization: Bearer oc_..." https://SEU_DOMINIO/api/v1/bases/1/documents

# buscar trechos (base_id e limit são opcionais)
curl -X POST https://SEU_DOMINIO/api/v1/search \
  -H "Authorization: Bearer oc_..." -H "Content-Type: application/json" \
  -d '{"query": "política de reembolso", "base_id": 1, "limit": 8}'
```

A resposta traz `mode` (`keyword` ou `hybrid`) e `results`, cada um com `score`, `content`, `heading`, `document`, `base` e `url`.

## Busca semântica (opcional)

Por padrão a busca é por palavras-chave (FULLTEXT no MySQL). Para ligar embeddings, defina:

- `RAG_EMBEDDINGS_API_KEY`
- `RAG_EMBEDDINGS_URL` (padrão: API de embeddings da OpenAI, ou qualquer endpoint compatível)
- `RAG_EMBEDDINGS_MODEL`

Depois reindexe: botão **Reindexar** na base ou `php artisan rag:reindex --force`.

## Comandos

- `php artisan rag:reindex --pending` indexa o que ainda não foi indexado.
- `php artisan rag:reindex --base=ID --force` reindexa uma base.

## Limites

PDFs escaneados (sem texto), docx, xlsx, pptx e imagens não são indexados ainda.
