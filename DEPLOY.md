# Deploy para o InfinityFree

O InfinityFree não tem ligação com o GitHub nem shell. O script `deploy/arquivos-alterados.ps1` separa só os arquivos alterados, mantendo a estrutura de pastas, para subir pelo FileZilla.

O servidor tem a mesma estrutura do repositório: `/htdocs/conn`, `/htdocs/financeiro`, `/htdocs/public`.

## Fluxo

1. **Commitar** o que vai para produção (a tag marca o commit atual).
2. **Gerar a pasta com os alterados**, na raiz do repositório:
   ```
   powershell -ExecutionPolicy Bypass -File deploy\arquivos-alterados.ps1
   ```
   - Primeira vez (ainda não existe a tag `ultimo-deploy`): informar a referência do que está em produção:
     ```
     powershell -ExecutionPolicy Bypass -File deploy\arquivos-alterados.ps1 -Desde v4.7.12b
     ```
     (aceita tag ou hash de commit)
3. **Subir no FileZilla:** arrastar o **conteúdo** de `deploy\saida\` (pastas `financeiro/`, `public/`...) para `/htdocs` e escolher sobrescrever. Não é preciso apagar nada antes.
4. **Apagar no servidor** os arquivos listados em `deploy\saida\remover.txt` (se existir).
5. **Rodar no phpMyAdmin** as migrations que o script listar em roxo (ficam em `conn/migrations/`, não vão na pasta de saída).
6. **Marcar o deploy como feito**, para a próxima vez comparar a partir daqui:
   ```
   powershell -ExecutionPolicy Bypass -File deploy\arquivos-alterados.ps1 -SoMarcar
   ```

## O que o script faz

- Compara a referência (`ultimo-deploy` por padrão, ou `-Desde`) com a árvore de trabalho: arquivos alterados, commitados ou não, e arquivos novos ainda não versionados.
- Copia para `deploy\saida\` com os caminhos relativos à raiz do repositório (a pasta é recriada a cada execução e está no `.gitignore`).
- Arquivos apagados vão para `deploy\saida\remover.txt`.
- Nunca inclui (em qualquer pasta): `index.php`, `Diretorio.php`, `Conexao.php`, `ConfigConnection.php` (diferem em produção; manter à mão no servidor).
- Também nunca inclui: `ProtectedInfos`, `if0_*.txt`, `.env`, `.claude/`, `CLAUDE.md`, `README.md`, `DEPLOY.md`, `.gitignore`, `deploy/`.
- Migrations só são listadas no final, nunca copiadas.

## Atenção

- A tag `ultimo-deploy` é local (não vai ao GitHub). `-SoMarcar` marca o HEAD; arquivos alterados e não commitados continuam aparecendo na próxima execução.
- `index.php`, `Diretorio.php`, `Conexao.php` e `ConfigConnection.php` nunca são enviados pelo script. Se alterar algum deles, suba manualmente (e cuidado para não sobrescrever os valores de produção).
- Se o script listar muitos arquivos, confira se a referência (`-Desde`) é mesmo o que está em produção.
- Nunca subir credenciais por este fluxo; o `ConfigConnection.php` de produção é mantido à mão no servidor.
