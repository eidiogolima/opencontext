# Benchmark de recuperação

`php artisan rag:benchmark` mede o quanto a busca encontra o documento certo. Ele indexa um conjunto pequeno de dados, faz cada pergunta nos modos **palavra-chave**, **semântico** e **híbrido** e informa com que frequência o documento esperado volta.

Ele usa um usuário e uma base temporários e os remove no final. Mesmo assim, grava no banco configurado, então num servidor compartilhado prefira um banco de teste. Com embeddings ligados, chama o seu endpoint de embeddings uma vez por trecho e por pergunta (algumas dezenas de chamadas no conjunto incluído).

## Como rodar

```bash
# Docker Compose
docker compose exec app php artisan rag:benchmark

# Local
php artisan rag:benchmark
```

Opções:

| Opção | Significado |
| --- | --- |
| `--dataset=caminho.json` | Conjunto de dados. Padrão: `benchmarks/handbook-en.json`. |
| `--modes=keyword,semantic,hybrid` | Quais rankings comparar. |
| `--json` | Imprime JSON, para scripts e CI. |

Sem embeddings configurados, só `keyword` é medido. Defina `RAG_EMBEDDINGS_URL` (e `RAG_EMBEDDINGS_API_KEY`, se o endpoint pedir) para comparar os três. O README explica embeddings locais com Ollama.

## Como ler o resultado

Para cada modo e grupo, a tabela mostra:

- **Hit@1 / Hit@3 / Hit@5:** fração das perguntas cujo documento esperado está entre os 1, 3 ou 5 primeiros documentos distintos.
- **MRR:** média de 1 / (posição do documento esperado). 1,0 é sempre em primeiro, 0 é nunca nos 10 primeiros.
- **Avg ms:** tempo médio de uma busca, incluindo a chamada de embedding da pergunta.

O conjunto incluído tem dois grupos. As perguntas **lexical** repetem palavras da resposta, então a busca por palavra-chave deve ir bem. As **paraphrase** usam outras palavras ("how much vacation do I get" para uma página sobre "paid time off"), e é aí que a busca semântica deve ajudar. Uma diferença grande entre os grupos mostra o que os embeddings acrescentam.

## Seu próprio conjunto

Um JSON com documentos e perguntas:

```json
{
  "name": "meus-docs",
  "documents": [
    { "id": "d1", "title": "Política de reembolso", "text": "Parágrafo um.\n\nParágrafo dois." }
  ],
  "queries": [
    { "query": "posso ter meu dinheiro de volta", "expected": "d1", "category": "paraphrase" }
  ]
}
```

Use perguntas reais dos seus usuários e documentos do seu domínio. O resultado no conjunto em inglês incluído diz pouco sobre, por exemplo, textos jurídicos em português.

## Ajustes

- `RAG_MIN_SIMILARITY` (padrão `0.25`) descarta resultados semânticos abaixo dessa similaridade de cosseno. Os modelos variam, então rode o benchmark de novo ao trocar o modelo e ajuste se faltarem resultados ou houver ruído.
- Depois de trocar o modelo, use **Reindexar** nas bases (ou `php artisan rag:reindex --force`). Vetores de modelos diferentes não são comparados.

## Limites

O conjunto incluído é pequeno (12 documentos, 24 perguntas) e serve como teste rápido e ponto de partida, não como prova de qualidade. Cada pergunta tem um único documento esperado. Os números não são comparáveis com benchmarks públicos.
