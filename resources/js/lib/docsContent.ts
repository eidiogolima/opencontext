export type DocBlock =
    | { type: 'p'; text: string }
    | { type: 'list'; items: string[] }
    | { type: 'code'; label?: string; code: string }
    | { type: 'table'; head: string[]; rows: string[][] };

export type DocSection = {
    id: string;
    title: string;
    blocks: DocBlock[];
};

type Urls = { site: string; mcp: string; api: string };

const toolRows = (labels: string[]): string[][] => [
    [labels[0], 'search_context, list_bases, list_documents, list_tree, read_document'],
    [labels[1], 'create_base, update_base, delete_base'],
    [labels[2], 'create_folder, create_page, update_page, append_to_page, rename_node, move_node, delete_node'],
    [labels[3], 'upload_file, reindex'],
    [
        labels[4],
        'list_teams, get_team, create_team, update_team, delete_team, switch_team, invite_team_member, cancel_team_invitation, update_team_member_role, remove_team_member, list_my_team_invitations, accept_team_invitation',
    ],
];

const searchBody = '{"query": "refund policy", "base_id": 1, "limit": 8}';

function en({ mcp, api }: Urls): DocSection[] {
    return [
        {
            id: 'overview',
            title: 'Overview',
            blocks: [
                { type: 'p', text: 'OpenContext is shared memory for AI agents. You keep docs, notes and files in context bases. Your agents search and edit them through the Model Context Protocol (MCP) or a REST API, with hybrid keyword and semantic search.' },
                { type: 'list', items: ['Context bases hold folders, Notion-style pages and files.', 'Everything is indexed automatically for search (RAG).', 'Each base is private to its owner. Teams share a workspace.', 'It is free and open source (MIT).'] },
            ],
        },
        {
            id: 'quickstart',
            title: 'Quick start',
            blocks: [
                { type: 'list', items: ['Create an account and sign in.', 'Create a context base and add pages or upload files.', 'Connect an AI client through MCP (below) or create an API token.', 'Ask your agent to search your context.'] },
            ],
        },
        {
            id: 'mcp',
            title: 'Connect through MCP',
            blocks: [
                { type: 'p', text: `The MCP endpoint is ${mcp} (Streamable HTTP). Clients with OAuth sign in through the browser and show a consent screen. The app then appears in Integrations, where you can disconnect it.` },
                { type: 'code', label: 'Claude Code', code: `claude mcp add --transport http opencontext ${mcp}` },
                { type: 'code', label: 'Codex CLI', code: `codex mcp add opencontext --url ${mcp}` },
                { type: 'code', label: 'Cursor / Windsurf / VS Code', code: JSON.stringify({ mcpServers: { opencontext: { url: mcp } } }, null, 2) },
                { type: 'p', text: 'You can also send a personal token (oc_...) as a Bearer token instead of using OAuth.' },
            ],
        },
        {
            id: 'tools',
            title: 'MCP tools',
            blocks: [
                { type: 'table', head: ['Area', 'Tools'], rows: toolRows(['Search and read', 'Bases', 'Pages and folders', 'Files and index', 'Teams']) },
                { type: 'p', text: 'Destructive tools are flagged with destructiveHint. A token only acts as its owner, on that user\'s bases and teams.' },
            ],
        },
        {
            id: 'oauth',
            title: 'OAuth 2.1',
            blocks: [
                { type: 'p', text: 'OpenContext supports OAuth 2.1 with PKCE (S256) and dynamic client registration. Codes are single-use (10 minutes), access tokens last 1 hour and refresh tokens 60 days with rotation. Scopes: context:read and context:write.' },
                { type: 'list', items: ['/.well-known/oauth-protected-resource', '/.well-known/oauth-authorization-server', '/oauth/register, /oauth/authorize and /oauth/token'] },
            ],
        },
        {
            id: 'api',
            title: 'REST API',
            blocks: [
                { type: 'p', text: `Base URL: ${api}. Create a token in Settings, API tokens, and send it in every request.` },
                { type: 'code', label: 'List bases', code: `curl -H "Authorization: Bearer oc_..." ${api}/bases` },
                { type: 'code', label: 'List documents of a base', code: `curl -H "Authorization: Bearer oc_..." ${api}/bases/1/documents` },
                { type: 'code', label: 'Search', code: `curl -X POST ${api}/search \\\n  -H "Authorization: Bearer oc_..." \\\n  -H "Content-Type: application/json" \\\n  -d '${searchBody}'` },
                { type: 'p', text: 'The response has mode (keyword or hybrid) and results, each with score, content, heading, document, base and url.' },
            ],
        },
        {
            id: 'search',
            title: 'Search and RAG',
            blocks: [
                { type: 'p', text: 'Pages and files (txt, md, csv, json and PDF) are split into passages and indexed. Scanned PDFs and images go through OCR (Portuguese, English and Spanish). Semantic search uses pgvector embeddings and drops passages below a similarity threshold (RAG_MIN_SIMILARITY, default 0.25).' },
                { type: 'p', text: 'If a document stays in "Indexing" or "Not indexed", use Reindex on its base.' },
            ],
        },
        {
            id: 'teams',
            title: 'Teams',
            blocks: [
                { type: 'p', text: 'Teams have three roles: owner, admin and member. Owners and admins invite people by e-mail (invitations last 7 days). Only the owner changes roles or deletes the team. Switch teams from the navbar or with the switch_team tool.' },
            ],
        },
        {
            id: 'limits',
            title: 'Limits',
            blocks: [
                { type: 'list', items: ['Uploads up to 20 MB in the app and 10 MB through MCP.', 'Moving items works inside the same base.', 'docx, xlsx and pptx are stored but not indexed yet.', 'Tables from MCP become lists, because the editor has no table block.'] },
            ],
        },
        {
            id: 'self-hosting',
            title: 'Self-hosting',
            blocks: [
                { type: 'p', text: 'You need PHP 8.5, Composer, Node.js and PostgreSQL with pgvector.' },
                { type: 'code', code: 'git clone https://github.com/eidiogolima/opencontext.git\ncd opencontext\ncomposer setup\ncomposer dev' },
                { type: 'p', text: 'Set OPENROUTER_API_KEY to enable semantic search. A production Dockerfile is in docker/prod.' },
            ],
        },
    ];
}

function ptBR({ mcp, api }: Urls): DocSection[] {
    return [
        {
            id: 'overview',
            title: 'Visão geral',
            blocks: [
                { type: 'p', text: 'O OpenContext é a memória compartilhada dos agentes de IA. Você guarda documentos, notas e arquivos em bases de contexto. Seus agentes pesquisam e editam tudo pelo Model Context Protocol (MCP) ou por uma API REST, com busca híbrida por palavras-chave e semântica.' },
                { type: 'list', items: ['Bases de contexto reúnem pastas, páginas estilo Notion e arquivos.', 'Tudo é indexado automaticamente para busca (RAG).', 'Cada base é privada do dono. Times compartilham um espaço de trabalho.', 'É gratuito e open source (MIT).'] },
            ],
        },
        {
            id: 'quickstart',
            title: 'Início rápido',
            blocks: [
                { type: 'list', items: ['Crie uma conta e entre.', 'Crie uma base de contexto e adicione páginas ou envie arquivos.', 'Conecte um cliente de IA pelo MCP (abaixo) ou crie um token de API.', 'Peça ao seu agente para buscar no seu contexto.'] },
            ],
        },
        {
            id: 'mcp',
            title: 'Conectar pelo MCP',
            blocks: [
                { type: 'p', text: `O endpoint MCP é ${mcp} (Streamable HTTP). Clientes com OAuth entram pelo navegador e mostram uma tela de consentimento. Depois o app aparece em Integrações, onde você pode desconectá-lo.` },
                { type: 'code', label: 'Claude Code', code: `claude mcp add --transport http opencontext ${mcp}` },
                { type: 'code', label: 'Codex CLI', code: `codex mcp add opencontext --url ${mcp}` },
                { type: 'code', label: 'Cursor / Windsurf / VS Code', code: JSON.stringify({ mcpServers: { opencontext: { url: mcp } } }, null, 2) },
                { type: 'p', text: 'Você também pode enviar um token pessoal (oc_...) como Bearer, em vez de usar o OAuth.' },
            ],
        },
        {
            id: 'tools',
            title: 'Ferramentas MCP',
            blocks: [
                { type: 'table', head: ['Área', 'Ferramentas'], rows: toolRows(['Busca e leitura', 'Bases', 'Páginas e pastas', 'Arquivos e índice', 'Times']) },
                { type: 'p', text: 'As ferramentas destrutivas levam destructiveHint. Um token age só como o dono, nas bases e times desse usuário.' },
            ],
        },
        {
            id: 'oauth',
            title: 'OAuth 2.1',
            blocks: [
                { type: 'p', text: 'O OpenContext aceita OAuth 2.1 com PKCE (S256) e registro dinâmico de clientes. Os códigos são de uso único (10 minutos), o access token dura 1 hora e o refresh token 60 dias, com rotação. Escopos: context:read e context:write.' },
                { type: 'list', items: ['/.well-known/oauth-protected-resource', '/.well-known/oauth-authorization-server', '/oauth/register, /oauth/authorize e /oauth/token'] },
            ],
        },
        {
            id: 'api',
            title: 'API REST',
            blocks: [
                { type: 'p', text: `URL base: ${api}. Crie um token em Configurações, Tokens de API, e envie em toda requisição.` },
                { type: 'code', label: 'Listar bases', code: `curl -H "Authorization: Bearer oc_..." ${api}/bases` },
                { type: 'code', label: 'Listar documentos de uma base', code: `curl -H "Authorization: Bearer oc_..." ${api}/bases/1/documents` },
                { type: 'code', label: 'Buscar', code: `curl -X POST ${api}/search \\\n  -H "Authorization: Bearer oc_..." \\\n  -H "Content-Type: application/json" \\\n  -d '${searchBody}'` },
                { type: 'p', text: 'A resposta traz mode (keyword ou hybrid) e results, cada um com score, content, heading, document, base e url.' },
            ],
        },
        {
            id: 'search',
            title: 'Busca e RAG',
            blocks: [
                { type: 'p', text: 'Páginas e arquivos (txt, md, csv, json e PDF) são divididos em trechos e indexados. PDFs escaneados e imagens passam por OCR (português, inglês e espanhol). A busca semântica usa embeddings do pgvector e descarta trechos abaixo de um limite de semelhança (RAG_MIN_SIMILARITY, padrão 0,25).' },
                { type: 'p', text: 'Se um documento ficar em "Indexando" ou "Não indexado", use Reindexar na base.' },
            ],
        },
        {
            id: 'teams',
            title: 'Times',
            blocks: [
                { type: 'p', text: 'Os times têm três papéis: dono, admin e membro. Donos e admins convidam pessoas por e-mail (o convite vale 7 dias). Só o dono muda papéis ou exclui o time. Troque de time na navbar ou com a ferramenta switch_team.' },
            ],
        },
        {
            id: 'limits',
            title: 'Limites',
            blocks: [
                { type: 'list', items: ['Upload de até 20 MB no app e 10 MB pelo MCP.', 'Mover itens funciona dentro da mesma base.', 'docx, xlsx e pptx são guardados, mas ainda não indexados.', 'Tabelas vindas do MCP viram listas, porque o editor não tem bloco de tabela.'] },
            ],
        },
        {
            id: 'self-hosting',
            title: 'Auto-hospedagem',
            blocks: [
                { type: 'p', text: 'Você precisa de PHP 8.5, Composer, Node.js e PostgreSQL com pgvector.' },
                { type: 'code', code: 'git clone https://github.com/eidiogolima/opencontext.git\ncd opencontext\ncomposer setup\ncomposer dev' },
                { type: 'p', text: 'Defina OPENROUTER_API_KEY para ativar a busca semântica. Há um Dockerfile de produção em docker/prod.' },
            ],
        },
    ];
}

export function docsFor(locale: string, urls: Urls): DocSection[] {
    return locale === 'pt_BR' ? ptBR(urls) : en(urls);
}
