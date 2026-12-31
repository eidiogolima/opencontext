# Guia: um agente que registra suas decisões

Objetivo: seu agente de código mantém um registro de decisões no OpenContext, para que a próxima sessão (ou outro agente, ou um colega) saiba o que foi escolhido e por quê, sem reabrir assuntos já resolvidos.

Pré-requisito: o agente está [conectado ao OpenContext](shared-memory.md#1-conecte-os-dois-agentes-na-mesma-conta).

## 1. Crie o registro

Peça ao agente, ou faça no app:

> Crie uma base "Engenharia" com uma pasta "Decisões". Crie nela a página "Modelo de decisão".

Modelo sugerido (uma página por decisão, com o nome `AAAA-MM-DD título curto`):

```md
## Contexto
Qual problema ou restrição motivou isso.

## Decisão
O que foi escolhido, em uma ou duas frases.

## Alternativas consideradas
- Opção A: por que não.
- Opção B: por que não.

## Consequências
O que fica mais fácil, o que fica mais difícil, o que revisar e quando.

## Status
Aceita | Substituída por <nome da página>
```

## 2. Dê a rotina ao agente

Acrescente isto ao `CLAUDE.md`, `AGENTS.md` ou às regras do Cursor:

```md
## Registro de decisões (OpenContext)
- Antes de propor um desenho ou uma biblioteca, rode `search_context` sobre o assunto. Se já existe uma decisão, siga-a ou explique por que ela deve mudar.
- Quando escolhermos entre alternativas reais, crie uma página na pasta "Decisões" da base "Engenharia" com `create_page`, seguindo o "Modelo de decisão". Nomeie como `AAAA-MM-DD título curto`.
- Para mudar uma decisão antiga, crie uma página nova e marque a antiga como "Substituída por <página nova>" (leia antes e use `update_page`).
- Não registre detalhes pequenos de implementação nem nada secreto.
```

## 3. Como fica

Você: "Postgres ou MySQL para o novo serviço? Precisamos de busca vetorial."

O agente busca, não acha nada, conversa com você e, quando vocês concordam, chama `create_page`:

```md
## Contexto
O novo serviço precisa de busca vetorial junto com dados relacionais.

## Decisão
Usar PostgreSQL com a extensão pgvector.

## Alternativas consideradas
- MySQL: sem índice vetorial nativo.
- Um banco vetorial separado: mais um sistema para operar e fazer backup.

## Consequências
Um só banco para operar. Rever se passarmos de alguns milhões de vetores.

## Status
Aceita
```

Duas semanas depois, outro agente recebe o pedido de adicionar uma dependência de MySQL. A primeira `search_context` dele acha esta página, e ele levanta o conflito antes de escrever código.

## 4. Mantendo o registro saudável

- **Substitua, não apague.** O histórico do porquê é o valor. Marque as páginas antigas em vez de removê-las.
- **Revise no app.** Passe os olhos na pasta Decisões toda semana e corrija o que um agente errou.
- **Entradas curtas.** Páginas curtas são recuperadas com mais precisão que as longas.
- **Registro do time:** crie a base dentro de um time para que todos os membros e agentes a compartilhem.
