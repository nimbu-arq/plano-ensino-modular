# Arquitetura: como as partes se ligam

Este guia é para quem vai abrir o código e editar sem ajuda de IA. Leia na ordem. Para o significado de cada nome, veja `GLOSSARIO.md` (dados do plano) e `DICIONARIO-CODIGO.md` (funções e prefixos). Para mudanças comuns, veja `RECEITAS.md`. Para conferir antes de enviar, veja `TESTES.md`. Para o formato exato do plano, o banco e a lista completa de ações do servidor, veja `DADOS-E-API.md`.

## 1. Os arquivos

| Arquivo | O que é |
|---|---|
| `index.html` | A ferramenta inteira: aparência (CSS), telas (HTML) e comportamento (JavaScript). É um arquivo só, de propósito: para atualizar, troque o arquivo. |
| `api.php` | O servidor (PHP com SQLite): contas, planos, versões, arquivos, cópias, rede de instalações. Só existe na versão com servidor. |
| `config.js` | Seus ajustes (nomes, cores, durações). Opcional. Copie de `config.exemplo.js`. Não é apagado ao atualizar. |
| `criar_usuarios.php`, `redefinir_senha.php` | Ferramentas de linha de comando e de emergência para contas. |
| `.htaccess` | Impede o acesso direto ao banco de dados. |
| `plano-ensino-modular.html` (pasta `sem-servidor`) | A mesma ferramenta sem conta nem servidor: guarda tudo no navegador. |

A versão do servidor e a sem servidor compartilham quase todo o código. A diferença é o segundo `<script>` (conta, login, administração), que só existe no `index.html` do servidor.

## 2. A ordem dentro do `index.html`

1. `<style>`: toda a aparência. As cores e medidas globais ficam em `:root`.
2. `<body>`: as telas (abas `#p-rede`, `#p-aulas`, `#p-disc`…) e as janelas (`<dialog id="dlg">` é a de edição de bloco). Um comentário logo depois de `<body>` lista os ids.
3. Primeiro `<script>`: a ferramenta toda. Começa com um **mapa do código** (comentário) e depois seções numeradas. Pesquise por `SEÇÃO` no editor para pular de uma a outra.
4. Segundo `<script>` (só servidor): conta e administração. Fala com o servidor por `api()`.

## 3. A ideia central: um estado e um redesenho

Tudo gira em torno de uma variável, `S` (o plano). Ela tem `S.info` (disciplina), `S.nodes` (blocos), `S.edges` (ligações), `S.refs` (referências).

O ciclo é sempre este:

1. A pessoa faz algo (clica, digita, arrasta).
2. Um *listener* muda `S` (por exemplo, `n.dur=2`).
3. Chama `save()` (grava, com um atraso de 0,7 s, no navegador ou no servidor).
4. Chama `render()` (redesenha a rede) e, conforme a aba, `aulasTab()`, `agenda()` etc.

Regra prática: **nunca mexa na tela diretamente para guardar uma informação. Mude `S`, salve e redesenhe.** A tela sempre se refaz a partir de `S`.

## 4. O tempo dos blocos (a parte mais delicada)

Cada bloco tem `dur` (horas em aula) e `dfo` (horas fora de aula), em horas (número decimal: 1,5 = 1 h 30).

- **Bloco comum em uma aula:** o tempo todo vai nessa aula.
- **Bloco comum em várias aulas (`aulas:[1,2,3]`):** o tempo se reparte. A divisão padrão usa `shMin(minutos, aulas, n)`, que dá o resto às primeiras aulas. Quem quer outra divisão digita minutos por aula; eles ficam em `S.info.aulas[n].ov[idDoBloco]`.
- **Bloco composto (cabeçalho + etapas):** a duração é **sempre a soma das etapas**. Cada etapa tem a sua `dur`, digitada à mão. O cabeçalho nunca tem duração própria: `stSync()` recalcula `dur`, `dfo` e `aulas` do cabeçalho a cada `render()`. O tempo de uma etapa por aula, quando difere da divisão igual, fica em `S.info.aulas[n].so[idDaEtapa]` (e `dur` da etapa é a soma desses valores).
- **Etapa sem aula marcada** segue a última aula da etapa anterior (`stEA`).

Funções que devem ser usadas para tempo (não reinvente a conta): `hrs`, `shMin`, `stMinOf`, `stMinIn`, `lesson`.

## 5. A aba Aulas

`lesson(n, blocos)` monta os itens da aula `n`: cada bloco com seus minutos, intervalos e atividades fora de aula. `aulasTab()` só desenha o que `lesson` devolve. O roteiro em PDF (`printAula`) usa a mesma `lesson`. Se uma conta de tempo estiver errada na aba Aulas, o lugar de corrigir é `lesson` ou `stMinIn`/`stMinOf`.

## 6. Blocos compostos (modelo empilhado)

Um bloco composto é uma pilha: o cabeçalho em cima e as etapas coladas abaixo. Cada etapa guarda `su` (o bloco de cima) e `sj` (`"z"` = nova etapa; `"w"` = variação da mesma etapa). `stChain`, `stSlots` e `stHeadOf` percorrem a pilha. `stLayout` posiciona as etapas na tela (só quando a rede está visível). A janela do cabeçalho tem uma aba **etapas** (`etDraw`).

O modelo antigo (`cp*`) ainda existe para planos antigos.

## 7. Impressão e PDF

O PDF dos roteiros usa a impressão do navegador. O código monta um `#proc` (conteúdo) e ativa a classe `pr-rot` no `<body>`. O CSS de impressão está em `@media print` e `@page pr`. Cabeçalho do PDF: `pHead`; rodapé: `pFoot`.

## 8. O servidor (`api.php`)

Um único arquivo. O navegador chama `api.php?a=AÇÃO` (a ação é o que vem depois de `case` no `switch` grande). As principais:

| Grupo | Ações |
|---|---|
| Conta | `me`, `login`, `register`, `logout_all`, `profile`, `passwd`, `forgot`, `reset` |
| Planos | `list`, `load`, `save`, `create`, `delete`, `trash*`, `hist`, `hist_restore`, `public` |
| Arquivos | `up_part`, `arq`, `arq_info`, `arq_gc` |
| Coleções e referências | `cols`, `col_save`, `refs`, `refsave` |
| Administração | `users`, `user_create`, `user_del`, `cfg_register`, `backup`, `backup_all`, `restore`, `arq_rebase` |
| Rede de instalações | `feed`, `fed_*` |

Banco: SQLite, criado automaticamente (`CREATE TABLE IF NOT EXISTS` no início de `db()`). Tabelas: `users`, `docs` (planos), `versions` (histórico), `files`, `cols`, `refbase`, `cfg` (ajustes do sistema), entre outras. Ajustes do sistema (nome da instalação, cadastro livre) ficam em `cfg`, lidos e gravados com `cfg_get` e `cfg_set`.

Cada ação que altera dados usa `need_post()` (só aceita POST com a chave CSRF). Ações de administração chamam `admin($p)`.

## 9. Regras para não quebrar

- Mexa em **uma coisa por vez** e confira (veja `TESTES.md`).
- Os nomes entre aspas em `T` (`pratica`, `leitura`…) são internos e gravados nos planos: **não renomeie**; mude só o campo `n` (nome mostrado).
- Depois de mudar o formato de um dado guardado em `S`, planos antigos continuam existindo. Trate o dado ausente (`n.campo||valor`) em vez de supor que existe.
- Ao editar texto do guia dentro do `index.html`, mantenha as etiquetas HTML fechadas.
- Mantenha as duas versões (servidor e sem servidor) iguais nas partes comuns.

## Presença (4.19)

Tabela `presence` em `api.php` (uma linha por usuário). O código do navegador está na seção "PRESENÇA" do script principal: `presPing` envia o sinal, `presBar` desenha as iniciais no topo, `presTag` marca o bloco na rede, `presDlg` avisa na janela do bloco. A opção de não aparecer fica em `cfg` (`nopres_<id>`).
