# Guide: two agents sharing one memory

Goal: one agent writes what it learns, another agent reads it later, in a different tool and a different session. Example: **Claude Code** records how the project works, **Cursor** (or Codex) finds that note before touching the code.

You need an OpenContext instance (the [Docker Compose quick start](../../README.md#quick-start-local) takes a few minutes) and an account.

## 1. Connect both agents to the same account

Both agents must authenticate as the same user, or as members of the same team. Bases belong to a team, and an agent only sees the bases of the team currently selected.

```bash
# Claude Code
claude mcp add --transport http opencontext https://YOUR_DOMAIN/api/mcp
```

For Cursor, Windsurf, VS Code and Codex, add an HTTP MCP server with the same URL. The **Integrations** page of the app shows a ready-to-copy snippet for each client. Clients that support OAuth open a browser to sign in. For the others, create a token in **Settings → API tokens** (`oc_...`) and send it as `Authorization: Bearer`.

## 2. Create a base for the shared memory

Ask the first agent:

> Create a context base called "Agent memory" in OpenContext, with a page "Project notes".

It calls `create_base` and `create_page`. You can also create them in the app.

## 3. Tell both agents how to use it

Put the same short rule in each agent's instructions (`CLAUDE.md`, `AGENTS.md`, Cursor rules):

```md
## Shared memory (OpenContext)
- Before starting a task, call `search_context` with the topic and read what is relevant with `read_document`.
- After learning something another agent would need (a decision, a gotcha, how to run something), add it to the page "Project notes" in the base "Agent memory" with `append_to_page`. Start each entry with the date and a one-line title.
- Never use `update_page` on shared pages unless you read the page first. It replaces the whole content.
- Write facts, not chat. No secrets or tokens.
```

## 4. Try it

**Agent A (Claude Code)**, after fixing a bug:

> The staging deploy failed because the queue worker was not restarted. Save that in the shared memory.

It calls `append_to_page` with something like:

```md
### 2026-12-31 · Restart the queue worker after deploys
The staging deploy broke because the worker kept old code. Run `php artisan queue:restart` after every deploy.
```

**Agent B (Cursor)**, in another tool, later:

> Why would jobs fail after a deploy?

It calls `search_context` ("jobs fail after deploy"), gets the passage back with its document name, and answers using it.

## 5. Check that it worked

- Open the base in the app: the entry is on the page.
- The new text is searchable after the indexing job runs (usually seconds; it needs the queue worker, which Docker Compose starts for you). The document shows its index status.
- Search from the app or call `POST /api/v1/search` to see what an agent would get.

## Tips

- **One page per topic** beats one giant page. Ask agents to `create_page` for new topics and append to existing ones.
- **Folders** (`create_folder`, `move_node`) keep a growing base readable.
- **Semantic search** finds notes even when the question uses different words. It needs embeddings (an API key or local [Ollama](../../README.md#quick-start-local)). Without them, search matches keywords.
- **Teammates:** invite people to the team. Everyone, and every agent they connect, shares the same bases.
