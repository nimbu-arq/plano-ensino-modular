# Receitas: como fazer mudanças comuns

Cada receita diz o que procurar no `index.html` (pesquise o termo em negrito) e o que mudar. Depois de qualquer mudança, siga `TESTES.md`. Antes de editar, **faça uma cópia do arquivo**.

Para mudar nomes, cores e durações dos tipos de bloco, relações e licenças **sem tocar no código**, use `EDITAR-SEM-PROGRAMAR.md`.

## 1. Mudar um texto da tela

1. Pesquise o texto exatamente como aparece (ex.: `Roteiro em PDF`).
2. Troque só as palavras. Não apague aspas, `<`, `>` nem `+`.
3. Recarregue com Ctrl+F5.

Se o texto aparecer em vários lugares, use "substituir tudo" do editor com cuidado e confira cada um.

## 2. Mudar as cores gerais do visual

Pesquise **`:root{`** no começo do `<style>`. As variáveis (`--bg` fundo, `--ink` texto, `--acc` destaque, `--bd` borda…) mudam o visual todo. Há um bloco para o tema claro e outro para o escuro (`data-theme="dark"`): mude os dois.

## 3. Criar um novo tipo de bloco

1. Pesquise **`const T={`** (painel de configuração). Copie uma linha de tipo parecido, por exemplo `leitura:{...}`, e cole com outro nome interno (sem acento ou espaço), por exemplo `oficina2`.
2. Ajuste `n` (nome), `c` (cor), `d` (duração padrão em horas), `l` (`"em"` aula ou `"fora"`), `s` (nome curto).
3. Se o tipo for atividade comum, não precisa de mais nada: ele aparece na paleta e conta horas (`isAct`).
4. Se precisar de comportamento próprio, pesquise onde um tipo parecido aparece (ex.: `"visita"`) para ver o que ele ativa.

## 4. Acrescentar um campo a um bloco (ex.: "Observação interna")

Um campo passa por **quatro pontos**. Use um campo existente simples como modelo (ex.: `resp`, responsáveis) e siga os mesmos quatro lugares:

1. **Tela da janela de edição:** em `<dialog id="dlg">`, acrescente `<label>Observação<input id="f-obs"></label>` (ids de campos do bloco começam com `f-`).
2. **Ao abrir:** em `openDlg`, ponha o valor do bloco no campo: `$("#f-obs").value=n.obs||"";`.
3. **Ao salvar:** no `submit` de `#frm`, leia o campo para o objeto `v`: `v.obs=$("#f-obs").value.trim();`.
4. **Onde mostrar:** em `fill(d,n)` (desenho do cartão), `roteiro` (leitura) ou `mdBuild` (exportação), use `n.obs`.

Os planos antigos não têm `obs`: sempre use `n.obs||""`.

## 5. Mudar o que aparece no PDF dos roteiros

- Cabeçalho (logo, instituição, professores): função **`pHead`**.
- Rodapé e numeração: **`pFoot`**.
- Aparência (fontes, margens, quebras de página): CSS em **`4.4 diagramação dos roteiros em PDF`**.
- Conteúdo de cada aula: `lesson` (dados) e `printAula` (montagem).

## 6. Acrescentar uma aba nova

1. Em `<header>`, copie um botão `data-tab="aulas"` e troque o valor por `nova`.
2. Crie `<section id="p-nova" hidden>…</section>` junto das outras (`#p-aulas`).
3. Em **`function tab(`**, siga como as outras abas são mostradas e chame a função que desenha a sua.
4. Escreva `novaTab()` que preenche `#p-nova` a partir de `S`.

## 7. Acrescentar um ajuste do administrador (servidor)

1. Em `api.php`, ao lado de `fed_name`, use `cfg_get($p,'meu_ajuste','')` e `cfg_set($p,'meu_ajuste',$valor)`. Para gravar, siga o exemplo de `cfg_register` (usa `need_post()` e `admin($p)`).
2. No segundo `<script>`, em `fedPaint` e `fedSave`, leia e envie o campo.
3. Se a tela comum precisar do valor, devolva-o na ação `me`.

## 8. Acrescentar uma ação no servidor

1. No `switch` de `api.php`, copie um `case` parecido (ex.: `case 'teachers':`).
2. Se grava dados: `need_post();` primeiro. Se for só da administração: `admin($p);`.
3. Responda com `out([...])` (sucesso) ou `fail('mensagem', 400)`.
4. No navegador: `const r=await window.__api("minha_acao",{dados})`.

## 9. Feriados e calendário

Pesquise **`feriadosBR`**. A lista segue o calendário brasileiro (com a Páscoa calculada por `pascoa`). Datas especiais de um plano são marcadas pela pessoa, na aba Disciplina.

## 10. Preparar uma versão nova para publicar

1. Mude o texto `versão X.Y · atualizada em DD/MM/AAAA` nos dois html (pesquise `atualizada em`).
2. Acrescente uma seção em `README.md` (histórico) dizendo o que mudou.
3. Atualize a linha "Versão atual" e a tabela de `docs/FUNCIONALIDADES.md`.
4. Faça o `git commit` com uma mensagem curta e envie com `git push`.
5. Servidor: envie `index.html` (e `api.php` só se mudou) e dê Ctrl+F5.

## Quando algo quebrar

- Tela em branco ou botões que não respondem: abra o console do navegador (F12, aba *Console*). A primeira mensagem vermelha indica a linha. Quase sempre falta uma vírgula, aspa ou chave.
- Desfaça a última mudança (volte à cópia) e refaça em passos menores.
