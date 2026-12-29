# Dados e API

Referência do que o programa guarda e de como o navegador conversa com o servidor. Para a visão geral do código, veja `ARQUITETURA.md`; para os nomes das variáveis, `DICIONARIO-CODIGO.md`.

Vale para a versão **com servidor** (`api.php`). A versão sem servidor guarda o mesmo plano (formato da seção 1) no navegador e em arquivos baixados.

## 1. O plano (JSON)

Um plano é um único objeto JSON, guardado inteiro em `docs.json`. O servidor só exige que tenha `nodes` e `edges` (listas) e no máximo `MAX_BYTES` (4 MB). Todo o resto é lido pelo navegador, que preenche o que faltar com valores padrão ao abrir (função de abertura no começo do script principal).

```
{
  "info":  { ... dados da disciplina, calendário e ajustes ... },
  "cores": { "pratica": "#e63b27", ... },   // cor de cada tipo de bloco (sobrepõe a padrão)
  "refs":  [ ... referências bibliográficas ... ],
  "nodes": [ ... blocos ... ],
  "edges": [ {"from":"b1","to":"b2","rt":"fund"} ],  // ligações; rt = relação
  "draw":  [ ... desenhos livres e ligações do quadro ... ]
}
```

### 1.1 `info` (a disciplina)

| Campo | O que é |
|---|---|
| `nome`, `apel`, `cod`, `curso`, `inst`, `per` | Nome, apelido, código, curso, instituição e período (ex. `2026.2`) |
| `prof` | Professores (texto) |
| `ch` | Carga horária prevista, em horas/aula |
| `total`, `sem` | Total de aulas e aulas por semana |
| `hamin` | Minutos de uma hora/aula (padrão 50) |
| `mods` | Lista dos nomes dos módulos pedagógicos |
| `ementa`, `objg`, `obje`, `met`, `aval` | Textos do plano: ementa, objetivo geral, objetivos específicos, metodologia, avaliação |
| `cal` | Calendário: `ini`, `fim` (datas `AAAA-MM-DD`), `dias` (dias da semana, 0 = domingo), `hi` (hora de início padrão), `dura` (duração padrão da aula, em horas), `ivm`/`ivh`/`iva`/`ivd` (intervalo fixo: modo, horário, depois de quantos minutos, duração), `marks` (feriados e datas marcadas) |
| `aulas` | Ajustes por aula, chave = número da aula: `hi` (início), `du` (duração), `ord` (ordem dos itens), `iv` (intervalos), `ov` (minutos digitados por bloco comum), `so` (minutos digitados por etapa), `np` (blocos fora do plano de ensino), `fx` (intervalo fixo desta aula) |
| `um` | Unidade digitada nos formulários: `hm` (h e min) ou `ha` (horas/aula) |
| `tags` | Objetivos e etiquetas (`id`, `n`, `k`) |
| `rels` | Relações entre blocos (nome, cor, tracejado, seta) |
| `edit`, `pu` | Quem pode editar: `all`, `prof` ou `lock`; `pu` = professores vinculados (`[{"u":id}]`) |
| `priv` | Disciplina oculta para quem não entrou |
| `rx`, `pe`, `psx`, `logo`, `lic`, outros | Ajustes de recursos ligados, página de plano de ensino, logo e licença |

### 1.2 Blocos (`nodes`)

Campos de todo bloco:

| Campo | O que é |
|---|---|
| `id` | Identificador único (texto) |
| `type` | Tipo: `expositiva`, `drops`, `leitura`, `pratica`, `orientacao`, `visita`, `discussao`, `evento`, `sintegracao`, `caixa`, `cxok`, `margem`, `ref`, `param`, `comentario`, `dist`, `midia` |
| `title`, `desc`, `sint` | Título, descrição e síntese |
| `x`, `y`, `w`, `h` | Posição e tamanho na rede |
| `on` | `false` = bloco apagado (lâmpada apagada) |
| `gh` | Bloco fantasma (some para visitantes) |

Campos dos blocos de atividade (os tipos de `isAct`: todos os de aula, mais `caixa` e `margem`):

| Campo | O que é |
|---|---|
| `dur` | Tempo em aula, **em horas** |
| `dfo` | Tempo fora de aula, em horas |
| `aulas` | Lista de aulas (números) em que acontece |
| `mod` | Módulo pedagógico |
| `lug`, `lugt` | Local: `sala` ou `ext` (externo) e onde |
| `ent` | Data de entrega da atividade (AAAA-MM-DD, opcional; independe das aulas) |
| `resp` | Responsáveis |
| `fmt`, `gsz`, `av`, `pts` | Só prática: individual ou grupo, tamanho do grupo, avaliativa, pontos |
| `tg` | Etiquetas e objetivos marcados (ids de `info.tags`) |
| `rv` | Registros após a aula |
| `np` | Nota do professor (1 a 5) para o aprendizado, usada no indicador combinado da avaliação do semestre (não sai na visão pública) |
| `ev` | Visões dos estudantes incorporadas pela equipe: lista de `{s semestre, n respostas, ap média, c {l,a,p}, w peso %, t texto, d data, f formulário}` (não sai na visão pública nem na rede) |
| `anx` | Anexos (`k` tipo, `t` título, `u` endereço, `priv` privado) |
| `su`, `sj` | Etapa de um bloco composto: `su` = id do cabeçalho; `sj` = grupo |
| `cp` | Bloco composto antigo (variações e etapas internas) |
| `or`, `lin` | Origem e linhagem (de que bloco veio, em que geração) |
| `fed`, `fx`, `lic`, `src` | Rede de instalações: origem, compartilhado, licença e plano de origem |
| `ofs` | Estado na Oficina (`r`, `p`, `t`) |
| `bx` | Caixa preta (princípio, histórico de sugestões) |

Regras que mais importam:

- `dur` e `dfo` são **horas**; os minutos digitados por aula (`info.aulas[n].ov` e `.so`) são **minutos**.
- Um bloco de **Margem** (`type: "margem"`) tem só `dur` e uma única aula; `dfo` é sempre 0, sem módulo nem descrição.
- Etapas (`su`) não têm aulas próprias no cabeçalho: o cabeçalho soma o tempo das etapas e reúne as aulas.

## 2. O banco (SQLite)

Arquivo `data/plano.sqlite`, criado sozinho (`db()` em `api.php`). Todas as tabelas usam `CREATE TABLE IF NOT EXISTS`; colunas novas entram por `ALTER TABLE` ao abrir.

| Tabela | Para quê | Colunas principais |
|---|---|---|
| `users` | Contas | `id`, `email` (o login, pode não ser e-mail), `name`, `pass` (hash), `created_at`, `mail` (e-mail de recuperação), `inst`, `role`, `affs`, `pv` (versão da senha: troca encerra sessões), `adm`, `teach` |
| `docs` | Planos | `id`, `json` (o plano), `version`, `label`, `updated_at`, `updated_by`, `deleted_at`/`deleted_by` (lixeira), `ics` (agenda) |
| `versions` | Histórico de cada plano | `id`, `doc_id`, `json`, `version`, `saved_at`, `saved_by`, `note` (guardado por 120 dias) |
| `files` | Arquivos enviados | `id`, `name`, `size`, `by_id`, `at` (o conteúdo fica em `data/arquivos/<id>`) |
| `cols` | Coleções de blocos | `id`, `name`, `descr`, `color`, `items` (JSON: `{d: plano, n: bloco}`), `by_id`, `shared` |
| `refbase` | Base comum de referências | `id`, `json`, `updated_at`, `updated_by` |
| `cfg` | Ajustes do sistema | `k`, `v` (cadastro livre, rede de instalações, `nopres_<id>`, chaves) |
| `aval` | Avaliação do semestre, um formulário por plano | `doc_id`, `open`, `w` (peso padrão, %), `items` (JSON: `{k bloco, t título, g, gl, comp}`), `intro`, `dec` (JSON: decisão por bloco `{st: guard/inc/nao, w, at}`), `opened_at`, `updated_at` |
| `aval_r` | Respostas da turma (anônimas) | `id`, `doc_id`, `tok` (código aleatório do aparelho; uma resposta por aparelho), `at`, `ans` (JSON por bloco: `a` 1–5, `c` l/a/p, `t` comentário) |
| `presence` | Quem está em qual plano agora | `user_id`, `doc_id`, `block`, `editing`, `at` (efêmero; linhas com mais de 24 h são apagadas) |
| `resets` | Links de redefinição de senha | `h` (hash do código), `uid`, `exp` |
| `attempts` | Tentativas de entrada por IP | `ip`, `at` (limpa a cada 15 min) |
| `plans`, `shared` | Restos de versões antigas (um plano por conta, plano único); só migração | — |

## 3. Como o navegador chama o servidor

- Endereço: `api.php?a=AÇÃO`; planos pelo `&p=<id>`.
- Corpo em JSON (`Content-Type: application/json`), no máximo 4 MB. Exceções: `up_part` (corpo bruto) e `restore` (arquivo).
- **Ações que mudam dados são POST** e levam o cabeçalho `X-CSRF` com a chave devolvida por `me` ou `login`. Sem ele: 403 `csrf`.
- Sessão por cookie (`plano_<hash da pasta>`), 30 dias, `HttpOnly`, `SameSite=Lax`, `Secure` quando há HTTPS.
- Respostas sempre em JSON. Erro = `{"error":"codigo"}` com o status HTTP.

### Gravação e conflitos

`save` leva `state` e `base` (a versão que o navegador abriu). Dentro de uma transação, se a versão no banco for diferente de `base`, o servidor **não grava** e responde 409 com `{"error":"conflict","version":N,"state":{...}}`. Se for igual, guarda o estado anterior em `versions` e grava com `version+1`.

### Códigos de erro

| Código | Status | Quando |
|---|---|---|
| `unauthorized` | 401 | Precisa entrar |
| `forbidden` | 403 | Só administração |
| `csrf` | 403 | Faltou ou errou a chave `X-CSRF` |
| `locked`, `mode_admin` | 403 | Plano travado ou modo de edição que só a administração muda |
| `method` | 405 | Ação exige POST |
| `bad_request`, `bad_json`, `bad_state`, `bad_ics` | 400 / 422 | Corpo inválido |
| `too_large` | 413 | Corpo ou arquivo acima do limite |
| `not_found` | 404 | Não existe |
| `conflict`, `last`, `login_taken` | 409 | Versão mudou; último plano não se exclui; usuário já existe |
| `login_invalid`, `email_invalid`, `password_short`, `no_teachers` | 422 | Dados recusados |
| `too_many` | 429 | Muitas tentativas por IP |
| `server` | 500 | Erro interno (detalhe no log do PHP) |

## 4. Ações (`api.php`)

"Quem": **livre** = sem login; **login** = qualquer conta; **admin** = só administração. Gerada a partir dos `case` do `switch`; se acrescentar uma ação, acrescente a linha aqui (`grep -c "^    case '" api.php` dá o total, hoje 61).

| Ação | Método | Quem | Parâmetros (corpo JSON, salvo indicação) | O que faz |
|---|---|---|---|---|
| `me` | GET | livre | — | Estado da sessão: usuário atual (ou nulo), chave `csrf`, se o cadastro está aberto, nome da instalação, aviso de senha inicial do admin, rede de instalações. |
| `register` | POST | livre | email, name, pass | Cria conta pela tela de entrada (só se o cadastro livre estiver aberto). Exige e-mail válido e senha de 8 ou mais caracteres. |
| `login` | POST | livre | email, pass | Entra. Devolve usuário e `csrf`. Máximo de 10 tentativas por IP em 15 min. |
| `profile` | GET | login | — | Dados da própria conta (inclui `presHide`). |
| `profile_save` | POST | login | name, mail, inst, role, affs, teach | Grava os dados da própria conta. |
| `passwd` | POST | login | cur, pass | Troca a senha sabendo a atual; encerra as outras sessões. |
| `delete_me` | POST | login | pass | A pessoa exclui a própria conta, confirmando a senha. |
| `users` | GET | admin | — | Lista de contas. |
| `arq_rebase` | POST | admin | — | Depois de mudar a pasta ou o endereço, ajusta os links dos arquivos. |
| `plan_mode` | POST | admin | p, mode | Quem pode editar o plano: `all`, `prof` (professores vinculados) ou `lock`. |
| `teachers` | GET | login | — | Contas que podem ser vinculadas como professoras de um plano. |
| `user_create` | POST | admin | login, name, pass, same | Cria conta (usuário livre, com ou sem e-mail). |
| `user_pass` | POST | admin | id, pass | Define senha nova e encerra as sessões da conta. |
| `feed` | GET | livre (chave) | k | Rede de instalações: o que esta instalação compartilha; completo só para quem foi aceito (com a chave). |
| `fed_req` | GET | livre (servidor a servidor) | from, k, name | Outra instalação pede para seguir esta. |
| `fed_check` | GET | livre (servidor a servidor) | h, to | Confere se o pedido de seguir saiu mesmo daqui. |
| `fed_bye` | GET | livre (servidor a servidor) | k | Uma seguidora deixou de seguir. |
| `fed_cfg` | POST | admin | add, ask, at, del, lic, name, on, st | Ajustes da rede de instalações. |
| `fed_list` | GET | login | — | Lista de instalações parceiras (sem os blocos). |
| `fed_pull` | GET | login | f, i | O servidor busca os blocos de uma parceira. |
| `cfg_register` | POST | admin | on | Abre ou fecha o cadastro livre. |
| `user_adm` | POST | admin | id, adm | Liga ou desliga a administração de uma conta (a conta `admin` é fixa). |
| `user_del` | POST | admin | id | Exclui uma conta (a `admin` não pode ser excluída). |
| `logout_all` | POST | login | — | Encerra as sessões da conta em outros aparelhos. |
| `forgot` | POST | livre | who | Pede o link de redefinição por e-mail. A resposta é sempre a mesma. |
| `reset_check` | GET | livre | t (na URL) | Confere se o link de redefinição ainda vale. |
| `reset` | POST | livre | token, pass | Define a senha nova a partir do link. |
| `logout` | POST | livre | — | Sai. |
| `load` | GET | login | p (na URL) | Plano completo (estado + versão + id). |
| `public` | GET | livre | p (na URL) | Leitura sem login: o mesmo plano, sem registros após a aula, mídias/anexos privados nem o usuário que editou (`strip_private`). Sem login, a Oficina e planos marcados como ocultos ficam de fora. Com `est=1` devolve sempre a versão pública, mesmo com sessão (4.41). |
| `aval_state` | GET | livre | p (na URL) | Só diz se o formulário da avaliação está aberto (para o ícone do menu). Plano que não é visível sem login: sempre fechado. |
| `aval_form` | GET | livre | p (na URL) | O formulário aberto: título do plano, texto de abertura e itens (id, título, tipo). |
| `aval_send` | POST | livre | tok, ans, p (na URL) | Grava a resposta anônima do aparelho (reenviar substitui). Recusa se o formulário estiver fechado; no máximo 3000 respostas por plano. |
| `aval_get` | GET | equipe do plano | p (na URL) | Configuração, respostas (sem o código do aparelho) e decisões. Equipe = administração e quem pode editar o plano. |
| `aval_cfg` | POST | equipe do plano | items, w, intro, open | Salva a escolha dos itens, o peso padrão, o texto e abre ou fecha o formulário. |
| `aval_dec` | POST | equipe do plano | k, st (`pend`, `guard`, `inc`, `nao`), w | Decisão sobre um bloco. A incorporação ao registro é feita no navegador, com o salvamento normal do plano. |
| `aval_rdel` | POST | equipe do plano | id | Apaga uma resposta. |
| `aval_rign` | POST | equipe do plano | id, ign (0/1) | Marca ou desmarca a resposta como "não considerar" (coluna `ign`); ignoradas ficam fora das estatísticas. |
| `presence` | POST | login | ed, bl, p (na URL) | Sinal de presença (a cada ~20 s). Devolve quem mais está no mesmo plano. |
| `presence_pref` | POST | login | hide | A pessoa escolhe não aparecer para as outras. |
| `presence_all` | GET | admin | — | Quem esteve ativo na última hora e em qual plano. |
| `version` | GET | livre | p (na URL) | Consulta leve: número da versão e quem salvou por último. O navegador pergunta a cada 6 s. |
| `list` | GET | livre | — | Lista de planos (id, rótulo, datas, professores, modo de edição). Sem login, só os públicos. |
| `refs` | GET | livre | — | Base comum de referências bibliográficas. |
| `refsave` | POST | login | refs | Grava referências na base comum. |
| `refdel` | POST | login | id | Apaga uma referência da base. |
| `create` | POST | login | state | Cria um plano novo a partir de um estado. |
| `delete` | POST | login | p | Manda o plano para a lixeira (nunca o último; plano travado só a administração). |
| `trash` | GET | admin | — | Planos na lixeira. |
| `trash_restore` | POST | admin | id | Tira um plano da lixeira. |
| `trash_purge` | POST | admin | id ou all | Apaga de vez (com o histórico). |
| `backup` | GET | admin | f (na URL) | Baixa uma cópia completa agora, ou uma guardada. |
| `backup_all` | GET | admin | — | Pacote completo (banco e arquivos) para migrar de servidor. |
| `export_me` | GET | login | — | Perfil e planos de que a pessoa participa (JSON), para "levar os próprios dados". |
| `backup_list` | GET | admin | — | Cópias guardadas no servidor. |
| `restore` | POST | admin | `f` (nome de uma cópia guardada, JSON) ou o arquivo .sqlite como corpo bruto | Troca tudo pelo conteúdo de uma cópia (guarda antes o estado atual). |
| `cols` | GET | login | — | Coleções de blocos da instalação. |
| `col_save` | POST | login | id, name, descr, color, shared, items | Cria ou edita uma coleção. |
| `col_del` | POST | login | id | Exclui uma coleção (os blocos continuam nos planos). |
| `col_items` | POST | login | id, add, del | Põe e tira blocos de uma coleção. |
| `ics_put` | POST | login | `ics` (texto do .ics), p (na URL) | Guarda a agenda .ics gerada pelo navegador e devolve a chave do link. |
| `ics` | GET | livre | p, k (na URL) | Entrega a agenda do plano para assinar no calendário (precisa da chave). |
| `hist` | GET | admin | d (na URL) | Versões guardadas de um plano. |
| `hist_restore` | POST | admin | vid | Volta o plano a uma versão guardada (a atual também fica guardada). |
| `up_part` | POST | login | id, i, n, nm, sz (na URL) + corpo bruto | Envio de arquivo em partes de até 1 MB; teto `MAX_ARQUIVO_MB`. |
| `arq` | GET | livre | id, dl (na URL) | Entrega o arquivo enviado (aceita avançar e retroceder em vídeo). |
| `arq_info` | GET | admin | — | Espaço ocupado e arquivos sem uso. |
| `arq_gc` | POST | admin | — | Apaga arquivos que nenhum plano usa mais (com mais de 1 dia). |
| `save` | POST | login | state, base, p (na URL) | Grava o plano. `base` é a versão que o navegador tinha; se mudou, responde 409 `conflict` com o estado atual. Guarda a versão anterior no histórico. |

## 5. O que sai para quem não entrou

`public`, `list`, `version`, `refs`, `arq`, `ics`, `aval_state`, `aval_form` e `aval_send` respondem sem login (a avaliação só dá acesso ao formulário, nunca às respostas). Em `public`, `strip_private` retira registros após a aula, mídias e anexos privados e o usuário que editou por último; a Oficina e as disciplinas ocultas (`info.priv`) ficam de fora. **Blocos Margem continuam no dado** e são escondidos só na tela (rede) para quem não entrou.

### refproxy (4.43)

`POST api.php?a=refproxy` com `{url, accept?}`. Exige login. Só https nos hosts api.crossref.org, doi.org, brasilapi.com.br, openlibrary.org e www.googleapis.com. Resposta: `{ok, data}` (JSON do serviço) ou erro `host` (400), `login` (401), `too_many` (429).
