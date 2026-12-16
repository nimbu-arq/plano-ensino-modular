# Dicionário do código: prefixos, nomes e campos de tempo

Complementa o `GLOSSARIO.md` (que explica os dados do plano: `S`, `S.info`, blocos, ligações). Aqui estão as **famílias de funções**, os **campos de tempo** e as **convenções de ids e classes**. Para achar uma função, pesquise o nome no `index.html`: cada seção numerada (pesquise `SEÇÃO`) agrupa funções do mesmo assunto.

## Prefixos de funções

| Prefixo | Assunto | Exemplos |
|---|---|---|
| `st` | bloco composto **empilhado** (cabeçalho e etapas) | `stSync`, `stEA`, `stMinOf`, `stMinIn`, `stHeadOf`, `stLayout`, `stIsHead` |
| `cp` | bloco composto do modelo **antigo** (posições com variantes) | `cpDraw`, `cpAgg` |
| `cx`, `bx` | **caixa preta** (sugestão de bloco) | `cxGen`, `cxAdopt` |
| `au` | **aba Aulas** (um roteiro por aula) | `aulasTab`, `auSet`, `auMove` |
| `pa` | **tempo por aula** no formulário do bloco | `paSel`, `paRender` |
| `f` (com maiúscula) | **arquivos**: envio e anexos | `fPut`, `fRun`, `fToast` |
| `k` | **vistas da rede** (livre, círculo, lente) | `kLayout`, `kDraw`, `kLens` |
| `d` | **desenho livre** sobre a rede | `dRender`, `dEdit` |
| `dt` | **distinções** (#palavra) | `dtDraw`, `dtFill` |
| `df` | **comparar versões** (diff) | `dfOpen`, `dfPaint` |
| `col` | **coleções** de blocos | `colDlg`, `colBring` |
| `b` | **biblioteca** de blocos | `bPaint`, `bFind` |
| `ics` | agenda **.ics** | `icsBuild`, `icsOpen` |
| `m` | **mídias** | `mOpen`, `mvDraw` |
| `of` | **Laboratório de criação** | `ofApply`, `ofSet` |
| `fed`, `pkg` | **rede de instalações** (federação) | `fedOpen`, `pkgExport` |
| `print`, `p` | **PDF e impressão** | `printAula`, `pHead`, `pFoot` |
| `md` | **markdown** (`md` converte; `mdBuild` exporta) | `md`, `mdBuild`, `mdExport` |
| `u`, `ad` | **conta** e **administração** (2º script) | `uTab`, `adTab`, `adList` |

## Funções que você vai procurar mais

| Função | O que faz |
|---|---|
| `save()` | grava o plano (com pequeno atraso) |
| `render()` | redesenha a rede a partir de `S` |
| `byId(id)` | acha um bloco |
| `eff(n)` | bloco efetivo (com variante escolhida) |
| `isAct(n)` | é atividade (conta horas)? |
| `hrs(lista)` | soma horas: `.em` em aula, `.fo` fora (em horas) |
| `shMin(total, aulas, n)` | parte do total (em minutos) que cabe à aula `n`; o resto vai às primeiras |
| `lesson(n, blocos)` | itens e tempos da aula `n` |
| `openDlg(id)` | abre a janela de edição do bloco |
| `tab(nome)` | troca de aba |
| `rangeTxt([1,2,3])` / `parseAulas("1-3")` | converte lista de aulas em texto e de volta |
| `fmtMin(minutos)` | texto "1 h 30 min" |
| `esc(texto)` | protege um texto antes de pôr na tela (use sempre ao montar HTML) |

## Campos de tempo (cuidado: unidades diferentes)

| Campo | Onde | Unidade | Significado |
|---|---|---|---|
| `dur` | bloco | **horas** | tempo em aula (no cabeçalho composto, a soma das etapas) |
| `dfo` | bloco | **horas** | tempo fora de aula |
| `aulas` | bloco | lista de números | aulas em que o bloco acontece |
| `S.info.aulas[n]` | plano | objeto | ajustes da aula `n` |
| `…aulas[n].ov[id]` | plano | **minutos** | minutos de um bloco comum nessa aula, quando digitados |
| `…aulas[n].so[id]` | plano | **minutos** | minutos de uma **etapa** nessa aula, quando digitados |
| `…aulas[n].ord` | plano | lista de ids | ordem dos blocos na aula |
| `…aulas[n].du`, `hi` | plano | minutos, `"HH:MM"` | duração e início da aula |
| `hd0`, `hf0`, `ha0`, `hv0`, `hp0` | cabeçalho | vários | cópia dos valores originais do bloco, guardada ao empilhar (para restaurar ao desempilhar) |

Cuidado: `dur` é em **horas** e `ov`/`so` em **minutos**. Para converter: `dur*60` e `min/60`.

## Ids e classes (para achar o HTML)

| Padrão | Onde |
|---|---|
| `#f-…` | campos da janela de edição de bloco (`#f-tipo`, `#f-dur`, `#f-aulas`) |
| `#p-…` | abas (`#p-rede`, `#p-aulas`) |
| `#u-…`, `#ad-…` | conta e administração |
| `#c-…` | cartão de leitura |
| `data-act`, `data-sa`, `data-sd` | botões e campos que o JavaScript localiza (não renomeie sem trocar nos dois lados) |
| classe `.node` | um cartão na rede (`data-id` é o id do bloco) |
| classe `.hmi` | par de campos "h" e "min" |
| classe `.mute` | texto de apoio, cinza |

## Convenções do código

- Funções ficam na raiz do `<script>`; o resto do arquivo as chama pelo nome.
- `$(...)` é o atalho de `document.querySelector`; `$$(...)`, de `querySelectorAll`.
- Todo texto vindo do plano passa por `esc()` antes de entrar em HTML. Se criar uma tela nova, faça igual.
- Variáveis de uma letra maiúscula: `S` plano, `T` tipos de bloco, `Z` zoom.
- Comentários em português explicam o porquê. A numeração das versões (por exemplo "4.4") nos comentários de CSS remete ao histórico em `README.md`.
