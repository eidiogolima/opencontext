# Guide: an agent that logs its decisions

Goal: your coding agent keeps a decision log in OpenContext, so the next session (or another agent, or a teammate) knows what was chosen and why, and does not reopen settled questions.

Prerequisite: the agent is [connected to OpenContext](shared-memory.md#1-connect-both-agents-to-the-same-account).

## 1. Create the log

Ask the agent, or do it in the app:

> Create a base "Engineering" with a folder "Decisions". Create the page "Decision template" in it.

Suggested template (one page per decision, named `YYYY-MM-DD short title`):

```md
## Context
What problem or constraint triggered this.

## Decision
What was chosen, in one or two sentences.

## Alternatives considered
- Option A: why not.
- Option B: why not.

## Consequences
What gets easier, what gets harder, what to revisit and when.

## Status
Accepted | Superseded by <page name>
```

## 2. Give the agent the routine

Add this to `CLAUDE.md`, `AGENTS.md` or your Cursor rules:

```md
## Decision log (OpenContext)
- Before proposing a design or library, run `search_context` on the topic. If a decision exists, follow it or explain why it should change.
- When we choose between real alternatives, create a page in the folder "Decisions" of the base "Engineering" with `create_page`, following "Decision template". Name it `YYYY-MM-DD short title`.
- To change an old decision, create a new page and mark the old one as "Superseded by <new page>" (read it first, then `update_page`).
- Do not log small implementation details or anything secret.
```

## 3. What it looks like

You: "Use Postgres or MySQL for the new service? We need vector search."

The agent searches, finds nothing, discusses with you, and when you agree it calls `create_page`:

```md
## Context
The new service needs vector search next to relational data.

## Decision
Use PostgreSQL with the pgvector extension.

## Alternatives considered
- MySQL: no native vector index.
- A separate vector database: one more system to run and back up.

## Consequences
One database to operate. Revisit if we pass a few million vectors.

## Status
Accepted
```

Two weeks later, a different agent is asked to add a MySQL dependency. Its first `search_context` finds this page and it raises the conflict before writing code.

## 4. Keeping the log healthy

- **Supersede, don't delete.** The history of why is the value. Mark old pages instead of removing them.
- **Review in the app.** Skim the Decisions folder weekly and fix anything an agent got wrong.
- **Keep entries short.** Short pages are retrieved more precisely than long ones.
- **Team log:** create the base inside a team so every member and agent shares it.
