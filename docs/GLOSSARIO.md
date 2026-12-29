# Glossário: nomes no código e o que significam

O código usa nomes curtos. Esta tabela traduz cada um para o conceito da ferramenta. Serve para quem abre o `index.html`, o `api.php` ou um plano exportado em JSON e quer entender o que está vendo.

## O plano

O plano é guardado como um objeto JSON. No código ele se chama **`S`** (de *state*, estado).

| Nome | Significado |
|---|---|
| `S.info` | dados da disciplina: nome, período, professores, módulos, calendário, licença |
| `S.nodes` | a lista de **blocos** |
| `S.edges` | a lista de **ligações** entre blocos |
| `S.refs` | as **referências** bibliográficas do plano |
| `S.draw` | desenhos livres na rede (linhas, retângulos, textos, regiões) |
| `S.cores` | cores próprias deste plano para os tipos de bloco |

### `S.info`, a disciplina

| Nome | Significado |
|---|---|
| `nome` / `apel` | nome completo / apelido curto mostrado no topo |
| `per`, `ini`, `fim` | período letivo, data de início e de fim |
| `prof`, `inst`, `curso`, `cod` | professores, instituição, curso, código da disciplina |
| `ementa`, `objg`, `obje`, `met`, `aval` | ementa, objetivo geral, objetivos específicos, metodologia, avaliação |
| `mods` | lista de **módulos** (grandes etapas da disciplina) |
| `total`, `sem`, `hamin` | total de aulas, aulas por semana, minutos de uma hora-aula |
| `cal` | calendário: dias de aula, horário, datas marcadas |
| `aulas` | ajustes de cada aula (ordem dos blocos, horários) |
| `lic` | licença do plano |
| `priv` | plano visível só para quem entrou na ferramenta |
| `rels` | relações próprias deste plano (se não houver, valem as do painel de configuração) |
| `tags` | marcadores do plano, como objetivos e temas |

## Os blocos (`S.nodes`)

| Nome | Significado |
|---|---|
| `id` | identificador único do bloco |
| `type` | tipo do bloco: `pratica`, `leitura`, `visita`, `caixa`, `dist`, `ref`, `midia`… (lista no painel de configuração) |
| `title`, `desc`, `sint` | título, descrição, síntese |
| `dur`, `dfo` | horas em aula, horas fora de aula |
| `um` | unidade: horas ou horas-aula (`ha`) |
| `local`, `lug`, `lugt` | em aula ou fora; em sala ou externo; nome do lugar externo |
| `mod` | módulo a que o bloco pertence |
| `aulas` | aulas em que o bloco acontece |
| `x`, `y`, `w`, `h` | posição e tamanho do bloco na rede |
| `on` | `false` quando o bloco foi tirado da tela, mas continua guardado |
| `gh` | **fantasma** (lâmpada apagada): não entra nas contas |
| `av`, `pts` | avaliativo (`"sim"`/`"nao"`) e quantos pontos vale |
| `fmt`, `gsz` | individual ou em grupo; pessoas por grupo |
| `dt` | no bloco Distinção, a palavra da distinção (sem o `#`) |
| `refId` | no bloco Referência, qual referência de `S.refs` ele mostra |
| `rv` | **registros** após a aula (não saem para quem não entrou nem para a rede) |
| `np`, `ev` | **nota do professor** (1 a 5) e **visões dos estudantes** incorporadas da avaliação do semestre (não saem para quem não entrou nem para a rede) |
| `resp`, `conv` | responsáveis e professor convidado |
| `tg` | marcadores ligados ao bloco |

### Blocos compostos (etapas e variações)

Um bloco composto é uma **pilha**: o bloco principal e, abaixo dele, uma corrente de blocos.

| Nome | Significado |
|---|---|
| `su` | o bloco de cima na pilha (quem é a "mãe" desta etapa) |
| `sj` | junção com o de cima: `"z"` nova etapa (zigue-zague), `"w"` variação da mesma etapa (onda) |
| `vs` | qual variação está escolhida naquela etapa |
| `cp` | visão calculada da pilha, usada pela tela (não é guardada) |

### Origem, linhagem e rede

| Nome | Significado |
|---|---|
| `or` | de onde o bloco veio quando foi trazido de outro plano: plano, bloco, data e como (`how`: ajuste, variação, recombinação, cópia) |
| `lin` | chave da **linhagem**: blocos com a mesma chave são versões uns dos outros |
| `fx` | **compartilhado na rede**: o bloco aparece para as instalações parceiras |
| `ofs` | estado no Laboratório de criação (antes Oficina): `r` rascunho, `t` em teste, `p` publicado |
| `fed` | o bloco veio de outra instalação: nome (`n`), endereço (`u`), id na origem (`id`), licença (`lic`), plano de origem (`pl`), data (`d`), retrato da versão trazida (`o`, `h`, `h2`) e versão que você decidiu manter (`sk`) |

## As ligações (`S.edges`)

| Nome | Significado |
|---|---|
| `from`, `to` | bloco de onde a ligação sai e para onde vai |
| `rt` | tipo de relação (`prep`, `aprof`, `fund`…) |
| `dir` | sentido da seta, quando difere do padrão da relação |
| `lb` | rótulo escrito à mão |
| `st` | espessura da linha |
| `fs`, `ts` | lado do bloco de onde sai e onde chega |

## No código do `index.html`

| Nome | Significado |
|---|---|
| `T` | tipos de bloco (painel de configuração) |
| `RELDEF` | relações padrão (painel de configuração) |
| `LICS`, `LICN` | licenças e nomes curtos (painel de configuração) |
| `save()` | grava o plano (no navegador ou no servidor) |
| `render()` | redesenha a tela a partir de `S` |
| `byId(id)` | acha um bloco pelo `id` |
| `isAct(n)` | diz se o bloco é uma atividade (conta horas) |
| `isRO()` | a tela está em modo só leitura (quem não entrou) |
| `esc(t)` | protege um texto antes de pôr na tela |
| `PEM_CONFIG` | os valores do `config.js` |
| `icsBuild()` | monta a agenda .ics das aulas (datas, horários, blocos, feriados) |
| `COLS` | as coleções: carregar, salvar, pôr e tirar blocos (no servidor ou, sem servidor, no navegador, em `pemCols`) |
| `window.__api(ação, dados)` | conversa com o `api.php` (versão com servidor) |

## No `api.php`

| Nome | Significado |
|---|---|
| `docs` | tabela dos planos no banco |
| `cfg` | tabela de ajustes guardados pelo próprio sistema (cadastro livre, rede de instalações) |
| `docs.ics` | a agenda do plano em formato .ics, guardada a cada salvamento; lida em `a=ics&p=…` (com `&k=` nos planos só com login) |
| `cols` | tabela das **coleções** de blocos: nome, descrição, cor, quem criou, `shared` (compartilhada na rede) e `items`, a lista de blocos `{d: id do plano, n: id do bloco}`; as compartilhadas vão no `feed` só com os blocos que já saem na rede |
| `a=…` | a ação pedida, por exemplo `a=load`, `a=save`, `a=feed` |
| `feed` | o endereço público com os blocos compartilhados na rede |
| `fed_*` | funções da **rede de instalações** (federação) |

- **Presença** (4.19): sinal de que outra pessoa está com o mesmo plano aberto (`presence` no servidor; `presPing`, `presBar`, `presTag`, `presDlg` no código).

- **Margem** (4.20): tipo de bloco (`margem` em `T`) que reserva tempo numa aula; conta nas somas mas é filtrado do plano de ensino, markdown, linha do tempo e apresentação (`n.type!=="margem"`).

- **Linha do tempo** (vista da rede, `KV.v==="tempo"`; barras e pontos desde a 4.38/4.40): `kLayout` calcula `meta.B[id]={bx,bw,span,hh,au}` (posição e largura; `span` é verdadeiro quando o bloco tem mais de uma aula e então vira barra do primeiro ao último dia, com um ponto claro em cada aula de `au`; com uma aula é um ponto) e `kDraw` desenha o cabeçalho (meses, número e data da aula), as faixas, as setas e o gráfico de carga. `KV.ttudo` guarda a escala ("ver tudo").
- **Carga em aula** (4.38): horas em aula do bloco divididas igualmente pelas suas aulas, somadas por aula; a capacidade é 5 × `S.info.hamin` minutos (250 min com 50 min por hora/aula).
- **Distinções, vista** (4.36, `KV.v==="dist"`): `kDistDraw` liga cada distinção aos blocos que a usam; clicar numa distinção (`data-kd`) destaca seus blocos.

- **Data de entrega** (4.39): campo `ent` do bloco (texto AAAA-MM-DD, vazio = sem entrega), editado em `#f-ent` na janela do bloco. Aparece em negrito no cronograma do plano (`entRow`, `entTx`), na agenda (`ENT`, `entChip`), no `.ics` (`Entrega ·`) e nos cartões. Independe de `aulas` e das horas do bloco; o bloco Margem não usa.

- **Ver como estudante** (4.41): botão `#estbtn` abre `?p=ID&est=1`. Com `EST` verdadeiro o cliente não usa a sessão: chama `public&est=1` (o servidor devolve a versão pública via `strip_private`), mostra a faixa `#estbar` e esconde entrar/conta.

- **refproxy**: ação do servidor que consulta ISBN/DOI em nome de quem está logado, só em 5 serviços permitidos.
- **BibTeX / RIS**: formatos abertos de referências bibliográficas, lidos por Zotero, Mendeley, EndNote e LaTeX.
- **ODT**: formato aberto de documento de texto (LibreOffice).
