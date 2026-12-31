# Guia: dois agentes compartilhando uma memória

Objetivo: um agente grava o que aprende e outro agente lê depois, em outra ferramenta e outra sessão. Exemplo: o **Claude Code** registra como o projeto funciona e o **Cursor** (ou o Codex) acha essa nota antes de mexer no código.

Você precisa de uma instância do OpenContext (o [início rápido com Docker Compose](../README.md#início-rápido-local) leva alguns minutos) e de uma conta.

## 1. Conecte os dois agentes na mesma conta

Os dois precisam entrar como o mesmo usuário ou como membros do mesmo time. As bases pertencem a um time, e o agente só vê as bases do time selecionado.

```bash
# Claude Code
claude mcp add --transport http opencontext https://SEU_DOMINIO/api/mcp
```

No Cursor, Windsurf, VS Code e Codex, adicione um servidor MCP HTTP com a mesma URL. A página **Integrações** do app mostra um trecho pronto para copiar para cada cliente. Clientes com OAuth abrem o navegador para entrar. Nos outros, crie um token em **Configurações → Tokens de API** (`oc_...`) e envie como `Authorization: Bearer`.

## 2. Crie uma base para a memória compartilhada

Peça ao primeiro agente:

> Crie uma base de contexto chamada "Memória dos agentes" no OpenContext, com uma página "Notas do projeto".

Ele chama `create_base` e `create_page`. Você também pode criar pelo app.

## 3. Diga aos dois como usar

Coloque a mesma regra curta nas instruções de cada agente (`CLAUDE.md`, `AGENTS.md`, regras do Cursor):

```md
## Memória compartilhada (OpenContext)
- Antes de começar uma tarefa, chame `search_context` com o assunto e leia o que for relevante com `read_document`.
- Depois de aprender algo que outro agente precisaria saber (uma decisão, uma armadilha, como rodar algo), acrescente na página "Notas do projeto" da base "Memória dos agentes" com `append_to_page`. Comece cada entrada com a data e um título de uma linha.
- Nunca use `update_page` em páginas compartilhadas sem ler a página antes. Ele substitui todo o conteúdo.
- Escreva fatos, não conversa. Sem segredos nem tokens.
```

## 4. Teste

**Agente A (Claude Code)**, depois de corrigir um bug:

> O deploy de staging falhou porque o worker da fila não foi reiniciado. Salve isso na memória compartilhada.

Ele chama `append_to_page` com algo assim:

```md
### 2026-12-31 · Reinicie o worker da fila depois do deploy
O deploy de staging quebrou porque o worker manteve o código antigo. Rode `php artisan queue:restart` após cada deploy.
```

**Agente B (Cursor)**, em outra ferramenta, depois:

> Por que jobs podem falhar depois de um deploy?

Ele chama `search_context` ("jobs falham depois do deploy"), recebe o trecho com o nome do documento e responde usando-o.

## 5. Confira

- Abra a base no app: a entrada está na página.
- O texto novo fica pesquisável depois que o job de indexação roda (normalmente segundos; precisa do worker da fila, que o Docker Compose já sobe). O documento mostra o status de indexação.
- Busque no app ou chame `POST /api/v1/search` para ver o que um agente receberia.

## Dicas

- **Uma página por assunto** funciona melhor que uma página gigante. Peça aos agentes que usem `create_page` para assuntos novos e acrescentem nos existentes.
- **Pastas** (`create_folder`, `move_node`) mantêm uma base grande legível.
- **Busca semântica** acha notas mesmo quando a pergunta usa outras palavras. Ela precisa de embeddings (chave de API ou [Ollama](../README.md#início-rápido-local) local). Sem eles, a busca usa palavras-chave.
- **Colegas:** convide pessoas para o time. Todos, e os agentes que conectarem, compartilham as mesmas bases.
