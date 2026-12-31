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

Por padrão a busca é por palavras-chave (full-text no PostgreSQL; FULLTEXT no MySQL). Para ligar embeddings, defina:

- `RAG_EMBEDDINGS_API_KEY` (opcional para servidores locais)
- `RAG_EMBEDDINGS_URL` (padrão: API de embeddings da OpenAI, ou qualquer endpoint compatível)
- `RAG_EMBEDDINGS_MODEL`

Os embeddings ligam quando há chave **ou** URL definida (ou `RAG_EMBEDDINGS_ENABLED=true`). Para rodar tudo local, use o Ollama: `RAG_EMBEDDINGS_URL=http://localhost:11434/v1` e `RAG_EMBEDDINGS_MODEL=nomic-embed-text`, sem chave. No Docker Compose há o perfil `local-embeddings` que sobe o Ollama pronto (veja o README).

Depois reindexe: botão **Reindexar** na base ou `php artisan rag:reindex --force`.

## Banco de dados

Produção roda em **PostgreSQL com pgvector** (`DB_CONNECTION=pgsql`, imagem `pgvector/pgvector`). Os vetores ficam em uma coluna `vector` e a similaridade (cosseno) é calculada pelo próprio banco. MySQL e SQLite continuam funcionando, com cálculo em PHP.

## Comandos

- `php artisan rag:reindex --pending` indexa o que ainda não foi indexado.
- `php artisan rag:reindex --base=ID --force` reindexa uma base.

## Limites

PDFs escaneados (sem texto), docx, xlsx, pptx e imagens não são indexados ainda.

## Servidor MCP

O OpenContext expõe um servidor MCP (Streamable HTTP) em `https://SEU_DOMINIO/api/mcp`, com o mesmo token Bearer. Ferramentas de leitura: `search_context`, `list_bases`, `list_documents`, `list_tree` e `read_document`. Ferramentas de escrita (tudo o que um usuário faz no app, sempre só nas bases do dono do token): `create_base`, `update_base`, `delete_base`, `create_folder`, `create_page`, `update_page`, `append_to_page`, `rename_node`, `move_node`, `delete_node`, `upload_file` e `reindex`. Ferramentas de times (mesmas regras de permissão do app: dono, admin e membro): `list_teams`, `get_team`, `create_team`, `update_team`, `delete_team`, `switch_team`, `invite_team_member`, `cancel_team_invitation`, `update_team_member_role`, `remove_team_member`, `list_my_team_invitations` e `accept_team_invitation`. O conteúdo de páginas é enviado em Markdown (títulos, listas, tarefas, citação, código, divisor, **negrito**, *itálico*). As ferramentas de exclusão são marcadas com `destructiveHint`. Atenção: um token (manual ou OAuth) agora pode alterar e apagar dados; revogue em Configurações → Tokens de API.

Claude Code:

```bash
claude mcp add --transport http opencontext https://SEU_DOMINIO/api/mcp \
  --header "Authorization: Bearer oc_..."
```

Cursor, Claude Desktop e outros clientes: use a URL acima e o cabeçalho `Authorization`.

### OAuth (padrão MCP)

Clientes que suportam OAuth (Claude, ChatGPT, Cursor, etc.) só precisam da URL `https://SEU_DOMINIO/api/mcp`, sem token. Eles descobrem o servidor de autorização por `/.well-known/oauth-protected-resource`, se registram sozinhos (`POST /oauth/register`), abrem a tela de consentimento do OpenContext (`/oauth/authorize`, com login e PKCE S256) e trocam o código por tokens em `POST /oauth/token`. O token de acesso dura 1 hora e é renovado com o refresh token (60 dias, com rotação). Tokens OAuth aparecem em Configurações → Tokens de API e podem ser revogados ali. O token manual (`oc_...`) continua funcionando.


## Fila de indexação e OCR

- **Fila:** uploads, edições, renomeações e "Reindexar" não indexam mais dentro da requisição. Cada documento vira um job (`IndexContextNodeJob`) na fila `database`, processado pelo worker `queue` do supervisor (`queue:work`, timeout de 900 s, 2 tentativas). Só fica um job esperando por documento, e ele sempre lê o conteúdo mais recente. Acompanhe os pendentes na tabela `jobs` e as falhas em `failed_jobs`. Se o worker estiver parado, os documentos ficam em "Indexando".
- **OCR:** PDFs sem camada de texto (escaneados) e imagens (png, jpg, webp, gif) são lidos com Tesseract. O PDF é convertido em imagens por página (`pdftoppm`). Variáveis: `RAG_OCR_ENABLED` (padrão ligado), `RAG_OCR_LANGUAGES` (`por+eng+spa`), `RAG_OCR_DPI` (200), `RAG_OCR_MAX_PAGES` (100), `RAG_OCR_MIN_CHARS` (40, abaixo disso o PDF é tratado como escaneado), `RAG_OCR_PAGE_TIMEOUT` (120 s). Documentos já indexados vazios precisam de **Reindexar**.
- **Mover itens:** menu "Mover" de cada item, arrastar um item para uma pasta ou para o caminho no topo, e a ferramenta MCP `move_node`.
- **Blocos:** nas páginas, arraste pela alça ao lado do bloco ou use Ctrl/Cmd + Shift + seta para cima/baixo.
