# Contribuindo com o OpenContext

[English](CONTRIBUTING.md) | **Português**

Obrigado pelo interesse em contribuir! O OpenContext é gratuito e de código aberto, sob a [Licença MIT](LICENSE). Para manter o projeto simples e fácil de manter, toda contribuição é revisada com base nas regras abaixo.

Ao participar, você concorda em seguir o [Código de Conduta](CODE_OF_CONDUCT.md). Falhas de segurança devem ser reportadas em privado, conforme a [Política de Segurança](SECURITY.md).

## Como contribuir

- Reporte bugs e sugira melhorias em [issues](https://github.com/eidiogolima/opencontext/issues/new/choose).
- Melhore a documentação ou adicione traduções.
- Corrija um bug ou implemente uma funcionalidade. Para algo grande, abra uma issue antes para alinharmos a abordagem.

## Ambiente de desenvolvimento

Requisitos: PHP 8.5, Composer 2 e Node.js 22.

```bash
git clone https://github.com/<seu-usuario>/opencontext.git
cd opencontext
composer setup
composer dev
```

## Fluxo de trabalho

1. Faça um fork e crie uma branch a partir da `main`, com o nome da mudança (ex.: `feat/export-users`, `fix/locale-cookie`).
2. Faça a mudança seguindo as regras do [CONTRIBUTING.md](CONTRIBUTING.md#conventions).
3. Rode as verificações localmente (`composer ci:check`).
4. Faça commits no padrão [Conventional Commits](https://www.conventionalcommits.org/), em inglês: `feat(users): add CSV export`.
5. Abra um pull request para a `main` e preencha o template. Um assunto por PR.

## Resumo das regras

- Código, commits e documentação em **inglês**.
- Texto visível ao usuário nunca fica fixo no código: vai nos arquivos de tradução, em **todos** os idiomas (`en`, `es`, `pt_BR`).
- Lógica de negócio em Actions (`app/Actions`), uma ação por classe. Controllers sem regra de negócio.
- Form Request para validar, API Resource para responder, listagens sempre paginadas.
- `declare(strict_types=1);` em todo arquivo PHP e tipos explícitos.
- Sem comentários no código: use nomes descritivos.
- Toda mudança de comportamento precisa de testes (feature e unit).

## Verificações de qualidade

```bash
composer ci:check
```

Todas as verificações e testes precisam passar antes do merge.

## Licença

Ao contribuir, você concorda que sua contribuição será licenciada sob a [Licença MIT](LICENSE).
