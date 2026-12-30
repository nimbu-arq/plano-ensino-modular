# Plano de ensino modular: versão online (PHP)

## O que tem aqui
- `index.html`: a ferramenta, com tela de login e salvamento automático no servidor
- `api.php`: back-end (contas, sessão, armazenamento em SQLite)
- `docs/FUNCIONALIDADES.md`: quadro das funcionalidades e das versões em que entraram
- `.htaccess`: bloqueia o acesso direto ao banco (Apache)
- `criar_usuarios.php`: cria as cinco contas iniciais e se apaga (contém as senhas iniciais, não o deixe no servidor)

## Requisitos
PHP 7.4 ou mais novo com a extensão `pdo_sqlite` (vem ativa na maioria das hospedagens) e HTTPS.

## Instalação
1. Envie os arquivos (`index.html`, `api.php`, `.htaccess` e a pasta `docs/`) para uma pasta do seu servidor, por exemplo `https://seusite.com/plano/`.
2. Dê à pasta permissão de escrita para o PHP, para que ele crie a subpasta `data/` com o banco `plano.sqlite`.
3. **Primeiro acesso:** abra o endereço no navegador, clique em **entrar para editar** e entre com o usuário `admin` e a senha `adminplano`.
4. **Troque a senha logo em seguida:** clique em **minha conta**, preencha a senha atual (`adminplano`) e a nova senha (no mínimo 8 caracteres) e salve. Enquanto a senha inicial não for trocada, uma barra no rodapé avisa, com o botão **trocar a senha**.
5. Crie as demais contas em **minha conta › administração › usuários**. Se preferir criar várias de uma vez, preencha o `criar_usuarios.php`, envie e abra uma vez no navegador: ele cria as contas e se apaga.
6. O cadastro livre já vem fechado (`ALLOW_REGISTER = false` em `api.php`). Quem administra liga e desliga em *minha conta › administração*.

Se a senha `adminplano` não entrar: recarregue a página com Ctrl+F5 (para o navegador não usar o `index.html` antigo) e confira se o `api.php` novo foi enviado. Se a senha já tiver sido trocada e esquecida, use o `redefinir_senha.php`.

## Levar os dados que você já criou
Na versão antiga: aba **Disciplina**, **Exportar / importar**, **Copiar**. Na versão nova, abra o mesmo botão, cole o texto e clique em **Importar**.

## Cuidados
- **Nginx:** o `.htaccess` não vale. Adicione `location ~ /data/ { deny all; }` ou, melhor, aponte `DB_FILE` em `api.php` para um caminho fora da pasta pública.
- **Backup:** copie o arquivo `data/plano.sqlite` de vez em quando.
- **Senhas:** são guardadas com hash. Não há recuperação por e-mail; para redefinir, apague o usuário no banco ou peça ajuda.
- **Plano compartilhado:** todas as contas editam o mesmo plano. A página confere o servidor a cada poucos segundos e mostra as mudanças dos colegas. Se duas pessoas editarem ao mesmo tempo, as alterações são mescladas por bloco; se mexerem no mesmo bloco, vale a de quem salvou por último.

## Modo de leitura e modo de edição
- **Sem login:** a página abre só para ver. Dá para navegar pela rede, dar zoom e ler Disciplina e Resumo, mas não editar. A aba Biblioteca fica escondida.
- **Com login:** o botão **entrar para editar** libera a edição completa. O botão **sair** volta ao modo de leitura.
- **O que o público vê:** o mesmo plano compartilhado. Tudo o que está nele fica visível a qualquer pessoa com o endereço.

## Contas iniciais
`admin`, criada sozinha na primeira abertura, com a senha inicial `adminplano`. Entre com ela e troque logo em "minha conta" (veja os passos 3 e 4 da instalação). As demais contas são criadas pela administração em "minha conta › administração › usuários", ou pelo cadastro na tela de entrada, quando estiver aberto.

## Classificação da disciplina

Na aba Disciplina, o campo **Classificação** (prática, teórica ou teórico-prática) fica ao lado de Tipo de disciplina e aparece na identificação do plano de ensino.

## Plano de ensino (aba)
A aba **Plano de ensino** monta o documento no formato tradicional (identificação, ementa, objetivos, conteúdo programático, metodologia, cronograma, avaliação e bibliografia) a partir dos dados da aba Disciplina e dos blocos da rede. Funciona também no modo de leitura, e o botão de imprimir permite salvar em PDF.

## Aula expositiva: drops e aula longa

Drops e aula expositiva são um só tipo de bloco, "Aula expositiva". A duração decide a cor: até 30 minutos o bloco aparece como **Drops** (laranja); acima disso, como **Aula longa** (amarelo). As duas cores podem ser trocadas em Cores. Nas estatísticas, nos filtros e nos agrupamentos, tudo conta como Aula expositiva. Blocos Drops antigos são convertidos sozinhos.

## Intervalo fixo nas aulas

Na aba Aulas, escolha o intervalo fixo da disciplina: pelo horário (por exemplo, às 20:40) ou depois de um tempo de aula, com a duração. O intervalo divide o bloco que estiver acontecendo naquela hora (Corte a laser 19:00–20:40, intervalo, continuação 21:00–22:40). Ele conta na duração da aula, mas não nas horas/aula, e não aparece no plano de ensino. Em cada aula dá para mudar o horário e a duração (↺ volta ao padrão) ou tirar o intervalo (×). O botão "+ intervalo" cria intervalos avulsos. Sem horário, o intervalo entra na sequência e pode ser movido com ↑ ↓. Com horário de início, ele fica fixo naquela hora, e a tesoura escolhe se ele corta o bloco em andamento ou espera o bloco terminar.

## Vários planos (disciplinas e semestres)
- O botão **planos**, no cabeçalho, lista os planos, abre outro, cria um plano vazio ou duplica o atual para o próximo semestre.
- Duplicar copia blocos, conexões, módulos, referências, textos e cores, mantém as aulas marcadas nos blocos e os dias da semana, e zera o início, o fim, os feriados e os recessos do calendário.
- Cada plano tem o seu endereço: `index.html?p=1`, `?p=2` etc. Sem login, qualquer plano pode ser lido; com login, todos podem ser editados.
- Ao atualizar o servidor, o plano compartilhado que já existia vira o plano 1, sem perder nada (tabela `docs` no SQLite; a tabela `shared` antiga fica como cópia).
- Na aba **Biblioteca**, "Mostrar blocos de" exibe os módulos, blocos e referências de outro plano. "Trazer" faz uma cópia no plano aberto (com as referências e os parâmetros ligados); o plano de origem não muda.

## Base comum de referências
- Os dados bibliográficos de cada referência ficam numa base única (tabela `refbase`), usada por todos os planos. Corrigir uma referência num plano corrige nos outros na próxima vez que forem abertos.
- A classificação (básica ou complementar) e as observações continuam sendo de cada plano.
- Na aba Disciplina, **Buscar na base comum** lista as referências de todos os planos para adicionar ao plano aberto.

## Conta, senha e recuperação

- **Minha conta** (ícone de pessoa no cabeçalho, só para quem está logado): nome, e-mail de recuperação, instituição e função. Esses dados só aparecem para a própria pessoa.
- **Alterar senha:** pede a senha atual. Depois da troca, as sessões em outros aparelhos são encerradas. O botão "sair dos outros aparelhos" faz isso sem trocar a senha.
- **Esqueci a senha:** na tela de entrar. Se a conta tiver e-mail de recuperação, chega um link válido por 1 hora e de uso único (`?reset=...`). A resposta na tela é sempre a mesma, para não revelar quais contas existem.
  - O envio usa a função `mail()` do PHP. Se a hospedagem não enviar e-mails, ajuste `MAIL_FROM` em `api.php` para um endereço do próprio domínio ou peça ao provedor para habilitar o envio.
- **Sem e-mail cadastrado:** o administrador usa `redefinir_senha.php`. Preencha `$login` e `$nova` no arquivo, envie ao servidor e abra uma vez no navegador. O script troca a senha, encerra as sessões da conta e se apaga.
- As tabelas e colunas novas (`resets`, `mail`, `inst`, `role`, `pv`) são criadas sozinhas na primeira chamada à API. Nada precisa ser feito no banco.

## Administração de usuários

- Na primeira chamada à API depois desta atualização, se não houver nenhum administrador, é criada a conta **admin** com uma senha provisória (hash em `ADMIN_HASH`, no início do `api.php`). **Troque essa senha** em "minha conta" logo no primeiro acesso.
- Em "minha conta", quem é administrador vê **gerenciar usuários**. Lá dá para:
  - criar contas, com usuário, nome e senha inicial;
  - redefinir a senha de alguém, o que encerra as sessões dessa pessoa;
  - tornar ou deixar de ser administrador;
  - excluir contas, com confirmação em dois cliques.
- **Limites:** sempre fica ao menos uma conta de administração, e ninguém exclui a própria conta pela tela de usuários.
- **Excluir minha conta:** qualquer pessoa pode excluir a própria conta em "minha conta", confirmando com a senha.
- Excluir uma conta não apaga nenhum plano, porque os planos são compartilhados. O nome continua só como "última edição por".

## Lixeira e histórico de versões

- **Excluir um plano** (na janela "planos") agora o move para a **lixeira**, e ele some da lista. Só a administração restaura ou apaga de vez: em "minha conta" → "gerenciar usuários" → aba **lixeira**. Lá também há o botão para esvaziar a lixeira.
- **Histórico:** a cada salvamento, o servidor guarda a versão anterior do plano.
  - No máximo uma versão a cada 30 minutos de edição.
  - Depois de 2 dias, fica só uma por dia.
  - As versões são apagadas após 120 dias.
- **Restaurar uma versão:** na aba **histórico**, escolha o plano e clique em restaurar. A versão atual também é guardada antes, com a nota "antes da restauração", então a restauração pode ser desfeita. Quem estiver com o plano aberto recebe a atualização sozinho.
- A tabela `versions` e as colunas `deleted_at` e `deleted_by` em `docs` são criadas sozinhas.

## Vistas da rede

- A barra no alto da aba Rede troca a vista: **blocos** (a rede editável de sempre, vista em que o site sempre abre), **relações**, **grupos**, **linha do tempo**, **linhagem** e **apresentação**.
- As vistas Relações, Grupos, Linha do tempo e Apresentação mostram os blocos como círculos. Elas nunca alteram as posições salvas da vista Blocos.
- **Ajustes:**
  - cor por tipo, módulo, avaliativa, local ou responsável;
  - tamanho por horas em aula, horas fora, pontos ou ligações;
  - agrupar por módulo, tipo ou responsável;
  - foco em 1, 2 ou 3 passos a partir do bloco selecionado;
  - destacar e filtrar.
- A vista escolhida e os ajustes ficam guardados no navegador de cada pessoa e funcionam também sem login.

## Objetivos, etiquetas e registro após a aula

- Na aba Disciplina, a seção **objetivos, competências e etiquetas** lista os objetivos (◎) e as etiquetas livres (#). O botão "extrair dos objetivos específicos" transforma cada item do campo Objetivos específicos num objetivo. Dá para renomear, trocar o tipo (objetivo ou etiqueta) e apagar.
- No formulário do bloco, em **objetivos e etiquetas**, marque um ou mais. Também dá para criar uma etiqueta nova ali mesmo.
- Os avisos mostram objetivo sem atividade e atividade sem objetivo. O Resumo mostra quantos blocos e quanto tempo em aula cada objetivo e etiqueta recebe. Nas vistas Grupos, Linha do tempo e Apresentação dá para agrupar por etiqueta.
- **Registro após a aula**: no formulário de um bloco já criado, marque funcionou, ajustar ou substituir, escreva uma nota curta e toque em registrar (depois salve o bloco). O último registro aparece como um sinal no bloco da rede, a lista completa aparece ao abrir o bloco, e o Resumo conta os registros. Visitantes sem login não veem os registros.
- Quando um bloco é trazido de outro plano (Biblioteca), vêm junto o histórico de registros (com o nome do plano de origem) e as etiquetas. Na biblioteca de outro plano, cada bloco mostra seu registro e com quais atividades ele se combinava.

## Entradas e saídas dos blocos

Cada bloco recebe ligações pela **esquerda ou por cima** (entradas) e manda pela **direita ou por baixo** (saídas). Para ligar, arraste a bolinha tracejada da direita ou de baixo até outro bloco; soltando perto do topo do bloco de destino, o fio entra por cima, e perto da lateral, entra pela esquerda.

## Bloco Sintegração

O tipo **Sintegração** é uma atividade como as outras (aula, duração, módulo, responsáveis, objetivos, conexões, biblioteca e plano de ensino), mas aparece na rede como a vista superior de um icosaedro (hexágono de largura e altura iguais, com as arestas internas bem discretas; não redimensiona) e tem um link para a ferramenta de sintegração (por padrão https://nimbu.com.br/ferramentas/sintegracao/, editável no formulário). O botão "abrir a sintegração ↗" fica no próprio bloco e no roteiro. No hexágono, entradas e saídas se alternam nas faces (saídas nas faces superior direita, inferior direita e esquerda; entradas nas faces superior esquerda, direita e inferior esquerda); cada fio usa a face mais próxima do outro bloco.

## Gerações e linhagem

- Cada bloco de atividade pode ter uma **origem**: de que bloco surge (a mãe, do mesmo tipo), como mudou (ajuste, variação, recombinação, transposição) e a data. Na **recombinação** aparece um segundo campo, "e também de…", que aceita uma segunda mãe de **qualquer tipo**.
- A **geração** é calculada pela origem (a da mãe mais avançada + 1) e pode ser **corrigida** à mão no formulário ("corrigir" / "usar a calculada"); um aviso aparece quando a digitada não bate com a da origem.
- **Entre planos**: a mãe pode estar em outro plano da mesma instalação (por exemplo, a disciplina do semestre anterior). O campo "Surge de" lista também os blocos dos outros planos, agrupados por plano. A geração continua a contagem de lá, e a árvore e a vista Linhagem mostram os ancestrais de outros planos (tracejados, com o nome do plano). Trazer um bloco de outro plano pela Biblioteca já o registra como a geração seguinte daquele bloco (transposição).
- **Editar não muda a geração.** Para evoluir um bloco, use o botão **nova geração** no formulário de edição do bloco: cria um bloco filho no lugar do atual, com as mesmas aulas e ligações, e a mãe vai para a biblioteca como histórico.
- Duplicar na biblioteca, duplicar variação num composto, trazer de outro plano (transposição, com o nome do plano) e adotar sugestão da caixa preta já registram a origem.
- O bloco mostra "Nª geração" e de onde surge; tocar abre o roteiro com a **linhagem** (todas as gerações, com tipo de mudança, data, registros, linhas encerradas) e a **aptidão da linha**.
- A vista **Linhagem** (na barra da rede) mostra as gerações em colunas e as linhas de descendência; o tamanho do círculo segue os registros ✓; a segunda mãe da recombinação aparece tracejada; blocos na biblioteca aparecem esmaecidos.

## Caixa preta

Bloco para quando ainda não se sabe o que propor num ponto do plano. Insira **Caixa preta** como qualquer bloco: marque a aula, a duração reservada e ligue-a a outros blocos (o que entra e o que sai).

- **Fechada**: bloco preto com "? ? ?". Conta como tempo reservado; no plano de ensino aparece como "Atividade a definir", e há um aviso "caixa preta não resolvida" até que uma sugestão seja adotada.
- **Abrir caixa preta** revela uma sugestão dentro do bloco, com o **motivo** ("por quê"). **↻ outra** gera outra; os pontinhos guardam as sugestões vistas; **fechar** e abrir de novo também gera outra.
- **✓ adotar**: a sugestão vira um bloco de verdade na rede, ao lado, com a aula, o módulo e a duração da caixa, e herda as ligações dela. A caixa fica como uma pequena indicação preta ligada ao bloco adotado (output da caixa preta).
- **Parâmetros** (no lápis de edição): princípio de funcionamento (lacunas, vizinhança, memória ou acaso), origem das sugestões (blocos existentes deste e de **outros planos da mesma instalação**, mesmo os ainda não trazidos para a biblioteca, e/ou modelos novos), só blocos com ✓ funcionou, tipos permitidos e objetivos/etiquetas a atender. O formulário mostra o que a caixa enxerga (entradas, saídas, lacunas).
- Blocos vindos de outro plano só são copiados para cá ao adotar; as etiquetas vêm junto pelo nome.
- **A caixa aprende (sem IA, por regras e pesos):**
  - **↻ outra** diminui um pouco o peso do que levou à sugestão recusada; **✕ não serve** pede o motivo (tipo errado, não cabe no tempo, já temos algo parecido, não atende ao que falta) e o transforma em restrição ou ajuste de peso.
  - O **estado interno** (pesos de cada critério) e o que foi **aprendido com as recusas** aparecem no lápis de edição; dá para desfazer cada restrição ou zerar o estado.
  - Ao adotar, a caixa guarda o que **previu** (ex.: atender ◎ Argumentar criticamente). Quando o bloco adotado recebe o registro após a aula, a indicação mostra **o que aconteceu** (✓ funcionou, ~ ajustar, ↻ substituir), e esse resultado reforça ou enfraquece os mesmos critérios em todas as caixas do plano.

## Blocos compostos (etapas ou variações)

No formulário de um bloco de atividade, toque em **tornar composto**. O formulário ganha a seção **bloco composto**, com dois modos:

- **Etapas**: blocos que acontecem em sequência, na mesma aula. Cada etapa é um bloco de verdade, de qualquer tipo, numerado 1, 2, 3…; ↑ ↓ mudam a ordem. Acrescente com:
  - **+ nova etapa ▾**: escolha o tipo e preencha o formulário de um bloco novo;
  - **+ bloco existente**: busque na rede, na biblioteca e em outros planos; entra uma cópia (o original continua onde está);
  - **+ caixa preta**: reserva a etapa; **abrir** mostra uma sugestão (↻ outra, ✓ adotar, fechar), e ao adotar ela vira o bloco da etapa.
  - Cada etapa pode ter **alternativas** (botão ⇄): versões da mesma etapa, das quais uma é escolhida.
- **Variações**: alternativas para a mesma atividade; toque no círculo para escolher qual vale. Os mesmos três botões acrescentam variações.
- Em cada bloco interno: ✎ editar (abre no mesmo formulário e volta ao composto), ↗ devolver à rede como bloco solto, × remover.
- No topo, a barra mostra o tempo de cada etapa e quanto sobra ou passa da duração do bloco.
- Em **mais opções**: o que o bloco recebe e entrega, as ligações com o plano, a matriz de dependências entre etapas (DSM) e **desfazer composto**.
- Na rede: o composto de variações assume o visual da variação escolhida; o de etapas mostra "N etapas" e a sequência. No plano de ensino: "Nome: variação escolhida" ou "Etapas: 1. …; 2. …". Etapas ainda em caixa preta aparecem como "atividade a definir".
- Arrastar um bloco da rede sobre o composto oferece agregá-lo como nova etapa, alternativa de uma etapa ou variação.
- Compostos antigos continuam funcionando: com várias posições viram etapas; com uma, variações.

## Ligar desenhos aos blocos

Textos, formas, linhas e regiões desenhados na rede podem ser ligados aos blocos e entre si. Selecione o desenho e arraste a bolinha que aparece à direita dele até um bloco, outro desenho ou o interior de uma região. Também dá para arrastar a bolinha tracejada de um bloco até um desenho. A ligação é uma linha tracejada que acompanha os objetos quando eles se movem. Ao selecioná-la, dá para mudar a cor e a espessura, pôr uma seta ou apagá-la. Essas ligações são anotações: não entram nas relações entre atividades, nas horas nem no plano de ensino.

## Mídias na rede

- **Bloco Mídia:** guarda uma imagem (enviada, reduzida no navegador, ou por link), um vídeo (link do YouTube ou Vimeo), um PDF (sempre por link, por exemplo do Google Drive) ou um site (link).
  - Colar um link com Ctrl+V na rede, na vista Blocos, já cria o bloco e reconhece o tipo.
- **Anexos:** cada atividade pode ter anexos na seção "anexos" do formulário. Eles aparecem como etiquetas no bloco e no roteiro.
- **Visualizador:** imagens, vídeos e PDFs abrem numa janela sobre a rede, com setas para passar de uma mídia a outra. Sites abrem numa nova aba.
- **Quem vê:** cada mídia e cada anexo pode ser marcado como "só quem está logado". O servidor retira esses itens do plano enviado aos visitantes sem login (função `strip_private` no `api.php`).

- **Carrossel**: no formulário do bloco de mídia, em "mais imagens e vídeos", acrescente outros links (imagem, vídeo, PDF ou site) ou envie várias imagens de uma vez; a ordem pode ser mudada com ↑ ↓. Na rede, o bloco mostra uma mídia por vez, com ‹ › para passar e o contador (ex.: 2/4). Tocar na mídia abre o visualizador naquela posição, e ‹ › passam só pelas mídias daquele bloco. O carrossel passa sozinho a cada 4 s (pausa ao passar o mouse; o botão ❚❚ no canto do bloco pausa e ▶ retoma, e o formulário tem a opção "passar sozinho no bloco"). As imagens se ajustam ao espaço sem cortar nem distorcer: mantêm a proporção original, com faixas neutras nas sobras.

## Convenções de linguagem e interface (2.44)

- **Minúsculas** em navegação: abas do topo, abas da disciplina, vistas da rede (blocos, relações, grupos, linha do tempo, linhagem, apresentação), títulos de seção e de janela, alternâncias (horas e minutos / horas/aula, etapas / variações, mês / agenda) e links dentro do texto.
- **Inicial maiúscula** em todo botão de ação (Salvar bloco, Registrar, Nova geração, + Intervalo, ✓ Adotar…) e nos rótulos de campo.
- **Três verbos para tirar coisas**, cada um com um sentido só:
  - **Tirar da tela**: o bloco sai da rede e continua na biblioteca.
  - **Remover**: sai de uma lista ou de um composto, sem apagar dados.
  - **Excluir**: apaga de vez (bloco, plano, etiqueta, registro, desenho). Sempre pede um segundo clique ("Confirmar exclusão").
- **Composto**: fala-se em **etapas** (sequência) ou **variações** (alternativas). Os termos "posição" e "variante" saíram da interface.
- Metadados dos cartões usam um separador só (" · "), em minúsculas no meio da linha (ex.: "2 h em aula · aulas 9–10 · em grupo (3 pessoas) · avaliativa (20 pts)").
- Na biblioteca, as ações de cada bloco ficam numa linha (Editar, Duplicar, Tirar da tela/Inserir na rede), e **Excluir** fica discreto, à direita.

## Referência fora do plano de ensino (2.45)

- No formulário de referência (aba Disciplina), a opção **Aparece no plano de ensino** vem marcada. Desmarcada, a referência continua na rede, na biblioteca e na lista da disciplina (com a nota "fora do plano de ensino"), mas não entra na seção 8 (Bibliografia) do documento do plano.
- A escolha vale só para este plano, como a classificação e as observações. Ela não vai para a base comum de referências.

## Edição de bloco no celular (2.46)

- Em telas estreitas, a janela de edição vira uma coluna só: tempo em aula e tempo fora de aula ficam um sobre o outro, e "origem e geração" empilha Surge de, Como mudou (em grade 2 × 2), Data de origem e Geração. Nada mais sai da largura da janela, e a rolagem horizontal deixa de aparecer.

## Zoom pela roda do mouse (2.47)

- Na rede, girar a roda do mouse aproxima ou afasta, centrado no ponteiro (como na ferramenta Research by design). Pinça no trackpad e Ctrl + roda continuam funcionando.
- Dentro de menus, painéis, campos de texto e do minimapa a roda continua rolando o conteúdo normalmente. Para mover a tela, arraste o fundo.

## Fim do bloco parâmetro (2.48)

- O bloco parâmetro saiu do menu de inserção, do duplo clique na rede e da lista de tipos.
- Planos que já tinham parâmetros são convertidos sozinhos ao abrir:
  - o valor do parâmetro é gravado nos blocos ligados a ele, então tempos, módulos e locais não mudam;
  - o parâmetro vira um comentário "Parâmetro (antigo)", no mesmo lugar e com as mesmas ligações, contando o valor e onde ele foi aplicado. Pode ser excluído quando quiser.

## Usabilidade: ler fácil, editar completo (2.49)

- **Cabeçalho**: as abas têm nome e ficam em três grupos: montar (disciplina, rede, biblioteca), ver (agenda, aulas, resumo) e entregar (plano de ensino). Em telas médias aparecem só os nomes; em telas pequenas, só os ícones, como antes.
- **Cartões da rede**:
  - No computador, os ícones (ver, ampliar, editar, tirar) e os pontos de conexão aparecem ao passar o mouse ou no bloco selecionado. No celular, ficam sempre visíveis, como antes.
  - Os cartões são **compactos**: tipo, título, tempo, aulas e "avaliativa". Em ajustes da vista, "Cartões: completos" volta a mostrar módulo, formato e responsáveis.
- **Painel do bloco** (computador):
  - Um clique num bloco abre, à direita, o título, a síntese e as aulas (editáveis ali mesmo), além de tempo, módulo, objetivos, relações e linhagem.
  - Os links do painel levam à edição completa, ao roteiro ou ao registro de aplicação.
  - O painel fecha com Esc, com um clique no fundo ou no ×.
- **Organizar** (barra de baixo): põe os blocos em colunas pela primeira aula, sem sobreposição. Referências e mídias ficam na primeira coluna, e blocos sem aula na última. Ctrl+Z desfaz.
- **Edição do bloco em dois níveis**:
  - No topo ficam tipo, título, síntese e tempo.
  - As seções viram abas: quando e onde, objetivos, evolução, registro, anexos, pessoas, e também composto ou caixa preta quando for o caso. A aba mostra a geração ou a contagem quando há.
  - "Tornar composto" e "Nova geração" ficam juntos em **+ recurso**.
- **Recursos deste plano** (ajustes da vista):
  - Linhagem, blocos compostos, caixa preta, sintegração e registro após a aula podem ser desligados. Desligados, saem dos menus e da edição.
  - Um recurso já usado no plano fica sempre ligado.
  - Planos novos começam só com o registro ligado.
  - Cada recurso tem um (?) com a explicação e as referências (Ashby, Beer, Baldwin e Clark, Holland).
- **Plano vazio**: mostra "Comece seu plano" com três passos (dados da disciplina, calendário, primeiro bloco), que se marcam quando feitos, e um atalho para trazer blocos da biblioteca.

## Blocos compostos por justaposição (2.50)

- **Encaixar**: arraste um bloco de atividade até a borda de baixo de outro e espere um instante. Uma barra verde enche embaixo do bloco de destino em 0,8 s; quando ela se completa, a borda acende e, ao soltar, os dois se unem. Soltar antes disso, ou só passar perto, não encaixa (2.52). Dá para encaixar no meio de uma pilha: o bloco entra ali, e os de baixo descem.
- **Costura**: o zigue-zague é **etapa** (vem depois do bloco de cima); a onda é **variação** (alternativa ao bloco de cima). Um clique na costura alterna entre os dois. A cor de cada bloco vai até o limite da costura.
- **Variações**: ao lado de cada alternativa aparece "● nome" (a usada) ou "○ nome" (clique para usar). As não usadas ficam esmaecidas e guardadas.
- **Cabeçalho**: o bloco de cima vira o cabeçalho da atividade. Ele mostra o número de etapas, uma barra com as cores e a proporção de cada etapa, o tempo somado das etapas e variações escolhidas, e as aulas e objetivos reunidos. Ele se atualiza sozinho. As aulas das etapas passam para o cabeçalho.
- **Mover**: arrastar o cabeçalho leva a pilha inteira. Arrastar um bloco de baixo o solta, junto com os que estão abaixo dele. Se sobrar só o cabeçalho, ele volta a ser um bloco simples, com o tempo que tinha antes.
- **Desfazer volta ao original** (2.51): cada bloco guarda as aulas que levou para o cabeçalho. Ao sair da pilha, essas aulas voltam para ele e saem do cabeçalho; as aulas marcadas direto no cabeçalho ficam nele. Tempo, título, síntese e objetivos do cabeçalho também voltam ao que eram.
- **Conexões**: cada etapa continua com conexões próprias para fora do conjunto. A caixa preta encaixa como qualquer bloco.
- **Plano de ensino**: aparece só o cabeçalho, com "Etapas: 1. …; 2. …" (só as variações escolhidas). As etapas não contam em dobro nas horas nem nas verificações.
- **Aba Aulas**: o cabeçalho mostra a sequência das etapas, com minutos editáveis, ↑ ↓ para mudar a ordem e ● ○ para escolher variações. A rede acompanha.
- Os compostos antigos (montados na janela de edição) viram pilhas sozinhos ao abrir o plano, e a seção "composto" saiu da edição.
- Em ajustes da vista, desligar **Blocos compostos** desliga o encaixe.

## Correção do encaixe depois de desfazer (2.53)

- Em planos criados vazios a partir da 2.49, o recurso "Blocos compostos" começava desligado. Ele só parecia ligado enquanto havia alguma pilha no plano; ao desfazer a última, o encaixe se desligava e não dava para remontar. Agora o encaixe só se desliga se você desmarcar "Blocos compostos" em ajustes, e os planos afetados foram corrigidos ao abrir.
- A área de encaixe ficou mais tolerante: vale soltar o bloco até cerca de 90 px para o lado e 50 px abaixo da borda do bloco de destino.

## Caixa preta nas pilhas (2.54)

- Caixa preta e sintegração aparecem sempre nos menus de inserção. Com o recurso desligado, ficam só mais discretas, e usar uma delas liga o recurso. Antes, em planos novos, elas sumiam dos menus.
- Ao adotar a proposta de uma caixa preta que está numa pilha, o bloco adotado ocupa o lugar dela na sequência, com as mesmas etapas acima e abaixo. A caixa resolvida fica ao lado, ligada ao bloco adotado, como antes.

## Sintegração nas pilhas (2.55)

- A sintegração pode entrar numa pilha como etapa ou como variação. Encaixada, perde a forma de icosaedro e vira um cartão retangular, para alinhar com as outras etapas. Continua com o link "abrir a sintegração".
- Ao sair da pilha, volta à forma de icosaedro, com entradas e saídas alternadas nas faces.

## Etapas com aulas, datas e horários (2.56)

- Cada etapa de uma pilha tem as próprias aulas, e com elas as datas. Uma atividade composta pode se estender por várias aulas.
- **Etapa sem aula marcada** segue a última aula da etapa anterior. Se a primeira etapa não tiver aula, ela usa a primeira aula que o cabeçalho tinha antes de virar cabeçalho.
- **Aulas do cabeçalho**: são a soma das aulas das etapas e não se editam direto. O cartão do cabeçalho mostra, para cada aula, a data e o tempo da atividade nela.
- **Etapa em várias aulas**: o tempo se divide igualmente, e os minutos de cada parte podem ser ajustados na aba Aulas.
- **Aba "etapas"** (edição do cabeçalho): mostra tempo, aulas, datas e horário de cada etapa, com setas para mudar a ordem e as variações com "usar esta".
  - "Distribuir pelas aulas" preenche as aulas em sequência, respeitando a duração de cada aula. Uma etapa que não cabe continua na aula seguinte.
- **Aba Aulas**: em cada aula, o cabeçalho aparece como "(1 de 3 aulas)". Embaixo vêm só as etapas daquela aula, com horário, "parte 1 de 2" quando a etapa se divide e minutos editáveis.
- **Ao desfazer a pilha**, cada bloco fica com as próprias aulas, e o cabeçalho volta às aulas que tinha antes.

## Oficina (2.57–2.58)

- **Onde fica:** no menu **planos**, em "espaço comum". A linha da Oficina segue o desenho das outras linhas do menu, com um quadrado amarelo e o ícone ⚒ (2.63). Na primeira vez, "Criar a Oficina" cria o espaço. Ele é um só por instalação.
- **Quem usa:** todas as pessoas logadas podem abrir, criar, editar, testar e excluir blocos na Oficina.
- **O que ela tem:** só a rede e a biblioteca. O fundo da rede é um quadriculado fino, e não pontos (2.59). Não tem disciplina, calendário nem plano de ensino. Uma faixa amarela indica que você está na Oficina, e "voltar a um plano ↩" abre o menu de planos.
- **Estado de cada bloco**, escolhido no painel do bloco:
  - **rascunho**: só existe na Oficina.
  - **em teste**: aparece na biblioteca das disciplinas marcado "em teste", para quem quiser experimentar.
  - **na biblioteca**: depois de "Incluir na biblioteca", o bloco integra a biblioteca compartilhada de todas as disciplinas e entra nas propostas da caixa preta. "Recolher da biblioteca" volta o bloco para "em teste".
- **Testar num plano…:** abre o menu de planos. Na disciplina escolhida, use Biblioteca → "Mostrar blocos de ⚒ Oficina" → "Trazer para este plano".
  - O bloco trazido é uma cópia que continua a linhagem do bloco da Oficina. A cópia não leva o estado de rascunho, teste ou biblioteca.
  - Os registros feitos com a cópia ("funcionou", "ajustar", "substituir") aparecem no painel do bloco da Oficina, junto com a lista de planos que o usam.
- **Versão nova:** quando a Oficina publica uma nova geração de um bloco, os planos que usam a anterior mostram "Há versão nova na Oficina" no painel do bloco.
- **Na versão sem servidor (artefato):** a Oficina é um plano local especial, só daquele navegador.

## Ajustes nas etapas (2.58)

- **Módulo do cabeçalho:** pode ser definido na aba "etapas" ("Módulo da atividade") e no painel lateral, onde agora qualquer bloco tem seletor de módulo.
- **Seções da edição (2.60):** viraram etiquetas com borda que quebram linha quando não cabem. Ficam todas visíveis, sem barra de rolagem, e a selecionada fica preenchida.
- **Edição de uma etapa:** a janela de edição de um bloco que é etapa ficava presa e não deixava trocar de aba. Corrigido; a aba "quando e onde" voltou para as etapas.
- **Distribuir pelas aulas:** ficou com um campo "a partir da aula".
  - Cada aula recebe no máximo o tempo livre dela, isto é, a duração menos o que outros blocos já ocupam.
  - Aulas cheias são puladas, e o que não cabe continua na aula seguinte.
- **Biblioteca, "Trazer para este plano" com um bloco de outro plano:** o botão não trazia nada. Corrigido.

## Horas do cabeçalho na agenda (2.61)

- Na aba Agenda, o cabeçalho de uma pilha mostra as horas somadas das etapas. Na vista de mês aparece o total, por exemplo "Corte a laser 2 h 30 min".
- Na vista de lista, cada aula mostra quanto da atividade cai nela, o total e o número de etapas, por exemplo "1 h 45 min de 2 h 30 min · 2 etapas". Os blocos comuns mostram o tempo naquela aula.
- O cabeçalho tem um contorno interno para ser reconhecido na agenda.

## Seções do plano de ensino (2.62)

- Na aba Disciplina, a seção **"seções do plano de ensino"** tem uma caixa para cada parte do documento: identificação, ementa, objetivos, conteúdo programático, metodologia, cronograma, avaliação e bibliografia.
- As partes desmarcadas saem do documento, da impressão e da cópia. A numeração se ajusta sozinha, e os subtítulos acompanham (por exemplo, 3.1 e 3.2).
- A escolha vale para cada plano e é salva junto com ele.

## 2.64

- Saiu o botão **Organizar** da barra da aba de rede (e a função que ele chamava). Os blocos ficam onde foram colocados.

## 2.65

- **Criação de contas pela tela de entrada**: quem é administrador liga e desliga em "minha conta" › administração ("permitir que novas pessoas criem conta na tela de entrada"). A escolha fica no banco (tabela `cfg`), sem mexer em arquivo. `ALLOW_REGISTER` no api.php passa a ser só o valor inicial, até alguém mudar a chave.
- **Oficina só para quem entrou**: sem login, a Oficina some da lista de planos, e um link direto para ela (`?p=`) abre o primeiro plano comum. Os blocos da Oficina que estão "na biblioteca" também não aparecem para quem não entrou.

## 2.66

- **Conta admin fixa**: ninguém exclui a conta `admin` nem tira dela a administração, nem ela mesma (o servidor recusa com o erro `protected`). Na lista de usuários ela aparece como "(fixa)", sem os botões "tirar admin" e "Excluir", e "excluir minha conta" some do perfil dela. Se a conta tiver sido apagada ou rebaixada antes, ela volta como administradora na próxima vez que o servidor abrir o banco.

## 2.67

- **QR code de cada plano**: no menu "planos", cada plano (menos a Oficina) tem o botão **QR**. Ele abre um popup com o QR, o link completo e os botões *Copiar link*, *Tela cheia* (para projetar em aula), *Baixar cartão (JPG)* e, no celular, *Compartilhar*. O cartão tem 1080×1350 px, com nome do plano, disciplina, período, professores, QR, link e instituição. O link é o endereço da instalação com `?p=<id>`: sem login, estudantes abrem o plano só para leitura. O QR é gerado na própria página, sem serviço externo. Só aparece na versão do servidor.

## 2.68

- **Planos agrupados por semestre** no menu "planos": *semestre atual* (hoje está entre o início e o fim do calendário), *em planejamento* (início no futuro ou plano sem datas) e *semestres anteriores* (fim já passou, do mais recente para o mais antigo). Cada plano mostra suas datas de início e fim (ou "sem datas"). A lista da API (`a=list`) passou a trazer `ini` e `fim` de cada plano.

## 2.69

- **Filiações em "minha conta"**: quantas filiações quiser (até 10), cada uma com instituição, função, site e e-mail. Elas ficam na coluna `affs` (JSON) da tabela `users`. A primeira continua gravada em `inst`/`role`, que é o que a lista de usuários mostra. Contas antigas abrem com a instituição e a função que já tinham. Site sem `https://` ganha o prefixo; site ou e-mail inválido é recusado (`aff_site` / `aff_mail`).
- **Aba "instruções" em "minha conta"**: guia de uso com esquemas ilustrados. Cobre primeiros passos, as abas e como trabalhar na rede, e explica os conceitos: modularidade, rede e relações, blocos compostos (etapas e variações), caixa preta, sintegração, gerações e linhagem, registro e retroalimentação, Oficina e biblioteca, objetivos, módulos e avaliação. Também explica como compartilhar com estudantes e como funcionam a conta e o acesso.

## 2.70

- **Créditos na aba "instruções"**: cartão no fim do guia com o nome da ferramenta, autoria (Erica Mattos e Diego Fagundes), versão, data de atualização e primeira versão (novembro de 2026). A versão e a data são lidas da dica do logo, então continuam certas a cada atualização sem mexer em mais nada.

## 2.71

- **Busca por ISBN ou DOI na referência**: na janela da referência (livro, texto, artigo e tese) há o campo "Buscar por ISBN ou DOI", que funciona como no Research by design.
  - **ISBN**: consulta a BrasilAPI (CBL), a Open Library e o Google Books, e preenche autoria, título, local, editora, ano, páginas e ISBN. Se a referência for um *texto* já começado, o livro vai para "Publicado em".
  - **DOI**: consulta o Crossref e o DataCite (doi.org). Escolhe o tipo (artigo, livro, tese ou texto, este para capítulos e anais) e preenche autoria, título, periódico, volume, número, páginas, ano, DOI e link. Em capítulos, a organização e o livro vão para "Publicado em".
  - Preenche só os campos vazios e avisa quantos foram preenchidos e quantos foram mantidos.
  - Os tipos *livro*, *texto* e *tese* ganharam o campo DOI, e *livro* ganhou o campo ISBN.
  - As consultas saem do navegador direto para essas bases, sem passar pelo servidor.

## 2.72

- **Aba aulas sem login**: no lugar do campo solto "Duração" (que era a do intervalo), quem vê sem login lê um resumo: horário e duração das aulas e o intervalo fixo (duração e horário, ou "depois de X de aula", ou "sem intervalo fixo"). Continuam visíveis "Mostrar" e "Recolher ou expandir todas".

## 2.74

- **Disciplina visível ou não para quem não entrou**: no topo da aba disciplina fica a opção "Visível para quem não entrou na plataforma". Ela vem marcada; desmarcada, grava `info.priv=1` no plano.
  - Sem login, a disciplina oculta some do menu de planos, e o link ou QR dela abre o primeiro plano visível. A regra é a mesma da Oficina, aplicada no servidor (`is_of`).
  - Quem entrou vê "só com login" ao lado dela no menu de planos, e o popup do QR avisa que estudantes sem conta não conseguem abrir.
  - Se nenhuma disciplina estiver visível, o visitante lê "Nenhuma disciplina aberta ao público. Entre com sua conta para ver os planos."
  - A lista da API (`a=list`) traz `priv`. A opção só aparece na versão do servidor.

## 2.75

- **Visibilidade da disciplina mais discreta**: no lugar da faixa, uma linha "Visibilidade" com dois botões no estilo da ferramenta, *aberta a todos* e *só com login*, mais o "?" com a explicação. O funcionamento é o mesmo da 2.74.

## 2.76

- **Aba "soberania digital" em "minha conta"**, ao lado de instruções: 20 frentes em cinco grupos (infraestrutura, dependências externas, dados e privacidade, continuidade e saída, licença e governança). Cada uma tem resumo, barra de progresso e situação (feito, em parte, a fazer); no topo fica o índice geral. Os números ficam na lista `SOB` do index.html: atualize-os quando uma frente avançar.

## 2.77

- **Soberania digital, bloco rápido**:
  - **fonte local**: a Archivo (SIL OFL 1.1) vem embutida no index.html, e o Google Fonts saiu;
  - **ícones de link sem Google**: no lugar do favicon buscado no Google, cada link mostra a inicial do site;
  - **visão pública enxuta**: quem não entrou não recebe os registros após a aula (`rv`) nem o usuário de quem editou por último (`by`, também em `a=version`);
  - **aviso de privacidade**: abre pelo logo, pela tela de entrada, pelos créditos e pela aba soberania. Diz o que é guardado, onde, por quanto tempo, quem vê, que serviços de terceiros entram e como exercer os direitos da LGPD. Para mostrar um e-mail de contato, preencha `PRIVACY_CONTACT` em `api.php`;
  - **licença**: código em AGPL-3.0-or-later (`LICENSE`), guia e esquemas em CC BY-SA 4.0 (`LICENSE-CC-BY-SA-4.0.txt`), fonte em OFL (`FONTE-OFL.txt`) e resumo em português em `LICENCA.md`. Os identificadores SPDX estão no topo do index.html e do api.php.
  - A aba soberania foi atualizada: índice geral de 35% para 58%.

## 2.78

- Na aba soberania, o item "Independência de plataforma" passou a se chamar "Independência de plataformas de IA", com a descrição: a versão do servidor é soberana; plataformas de IA podem ser usadas para prototipagem ou atualização.

## 2.79

- **Licença de cada plano**: na aba disciplina, logo abaixo de Visibilidade, fica o campo "Licença do plano". As opções são não definida, CC BY 4.0, CC BY-SA 4.0, CC BY-NC 4.0, CC BY-NC-SA 4.0, CC0 1.0 e todos os direitos reservados, gravadas em `info.lic`.
  - Há um link para o texto da licença no site da Creative Commons, em português.
  - O rodapé do plano de ensino mostra "© ano autores" e a licença com link, também para quem vê sem login.
  - Sem licença definida, nada muda.

## 2.80

- **Senha inicial da conta admin: `admin`**. Ela vale para instalações novas, ou para quando a conta admin precisa ser recriada; uma conta admin que já existe mantém a senha atual. Enquanto a senha for `admin`, uma faixa vermelha no topo pede a troca e leva direto ao campo em "minha conta" (o servidor informa `weakAdmin` em `a=me`).
- **Distinções (#palavra)**, na lógica do Research by design:
  - escrever `#palavra` no título, na descrição, na síntese, nos registros após a aula, nos anexos ou nos textos da disciplina cria uma distinção;
  - na rede, cada #palavra aparece sublinhada; um clique destaca os blocos que a usam (inclusive pelos registros e dentro de compostos) e mostra a definição numa barra; `Esc` limpa;
  - no formulário do bloco, as distinções do plano aparecem como botões para inserir;
  - o novo bloco **Distinção** (tipo `dist`, verde-petróleo) tem um seletor com as distinções existentes, um campo para criar uma nova e a definição. Ele liga e é ligado a qualquer bloco, exceto parâmetro, e não conta horas.
  - O guia de instruções ganhou a seção "conceitos: distinções".
- Na aba soberania, o repositório público passa a prever o GitHub, com espelho.

## 2.80 · limpeza

- Saíram dos arquivos todos os usuários e senhas de teste. O `criar_usuarios.php` traz só a conta admin (senha inicial `admin`), e o README não lista mais contas. Instalações que já existem não mudam: as contas e senhas ficam no banco de dados, não nestes arquivos.

## 2.81

- **Intercâmbio entre instalações (federação, níveis 1 e 2)**:
  - **Bloco no intercâmbio**: no formulário do bloco (atividades e distinções), a opção "Disponível na biblioteca de intercâmbio" grava `fx=1`. Os blocos da Oficina "na biblioteca" também entram. Cada bloco sai com a licença do seu plano; para planos sem licença, vale a padrão da instalação. Planos com "todos os direitos reservados" não compartilham nada.
  - **O que sai** (`api.php?a=feed`, público, só leitura): os blocos, suas etapas e as referências ligadas a eles, sem registros, responsáveis, convidados, aulas marcadas, anexos privados nem ids internos de origem. Os ids recebem o prefixo `d<plano>:`.
  - **Administração** ("minha conta › administração › intercâmbio"): ligar e desligar o compartilhamento, nome da instalação, licença padrão, endereço para dar às parceiras e lista de **instalações parceiras** (seguir e deixar de seguir). Tudo fica na tabela `cfg`.
  - **Biblioteca**: em "Mostrar blocos de", entram as parceiras (⇄) e "📦 abrir pacote de blocos". Quem busca os blocos da parceira é o servidor (`a=fed_pull`), então o navegador de quem usa não fala com o outro servidor. Cada bloco mostra plano de origem e licença, e avisa "já trazido" ou "há versão nova".
  - **Trazer**: o bloco vira uma cópia com `fed={n,u,id,lic,pl,h,d,k}` e ganha uma etiqueta "⇄ origem" no cartão. O plano de ensino cita as "atividades adaptadas de outras instalações" com a licença.
  - **Pacotes**: na barra de seleção da rede, "Exportar pacote" baixa um `.json` (`fmt: pem-pacote`) com os blocos, as etapas e as referências, sem dados de pessoas e com a licença de cada bloco. Quem recebe abre o arquivo pela Biblioteca; funciona também na versão sem servidor.
  - Requisito no servidor: o PHP precisa poder abrir endereços externos (`allow_url_fopen=On`, o padrão).
- O aviso de senha inicial do admin passou para o rodapé da tela, para não cobrir o menu.
- Novo item no guia: "intercâmbio entre instalações". Na aba soberania, a federação subiu para 60%.

## 2.82 · 08/12/2026 — Biblioteca em três níveis

- A aba Biblioteca ganhou uma barra **onde procurar**: *este plano* · *nesta instalação* · *na rede* · *📦 pacote*. Na versão sem servidor, *nesta instalação* vira *neste navegador* e *na rede* não aparece.
- **Filtros comuns** a todos os níveis: tipo, #distinções, origem (planos ou parceiras), semestre (atual e em planejamento / anteriores), licença (na rede) e situação (esconder o que já está neste plano / só com versão nova). A busca aceita texto ou `#distinção`.
- **Cartões de linhagem**: versões do mesmo bloco em planos diferentes aparecem num único cartão, com a mais recente em cima e a linha do tempo (mãe, ajuste, variação, recombinação, cópia). Dá para trazer qualquer versão.
- **Marcas de origem unificadas**: ◆ desta instalação, ⇄ da rede, 📦 de pacote. Cada cartão diz se o bloco já está neste plano ou se há versão nova.
- **Atualizar no lugar**: um bloco que veio da rede e mudou na origem pode ser atualizado sem perder posição, aulas e ligações deste plano.
- A lista das parceiras fica guardada por 10 minutos no servidor (`fed_pull`). Se uma parceira estiver fora do ar, a última cópia é usada. Há um link "atualizar agora".
- **Nomes novos**: Oficina › *publicado*; bloco › *Compartilhado na rede*; administração › *rede de instalações* / *parceiras*.

## 2.83 · 08/12/2026 — Guia da rede de instalações

- O tema "rede de instalações" das instruções virou quatro temas, com cinco esquemas:
  - *como funciona*: instalações que se seguem, de mão única;
  - *compartilhar e trazer blocos*: o caminho de um bloco e o que viaja ou fica;
  - *a Biblioteca em três níveis*;
  - *para quem administra*: os quatro passos.
- Esquemas gerados por `guia_fed.py` (mesmo estilo de `guia_fig.py`).

## 2.84 · 08/12/2026

- Corrigida a linha cinza que aparecia sobre os botões do menu superior. A linha do tempo das linhagens, na Biblioteca, usava o mesmo nome de classe dos rótulos do menu e agora usa `.btl`.

## 2.85 · 08/12/2026

- **Diagnóstico da rede.**
  - Na *Biblioteca › na rede*, cada parceira que não mostra blocos ganha um aviso: "compartilhamento desligado" ou "nenhum bloco marcado como Compartilhado na rede".
  - Em *administração › rede de instalações*, uma linha diz quantos blocos esta instalação compartilha agora (ou que está desligada). Cada parceira mostra quantos blocos oferece.
  - Uma parceira desligada ou vazia fica guardada só 1 minuto (antes eram 10), para os blocos aparecerem logo quando ela ligar.
  - Ao seguir uma parceira, a primeira busca já fica guardada.
- **Referências e mídias recebem ligações.** Atividades, referências e mídias podem se ligar a elas. A relação padrão de uma atividade para uma referência ou mídia é *complementa*; dá para trocar no menu da ligação. O resumo, os pacotes e a rede de instalações levam as referências ligadas nos dois sentidos.
- **Vivo e fantasma viraram uma lâmpada:** acesa para bloco vivo, apagada para fantasma.

## 2.86 · 09/12/2026 — Ver o que mudou

- **Ver o que mudou.** Quando um bloco trazido da rede (ou de um pacote) muda na origem, o cartão da Biblioteca diz quais campos mudaram e oferece *Ver o que mudou*.
  - A janela mostra sua cópia e a versão da origem lado a lado: riscado em vermelho o que sai, sublinhado em verde o que entra. No celular, tudo numa coluna.
  - Campos comparados: título, tipo, módulo, síntese, descrição, duração, lugar, formato, avaliação, #distinções e etapas.
  - Se você ajustou a sua cópia depois de trazer, um aviso diz o quê (vale para blocos trazidos a partir desta versão).
  - Três saídas: *Atualizar com a versão nova*, *Trazer como cópia ao lado* e *Manter a minha*, que para de avisar sobre esta versão até a origem mudar de novo.
- **Blocos compostos vêm inteiros.** *Trazer* agora traz as etapas e variações de um bloco composto. Antes vinha só o bloco principal. Vale para blocos da rede, de pacotes e de outros planos.
- Ao trazer, cada bloco guarda um retrato da versão de origem (`fed.o`, `fed.h2`). Blocos antigos continuam funcionando, sem o aviso dos seus ajustes.
- Guia: o tema *compartilhar e trazer blocos* explica a comparação.

## 2.87 · 09/12/2026

- O código agora está no Codeberg: codeberg.org/nimbu-estudio/plano-ensino-modular. O link *código-fonte* aparece nos créditos (logo) e no cartão de créditos das instruções, como pede a AGPL.
- Soberania digital: *Repositório público* passou para 90% (Codeberg, sem fins lucrativos, com histórico, guias e link na ferramenta) e *Documentação técnica* para 50%.

## 2.88 · 09/12/2026

- O repositório saiu do Codeberg: os novos termos de uso de lá proíbem projetos feitos principalmente com ferramentas de IA generativa. O link *código-fonte* agora aponta para o GitHub (github.com/nimbu-estudio/plano-ensino-modular), onde o projeto será publicado quando a conta for liberada.
- Soberania digital: *Repositório público* voltou para 40% (repositório preparado, publicação aguardando).

## 2.89 · 09/12/2026 — Código preparado para outras mãos (etapa 1)

- **Painel de configuração** no começo do código (`index.html` e versão sem servidor): tipos de bloco, relações, licenças, estados da Oficina, mídias e linhagem, cada item com um comentário em português sobre o que dá para mudar.
- **`config.js` opcional** na versão do servidor: copie `config.exemplo.js` para `config.js` e ajuste nomes, cores e durações dos blocos, relações, licenças e o avanço da soberania digital da sua instalação. As atualizações não mexem nesse arquivo. Um valor inválido gera só um aviso no console, sem quebrar a página.
- **`api.php`**: o bloco *AJUSTES DA INSTALAÇÃO* no topo, com cada valor comentado.
- Guia: novo tema *ajustar a ferramenta (para quem administra)*.
- Repositório: `docs/EDITAR-SEM-PROGRAMAR.md` (receitas) e `docs/GLOSSARIO.md` (nomes do código e dos dados).

## 2.90 · 09/12/2026 — Cópias de segurança

- Nova aba **Cópias** em *administração*:
  - **baixar cópia completa agora**: um arquivo `.sqlite` com planos, contas, histórico, lixeira, referências e ajustes da rede;
  - lista das cópias guardadas no servidor, para baixar ou restaurar;
  - **restaurar de um arquivo**.
- **Cópia diária automática**: na primeira visita do dia, o servidor grava uma cópia em `data/copias/` e guarda as dos últimos 7 dias.
- **Restauração segura**: o arquivo é conferido (precisa ser um banco desta ferramenta, íntegro) e, antes de trocar, o estado atual vira uma cópia "antes da restauração" (são guardadas as 3 últimas). Depois, todos entram de novo.
- Restauração pelo FTP, para arquivos grandes, explicada no guia e em `docs/EDITAR-SEM-PROGRAMAR.md`.
- `api.php`: novo ajuste `FUSO` (fuso horário dos nomes das cópias).
- Soberania digital: *Backup e restauração* passou de 10% para 80%.
- O pacote do servidor agora traz a pasta `docs/`, com `EDITAR-SEM-PROGRAMAR.md` (receitas) e `GLOSSARIO.md` (nomes do código e dos dados). O guia aponta para ela.
- Licenças confirmadas pelos dois autores (código AGPL-3.0-or-later; guia e esquemas CC BY-SA 4.0); registrado em `LICENCA.md`.

## 2.91 · 09/12/2026 — Coleções de blocos

- **Coleções:** conjuntos de blocos com nome, descrição e cor, da instalação inteira (sem servidor, ficam no navegador). Um bloco pode estar em várias coleções. A coleção aponta para os blocos nos planos deles, sem copiar nada.
- **Pôr e tirar blocos:**
  - pelo botão *coleções ▾* nos cartões da *Biblioteca › nesta instalação*;
  - pela barra de seleção da aba Rede (*Coleção ▾*), para vários blocos de uma vez.
  
  Nos dois lugares dá para criar uma coleção nova.
- **Biblioteca organizada por coleção:** no painel de filtros, *em lista* ou *por coleção*. Por coleção, cada uma vira uma seção com descrição, autor e o botão *Trazer os N*, que traz todos os blocos que ainda não estão no plano. Os blocos sem coleção ficam numa seção recolhida. As coleções também filtram, e a busca encontra pelo nome da coleção.
- **Avisos:** a seção avisa quantos blocos já são deste plano e quantos não existem mais (com *tirar da coleção*).
- **Permissões:** qualquer pessoa que entrou põe e tira blocos; só quem criou a coleção (ou a administração) muda nome e cor ou exclui.
- `api.php`: tabela `cols` e ações `cols`, `col_save`, `col_del`, `col_items`.
- Guia: novo tema *coleções de blocos*.

## 2.92 · 09/12/2026 — Coleções em todos os níveis

- **Blocos do plano aberto aparecem nas coleções.** Antes, em *nesta instalação*, os blocos do próprio plano ficavam de fora, e uma coleção feita na aba Rede parecia vazia. Agora eles aparecem com a marca *deste plano* e o botão *ver na rede*.
- **Por coleção em todos os níveis:** *este plano*, *nesta instalação* e *na rede*. Em *este plano*, o alternador é *por módulo* (a vista de antes) ou *por coleção*.
- **Visual mais simples:**
  - coleções como fichas no painel (uma clicada mostra só aquela coleção);
  - seções com uma linha fina, a cor e os links *trazer os N* e *editar*;
  - no cartão, as marcas de coleção e um **+** discreto para pôr ou tirar.
- **Janela de edição do bloco:** novo campo *Coleções*, com fichas que se marcam na hora e *+ nova*.
- **Coleções na rede:** em *editar*, a opção *Compartilhar na rede* envia a coleção às parceiras, só com os blocos já compartilhados. As coleções das parceiras aparecem em *na rede* com o nome da instalação, sem edição.
- `api.php`: coluna `shared` em `cols` (criada sozinha) e `cols` no feed da rede.

## 2.93 · 09/12/2026

- O código está publicado em **github.com/nimbu-arq/plano-ensino-modular**. O link *código-fonte* (créditos e instruções) aponta para lá.
- Soberania digital: *Repositório público* passou para 80%. Falta um espelho fora de uma empresa comercial, como na universidade.

## 2.94 · 09/12/2026 — Agenda no calendário (.ics)

- Na aba **agenda**, o botão **calendário** leva as aulas para Google Agenda, Outlook ou o calendário do celular:
  - cada aula vira um compromisso com data, horário (o padrão da disciplina ou o próprio da aula), duração e a lista de blocos;
  - atividades avaliativas aparecem marcadas, as de fora de aula vão separadas e o local externo entra quando houver;
  - feriados e recessos entram como "sem aula".
- **Baixar (.ics):** um arquivo para importar, nas duas versões.
- **Assinar (versão do servidor):** um link que o calendário acompanha sozinho. A cada salvamento, o navegador de quem edita envia a agenda ao servidor. Plano aberto: link público. Plano só com login: link com chave secreta.
- `api.php`: coluna `ics` em `docs` (criada sozinha) e ações `ics_put` e `ics`.
- Soberania digital: *Formatos de outros sistemas* foi de 30% para 55%.
- Guia: novo tema *agenda no calendário*.

## 2.95 · 11/12/2026 — Correções de acesso

- **A senha inicial `admin` não entrava pela tela de login.** O campo de senha exigia no mínimo 8 caracteres também para entrar, e o navegador bloqueava `admin` antes de enviar. Agora o mínimo de 8 vale só para criar conta e criar senha nova.
- **Sessões separadas por instalação.** Duas instalações no mesmo domínio (em pastas diferentes) usavam o mesmo cookie de sessão. Agora cada instalação tem um cookie com nome próprio, preso à sua pasta. Depois desta atualização, todos precisam entrar de novo uma vez.

## 2.96 · 11/12/2026

- **Senha inicial da conta admin passou a ser `adminplano`** (10 caracteres, aceita em qualquer campo de senha). Instalações em que a admin ainda está com a senha antiga `admin` passam sozinhas para `adminplano` na primeira visita; quem já trocou a senha não é afetado.
- O aviso "a conta admin ainda usa a senha inicial" passa a valer para `adminplano` e diz qual é a senha.
- Instruções de primeiro acesso reescritas (README, README do repositório e novo item **primeiro acesso** em *minha conta › instruções*): entrar com `admin` / `adminplano` e trocar a senha em *minha conta* logo em seguida.

## 2.97 · 11/12/2026 — Turno do curso

- Novo campo **Turno** na aba Disciplina, ao lado de Curso: matutino, noturno ou integral.
- No topo, ao lado do nome da disciplina (apelido), aparecem o **semestre e o turno** (por exemplo, `2027/1 · noturno`), em letra menor e mais discreta. No celular, eles ficam numa segunda linha, embaixo do nome.
- O turno também entra na identificação do plano de ensino.

## 2.98 · 11/12/2026

- Turno **diurno** acrescentado às opções (matutino, diurno, noturno, integral).

## 2.99 · 11/12/2026 — Seguir com pedido e aceite

- **Seguir agora depende de aceite.** Em *minha conta › administração › rede de instalações*, o botão passou a ser **pedir para seguir**. A outra instalação recebe o pedido em **quem segue esta instalação** e pode **aceitar**, **recusar** ou **bloquear**. Até o aceite, a parceira aparece como *aguardando aceite* e os blocos dela não chegam à Biblioteca.
- **Bloquear e excluir seguidoras.** Uma seguidora aceita pode ser **bloqueada** (deixa de ver os blocos daqui e novos pedidos dela são ignorados, sem aviso) ou **excluída** (deixa de ver os blocos, mas pode pedir de novo). As duas ações pedem confirmação. Bloqueadas ficam na lista com **desbloquear**.
- Pedidos pendentes aparecem com um selo amarelo (por exemplo, *1 pedido*) no título da seção.
- **Segurança:** quem pede cria uma chave secreta; a instalação seguida confere com a outra que o pedido saiu mesmo de lá antes de registrá-lo, e só entrega os blocos a quem tem a chave e foi aceita. O endereço público deixou de mostrar os blocos a qualquer pessoa.
- **Deixar de seguir** avisa a outra instalação, que tira esta da lista de seguidoras.
- **Quem já se seguia antes da 2.99 precisa pedir de novo**: a lista mostra *precisa pedir de novo*, com o botão. As duas instalações precisam estar na versão 2.99 ou mais nova.

## 3.0 · 11/12/2026 — Administração e rede de colaboração em abas próprias

- **Minha conta separada em duas partes.** As abas da pessoa (*meus dados*, *instruções*, *soberania digital*) ficam de um lado; depois de um separador marcado **instalação**, aparecem só para quem administra:
  - **administração**, com as sub-abas *usuários*, *lixeira*, *histórico* e *cópias*. É a antiga janela "gerenciar usuários", agora dentro da conta. A opção *permitir que novas pessoas criem conta* foi para *usuários*;
  - **rede de colaboração**, com o compartilhamento entre instalações, *quem segue esta instalação* e *instalações que esta segue*.
- *Meus dados* ficou só com nome, e-mail, filiações, senha e excluir conta.
- **"Rede de instalações" passou a se chamar "rede de colaboração"**, para não confundir com a aba *rede* dos blocos. Na Biblioteca, *na rede* virou *na rede de colaboração*; no bloco, *compartilhado na rede* virou *compartilhado na rede de colaboração*; a marca nos cartões virou *⇄ colaboração*.
- **Pedidos para seguir à vista:** um selo amarelo com o número de pedidos aparece no botão *minha conta* e na aba *rede de colaboração* (só para quem administra).
- Na Biblioteca, em *na rede de colaboração*, quem administra vê o link **gerenciar parceiras**, que abre direto a aba.
- Só quem administra vê e usa as abas da instalação; o servidor também recusa essas ações para as demais contas.

## 3.1 · 11/12/2026

- **Compartilhar um bloco é decisão de quem edita, dentro do que a instalação permite.** A opção *Compartilhado na rede de colaboração* (no bloco) e *Compartilhar na rede de colaboração* (na coleção) só aparecem quando a administração ligou a rede de colaboração da instalação. Com ela ligada, qualquer professor pode marcar ou desmarcar; desmarcar deixa de compartilhar.
- As abas *administração* e *rede de colaboração* aparecem para todas as contas definidas como administradoras da instalação.

## 3.2 · 11/12/2026

- **Correção:** ao editar um bloco, as abas *objetivos*, *registro*, *anexos* e *pessoas* não abriam. As abas eram redesenhadas sem parar (60 vezes por segundo) quando o bloco não tinha os botões de *+ recurso*, e o clique caía num botão que já tinha sido trocado. Agora elas só são redesenhadas quando algo muda.

## 3.3 · 11/12/2026 — Etapas e pontos no bloco síntese

- O **bloco síntese** (o cabeçalho branco de uma atividade composta) passa a listar as etapas conectadas, na ordem, dizendo de cada uma se é **avaliativa** e **quantos pontos** vale, ou *não avaliativa*. Embaixo vem o **total de pontos** das etapas (por exemplo, *Total: 20 pts · 2 de 3 etapas avaliativas*).
- A pontuação do bloco síntese passa a ser a **soma das etapas**: se alguma etapa é avaliativa, o composto conta como avaliativo e vale a soma. Isso entra no resumo da disciplina e na tabela de avaliação do plano de ensino, sem contar duas vezes. Se nenhuma etapa for avaliativa, valem a avaliação e os pontos do próprio bloco síntese; ao desfazer o composto, eles voltam.
- Ao ver o bloco, a seção *Etapas* traz a mesma lista e cada etapa diz *avaliativa, N pts* ou *não avaliativa*.
- Na tabela de avaliação do plano de ensino, a atividade composta mostra embaixo do nome a soma das etapas (por exemplo, *Estudo de referências (5 pts) + Orientação (não avaliativa) + Maquete (15 pts)*).

## 3.4 · 12/12/2026 — Arrastar arquivos para a rede e arquivos maiores

- **Arraste imagens e arquivos para dentro da rede.** Ao soltar na área vazia, aparece a pergunta *soltar como*: **Registro** (vira um bloco de mídia: imagem, vídeo, áudio, PDF ou arquivo) ou **Referência** (entra na bibliografia, com o arquivo como link). Vários arquivos de uma vez ficam lado a lado. Solto **em cima de uma atividade**, o arquivo vira **anexo** dela.
- **Novo tipo de mídia: arquivo.** Qualquer documento (planilha, zip, apresentação…) aparece como um cartão com nome, tipo e tamanho; ao abrir, dá para baixar. Imagens, PDFs, vídeos e áudios enviados abrem no visualizador do plano (o vídeo avança e retrocede).
- **Limite maior.** Na versão com servidor, cada arquivo pode ter até **200 MB** (antes, só imagens pequenas dentro do plano). O envio é feito em **partes de 1 MB**, então não esbarra no limite do PHP nem do servidor. Para mudar o número, edite `MAX_ARQUIVO_MB` no começo do `api.php`.
- Os arquivos ficam na pasta `data/arquivos` do servidor, fora do plano (o plano continua com o limite de 4 MB). Eles **não entram na cópia de segurança (.sqlite)**: guarde essa pasta junto.
- Em *minha conta › administração › cópias* há uma linha **arquivos enviados** com o total e o botão para apagar os que nenhum plano usa mais (com mais de um dia).
- Os botões *enviar imagem* dos anexos e do carrossel passaram a aceitar qualquer arquivo e vários de uma vez (na versão com servidor).
- **Sem servidor** (versão em um arquivo só): só imagens, reduzidas para dentro do plano; o limite por imagem subiu de cerca de 360 KB para 900 KB.

## 3.5 · 12/12/2026 — Soltar arquivos num bloco de mídia

- Arrastar uma imagem, vídeo, PDF ou outro arquivo **para cima de um bloco de mídia** incorpora o arquivo ao bloco: o primeiro vira a mídia principal (se o bloco estava vazio) e os seguintes entram no **carrossel**, que passa a mostrar o último incorporado. Vários arquivos de uma vez entram em sequência.

## 3.6 · 12/12/2026 — Correção: edição de blocos que não abria nem salvava

- **Correção de um erro da 3.4.** Na 3.4, a dica da aba *anexos* era reescrita sempre que a janela de edição abria, e isso apagava o botão de enviar arquivo que ficava dentro dela. Na segunda edição em diante, a janela deixava de abrir (ou abria e não salvava) até recarregar a página. Agora o botão fica fora da dica e nada é apagado.

## 3.7 · 13/12/2026 — Professores com conta e minhas disciplinas

- **Professores com conta.** Em *Disciplina › Professores com conta*, cada plano pode ter contas vinculadas como professoras (busca por nome; a administração também busca por e-mail). Quem **não tem conta** continua no campo *Professores*, só com o nome, como antes. Ao vincular uma conta, o nome entra também no campo de texto; ao desvincular, sai.
- **Minhas disciplinas.** Em *minha conta*, a nova aba mostra as disciplinas em que você está vinculado, com os colegas, o último salvamento e o botão *Abrir*. Semestres já encerrados ficam recolhidos em *Semestres anteriores*.
- **Aviso.** Quem tem conta mas não é professor daquela disciplina vê, no alto, o aviso *Você não é professor desta disciplina, tenha cuidado ao modificar dados* (com o botão *entendi*). Todas as contas continuam podendo editar todos os planos. O aviso só aparece quando a disciplina já tem algum professor com conta vinculado.
- **Administração.** Em *administração › Disciplinas*, a administração vê todas as disciplinas e as contas vinculadas (ou *sem professor com conta*) e abre qualquer uma.
- **Também leciono.** Contas de administração não entram na lista de professores, a menos que marquem *também leciono* em *meus dados*.
- Os vínculos ficam dentro do plano e **não saem** na leitura pública.

## 3.8 — quem pode editar cada disciplina (13/12/2026)

- Três níveis de edição por disciplina, definidos só pela administração: **todas as contas** (padrão, como antes, com o aviso "você não é professor desta disciplina"), **só professores** (edita quem está vinculado em "Professores com conta", além da administração; exige ao menos um vínculo) e **travada** (só a administração edita).
- Quem não pode editar abre a disciplina em modo leitura, com uma faixa explicando o motivo. Leitura pública e cópia de blocos para outros planos continuam iguais.
- O servidor também recusa: `save`, exclusão e agenda `.ics` retornam `locked` (403); quem não é administrador não consegue mudar o nível (`mode_admin`); `só professores` sem vínculo retorna `no_teachers`.
- Painel "disciplina": seletor **Edição** (visível só à administração). Aba admin "Disciplinas": seletor rápido por disciplina, com 🔒.
- Nova ação `plan_mode` (administração). A lista de planos passa a trazer `edit`.
- Atualizar: enviar `index.html` e `api.php`, depois Ctrl+F5.

## 3.9 — mais formatação de texto e janela de link (13/12/2026)

- A descrição de várias linhas deixou de ser numerada automaticamente no roteiro (visualização e roteiro impresso). Agora aparece como texto normal; só vira lista se você usar os botões de lista.
- Novas formatações na barra de texto: sublinhado (`++texto++`, Ctrl+U), sobrescrito (`^^2^^`), subscrito (`~~2~~`), destaque (`==texto==`) e recuo do parágrafo (aumentar/diminuir, até 4 níveis, marca `>` no início da linha). Funcionam também em listas. Aplicar de novo sobre o mesmo trecho remove a marca.
- Link: botão e Ctrl+K abrem uma janela com "Texto que aparece" e "Endereço do link". Com o cursor dentro de um link existente, a janela abre para editar ou remover. Aceita http, https e mailto.
- "Limpar formatação" remove também as novas marcas.

## 4.0 — PDF do bloco e roteiro da aula (13/12/2026)

- Na visualização de um bloco, o botão da impressora gera a ficha do bloco em A4 (cabeçalho com disciplina e aula, dados do bloco, roteiro com a formatação, links com o endereço escrito, rodapé com autoria, versão e data). Usa a impressão do navegador: escolha "Salvar como PDF".
- Na guia Aulas, cada aula ganhou "Roteiro em PDF": cabeçalho com data e horário, tabela de horários (com intervalos), o roteiro de cada atividade na ordem da aula, links e a lista do que fica fora de aula.
- Funciona também para quem só lê (visitantes), pois não grava nada.

## 4.1 — correção no celular (13/12/2026)

- Guia Aulas: as linhas de um bloco composto (etapas empilhadas) passavam da caixa da aula em telas estreitas, deslocando a página. Em telas até 640 px a linha agora quebra: horário, título, minutos e botões ↑ ↓ ficam em linhas que cabem na largura.

## 4.2 — vincular professor com conta pela lista (13/12/2026)

- Em *Professores com conta* (aba Disciplina), as contas disponíveis aparecem direto numa lista para escolher, sem precisar digitar. O campo ficou só como filtro por nome ou e-mail.
- Se a busca das contas falhar, ela é refeita na próxima vez (antes a lista ficava vazia até recarregar a página).
- Administradores só entram na lista com a opção "também leciona" marcada na conta.

## 4.3 — exportar o plano como pasta de arquivos markdown (13/12/2026)

- Em *Exportar / importar* (aba Disciplina), o botão **Baixar pasta markdown (.zip)** gera uma pasta com:
  - `00-plano.md`: identificação, ementa, objetivos, metodologia, avaliação e a lista de módulos com as atividades;
  - `atividades/NN-título.md`: um arquivo por atividade, com os dados em cabeçalho YAML (tipo, módulo, aulas, datas, duração, formato, pontos, local, etiquetas), roteiro, registros após a aula, anexos, etapas de blocos compostos e relações;
  - `aulas.md`: cada aula com data, horários e atividades; `referencias.md`: bibliografia; `distincoes.md`, `midias.md` e `comentarios.md` quando houver;
  - `plano.json`: o plano completo, para importar de volta;
  - `LEIA-ME.md`: explica a estrutura.
- As ligações entre atividades viram `[[links]]` (Obsidian e editores com wikilinks). Sublinhado, sobrescrito e subscrito saem como HTML simples; o destaque `==texto==` é aceito pelo Obsidian.
- Arquivos enviados à ferramenta não vão dentro do zip: os anexos viram links para o endereço onde estão.
- O zip é montado no próprio navegador, sem enviar nada a servidores.

## 4.4 — distinções com mais de uma palavra (13/12/2026)

- **Expressões:** `#{corte a laser}` cria uma distinção composta. Maiúsculas e espaços repetidos não importam. `#palavra` continua como antes.
- **Botão # na barra de texto:** envolve o trecho selecionado em `#palavra` ou `#{expressão}`.
- **Também aparece como** (bloco Distinção): variações separadas por vírgula, por exemplo o plural. Onde elas aparecem nos textos, contam como a mesma distinção, mesmo sem o `#`. Uma distinção composta também é reconhecida sozinha, sem as chaves.
- Na rede, a expressão inteira fica sublinhada e o clique destaca os blocos que a usam, inclusive pelas variações.
- Nas leituras e no plano de ensino, `#{expressão}` aparece como `#expressão`, sublinhada.
- Na exportação markdown, `#{corte a laser}` vira a etiqueta `#corte-a-laser`.

## 4.5 — baixar tudo, migração sem perdas, PDF dos roteiros e novo nome (15/12/2026)

- **Baixar meus dados (todas as contas):** em *minha conta › meus dados*, um .zip com o perfil e todos os planos de que a pessoa participa (professora vinculada ou quem já editou). Cada plano vem em `plano.json` (completo, com toda a formatação) e em pasta markdown; os arquivos anexados entram se a caixa estiver marcada (até 400 MB). Nova ação do servidor: `export_me`.
- **Pacote completo (administração):** em *cópias*, "Baixar pacote completo (.zip)" reúne `banco.sqlite` e todos os arquivos enviados (`arquivos/`), o que a cópia .sqlite sozinha não levava. Nova ação: `backup_all`, que monta o zip sem depender da extensão zip do PHP.
- **Restaurar de um pacote completo:** envia os arquivos mantendo os mesmos códigos, restaura o banco e **reescreve os links dos anexos** para o endereço do servidor novo (`arq_rebase`). Para migrar: instalar a ferramenta no servidor novo, entrar como admin e restaurar o pacote. O `config.js` não faz parte do pacote.
- **PDF dos roteiros (aula e bloco):** cabeçalho com o **logo da instituição** (o mesmo da configuração da disciplina) e o nome da instituição, título grande, linha de dados, tabela de horários com cabeçalho que se repete e blocos com barra de cor. Corrigida a **primeira página em branco** com bloco composto: o bloco longo não é mais obrigado a caber inteiro numa página. O rodapé usa a margem da página, com **página X de Y** (Chrome, Edge e Brave; nos outros navegadores o rodapé vai ao fim do documento).
- **Novo nome:** "Oficina" passou a **Laboratório de criação**. Planos e blocos existentes se adaptam sozinhos; o espaço antigo é renomeado ao abrir.
- A lista de soberania digital foi atualizada (levar os próprios dados: 100%; backup e restauração: 90%).

## 4.6 — guia de instruções atualizado (15/12/2026)

- Novas seções no guia: **escrever e formatar textos** (marcas, recuo, janela de link, botão #) e **PDF, exportar e levar os dados** (roteiros, logo, pasta markdown, baixar meus dados).
- **Conta e acesso** agora explica professores com conta (lista para escolher) e os níveis de edição da disciplina. A aba *aulas* cita o roteiro em PDF.

## 4.7 — e-mail de contato dos professores (15/12/2026)

- Em *Disciplina*, abaixo de "Professores", aparece uma linha por professor com um campo **e-mail de contato**. Não precisa ser o e-mail da conta nem haver conta: vale para qualquer nome da lista.
- O e-mail aparece no plano de ensino ao lado do nome ("Ana Lima (ana@exemplo.org)"), no cabeçalho dos roteiros em PDF e na pasta markdown. Em branco ou inválido, não aparece.
- Fica guardado em `info.pe`, um objeto nome → e-mail. Se o nome for reescrito, o e-mail precisa ser digitado de novo.
- A ajuda do campo avisa que o plano pode ser público.

## 4.8 — ajustar links após mudar de pasta ou de endereço (15/12/2026)

- Em *cópias* (administração), o botão **Ajustar links dos arquivos** aponta os links dos arquivos enviados, gravados nos planos, no histórico e nas coleções, para o endereço atual. Serve depois de mover a ferramenta de pasta ou de domínio. Nova ação do servidor: `arq_rebase` (a mesma rotina que a restauração do pacote completo já usava).
- O guia recomenda deixar também um redirecionamento do endereço antigo para o novo, para os QR codes e links já enviados.

## 4.9 — nome da instalação no título da aba (15/12/2026)

- O campo **Nome desta instalação** (administração › Rede), que já identificava a instalação na rede de colaboração, passa a definir também o `<title>` da página. Antes todas mostravam "Plano de ensino modular".
- O servidor informa o nome na resposta pública `me` (campo `site`); o `index.html` troca o título ao carregar e guarda o nome no navegador, para que as visitas seguintes já abram com ele. Em branco, volta ao título padrão. Não é preciso editar o `index.html` em cada instalação.

## 4.10 — horas por aula nos blocos compostos (15/12/2026)

- Na **agenda** (vistas mês e lista), um bloco composto que se estende por várias aulas mostrava em cada dia o total do bloco. Agora mostra só as horas das etapas daquela aula ("1 h · 1 etapa") e a dica do botão traz "1 h nesta aula". O total do bloco continua na rede e no resumo.

## Versão 4.11 · 15/12/2026 — cabeçalho do bloco composto bloqueado

- No cabeçalho de um bloco composto, os campos **Tempo em aula**, **Tempo fora de aula** e **Aulas correspondentes** (com as caixas de seleção das aulas) ficam bloqueados.
- Eles mostram automaticamente a soma e a união dos dados das etapas e se atualizam quando uma etapa muda de tempo ou de aulas.
- Avaliação e pontos não foram alterados.

## Versão 4.12 · 15/12/2026 — aulas da etapa não se perdem mais

- Corrigido: ao editar uma etapa de bloco composto pelo próprio bloco e salvar, as aulas escolhidas eram apagadas e o cabeçalho não as mostrava.
- Agora as aulas da etapa são mantidas e o cabeçalho as incorpora automaticamente.

## Versão 4.13 · 15/12/2026 — conferência dos cálculos de horas e etapas que sumiam

- **Rateio exato de minutos:** um bloco de 100 min em 3 aulas virava 33+33+33 = 99 min. Agora o resto vai para as primeiras aulas (34+33+33). Vale para blocos comuns, etapas de blocos compostos, tempo fora de aula, agenda e redistribuição na aba Aulas.
- **Tempo por aula no formulário:** os minutos sugeridos por aula eram arredondados de 5 em 5 e a soma mudava o tempo total (1 h 40 virava 1 h 45). Agora a última aula recebe o resto e o total é preservado.
- **Etapas sumindo na rede:** se o plano era atualizado com outra aba aberta (Aulas, Disciplina…), o desenho empilhado das etapas era calculado com a rede escondida e as etapas ficavam sobrepostas ou invisíveis até recarregar. Agora o desenho espera a rede ficar visível.
- Ainda vale saber: etapa sem aula em um cabeçalho sem aula inicial conta nas horas totais, mas não aparece em nenhuma aula.

## Versão 4.14 · 15/12/2026 — duração da etapa é manual; cabeçalho é só a soma

- Na aba Aulas, o bloco cabeçalho deixou de ter campo próprio de duração: mostra "soma das etapas" (somente leitura). Antes havia dois campos (o do cabeçalho e o de cada etapa) que podiam não coincidir.
- O tempo que se digita para uma etapa na aula passa a ser a duração da etapa: se a etapa está em uma aula, a duração da etapa é esse valor; se está em várias, é a soma dos tempos por aula.
- Mudar o tempo da etapa na tabela do cabeçalho apaga os ajustes por aula dessa etapa e vale exatamente o que foi digitado.
- O cabeçalho continua somando as durações das etapas.

## Versão 4.15 · 15/12/2026 — duração das etapas em horas e minutos

- A duração de cada etapa passa a ser digitada em **h** e **min**, tanto na tabela de etapas do cabeçalho quanto na aba Aulas.
- A tela só é redesenhada quando o cursor sai do par h/min, para dar tempo de preencher os dois campos.

## Versão 4.16 · 15/12/2026 — removido "Distribuir pelas aulas"

- O botão "Distribuir pelas aulas" do bloco cabeçalho foi removido: ele reorganizava as aulas e as durações das etapas atribuídas diretamente nos blocos de etapa.
- As aulas e a duração de cada etapa são definidas só nos próprios blocos, na tabela de etapas do cabeçalho ou na aba Aulas.

## Versão 4.17 · 15/12/2026 — tempo por aula digitado na etapa

- Corrigido: ao digitar, no bloco de uma etapa, tempos diferentes para cada aula (ex.: 3 h 20, 3 h 20, 3 h 20 e 2 h 20), a aba Aulas mostrava o total dividido por igual (3 h 05 em cada).
- Os tempos por aula da etapa agora são gravados e lidos corretamente, no bloco e na aba Aulas.

## Versão 4.18 · 16/12/2026 — código organizado e documentado para edição sem IA

- **Nenhuma funcionalidade mudou.** O código executável é idêntico ao da 4.17; foram acrescentados apenas comentários (conferido comparando os arquivos sem comentários).
- No `index.html`: um **mapa do código** no começo do script, **seções numeradas** (pesquise `SEÇÃO`), comentários de uma linha nas funções principais, um mapa das telas e janelas depois de `<body>` e uma explicação do CSS.
- Novos guias em `docs/`: `ARQUITETURA.md` (como as partes se ligam, o modelo de tempo, o servidor), `RECEITAS.md` (mudanças comuns passo a passo), `TESTES.md` (como conferir antes de enviar, com lista de conferência) e `DICIONARIO-CODIGO.md` (prefixos de funções, campos de tempo, ids e classes).
- `EDITAR-SEM-PROGRAMAR.md` aponta para os novos guias.

## 4.19 · Presença: quem mais está no plano (só na versão com servidor)

- **Barra de cima:** pequenos quadrados com as iniciais de quem está com o mesmo plano aberto. Branco = só vendo; amarelo = editando. Passando o mouse aparece nome e estado. Mostra até 3 e "+N". Some em telas estreitas.
- **Na rede:** o bloco que outra pessoa está editando ganha um contorno e uma etiqueta preta "AL editando". Se a pessoa para de mexer por 2 minutos, a marca some.
- **Na janela do bloco:** faixa amarela "Fulana está editando este bloco" quando outra pessoa está com o mesmo bloco aberto.
- **Minha conta:** caixa "não mostrar para as outras pessoas que estou neste plano".
- **Administração:** em cada usuário, "editando/vendo · plano" ou "visto há N min".
- **Servidor:** tabela `presence` (usuário, plano, bloco, editando, hora); sinal a cada 20 s (e logo que começa/termina uma edição); o servidor esquece em ~70 s e limpa linhas com mais de 24 h. Ações novas em `api.php`: `presence`, `presence_pref`, `presence_all` (só admin); `profile` devolve `presHide`.
- Atualização: enviar `index.html` **e** `api.php` (a tabela é criada sozinha) e Ctrl+F5.
- Nenhuma outra funcionalidade foi alterada; testes de horas/etapas repetidos sem diferença.

## 4.20 · Novo tipo de bloco: Margem

- **O que é:** um bloco só com tempo em aula, para preencher o que sobra numa aula ou reservar uma folga de segurança. Cinza-claro na rede, sem ligações obrigatórias.
- **Uma aula só:** a margem pertence a uma única aula (se digitar "1-3" nas aulas, fica a primeira). Para mais folgas, acrescente mais blocos Margem.
- **Contas:** conta no tempo em aula, nas horas/aula e na ocupação de cada aula (e no aviso de aula que passa da duração).
- **Onde NÃO aparece:** plano de ensino (cronograma), exportação em markdown, roteiro por módulo, linha do tempo e apresentação; também não gera pendências de "sem módulo", "sem objetivo" ou "aula sem atividade". No resumo, aparece só na frase de totais ("Margem … já incluída no tempo em aula").
- **Aba Aulas:** quando sobra tempo, a linha "Sobram X min" ganha o botão **+ Margem de X min**: cria o bloco já na aula, com o tempo exato, ao lado do primeiro bloco da aula na rede, e no fim da ordem da aula.
- **Janela do bloco (Margem):** só título, tempo em aula e aula; sem descrição, objetivos, anexos, pessoas, módulo nem local.
- Nada mais foi alterado; testes de horas e etapas repetidos sem diferença. Vale nas duas versões (com e sem servidor); `api.php` não mudou.

## 4.21 · Margem escondida de quem não está logado

- Quem abre o plano sem login (visualização pública) não vê os blocos Margem na rede. Quem está logado vê normalmente.
- As somas de horas e a aba Aulas não mudam para ninguém: a margem continua contando no tempo em aula.

## 4.22 · Privacidade da presença e documentação de dados e API

- **Aviso de privacidade:** passa a citar a presença (o que é guardado, para quem aparece, quanto tempo dura e como optar por não aparecer).
- **Novo guia `docs/DADOS-E-API.md`:** formato do plano (JSON: `info`, blocos, ligações), tabelas do banco, protocolo do servidor (CSRF, sessão, conflito de versões, códigos de erro) e a lista das 61 ações com método, quem pode chamar, parâmetros e o que fazem.
- **Painel de soberania digital:** "Documentação técnica" sobe de 50% para 80%.
- Nenhuma funcionalidade alterada.

## 4.23 · Zoom da rede não desloca mais a tela

- **Causa:** a rede é ampliada por `transform: scale`, e a área de rolagem não acompanhava o tamanho ampliado. Com zoom alto a rolagem acabava antes do ponto sob o cursor, e a tela "pulava".
- **Correção:** um bloco invisível (`#wsz`, função `szSync`) tem sempre o tamanho ampliado, e a rolagem passa a alcançar todo o plano. O ponto sob o cursor fica parado ao dar zoom (medido de 65% a 250%).
- **Ao afastar muito (abaixo de ~50%)** num plano pequeno, o ponto ainda pode se mover um pouco, porque não dá para rolar além da borda esquerda/superior.

## 4.24 · Etapas na aba Aulas abrem o cartão e levam à rede

- **Aba Aulas:** o nome de cada etapa (e das variações) dentro de um bloco composto agora é um botão, como nos outros blocos: abre o cartão de leitura do bloco.
- **Cartão do bloco (qualquer bloco):** novo botão "ver na rede" (mira, ao lado do lápis): fecha o cartão, abre a rede, centraliza o bloco, o pisca e o deixa selecionado.

## 4.25 · Texto do cabeçalho da aula

- Na aba Aulas, o aviso "(sem intervalos)" ao lado das horas/aula passou a "(não contabiliza intervalo do cálculo de h/a)".

## 4.26 · Separadores no cabeçalho da aula

- Na aba Aulas, o cabeçalho de cada aula ganhou barras verticais entre os grupos: **aula e data | horário de início e fim | h/a (com a nota de que o intervalo não entra na conta)**.

## 4.27 · "Oficina" some de vez: fica só "Laboratório de criação"

- **Causa:** o plano do espaço comum criado como "Oficina" guardava esse nome no rótulo da lista; o rótulo só mudava quando o plano era aberto e salvo de novo, e a lista não o reconhecia como o Laboratório, mostrando-o como plano comum com o nome antigo.
- **Servidor (`api.php`):** uma migração, que roda uma vez por instalação (marca `mig_lab` em `cfg`), troca "Oficina" por "Laboratório de criação" no nome, apelido e rótulo dos planos do espaço comum. Blocos trazidos de uma instalação parceira passam a indicar "Laboratório de criação" como origem.
- **Navegador:** a lista de planos também reconhece o rótulo antigo, por segurança.
- Atualização: enviar `index.html` **e** `api.php`.

## 4.28 · Aviso de h/a vira "?" com popup

- No cabeçalho da aula (aba Aulas), o texto "(não contabiliza intervalo do cálculo de h/a)" foi trocado por um botão **?** que abre o mesmo popup de ajuda do "Intervalo fixo", com a explicação do cálculo.

## 4.29 · h/a do cabeçalho da aula soma só os blocos

- **Antes:** o h/a do cabeçalho de cada aula era a *capacidade* (duração menos intervalos, dividida pela hora/aula). Ao tirar um intervalo, o número subia, mesmo com tempo ainda por preencher.
- **Agora:** o h/a soma apenas o tempo dos blocos planejados na aula (a margem entra). Intervalos e tempo livre não contam, e tirar ou pôr um intervalo não muda o número. O que falta continua em "Sobram X min".
- O popup "?" foi reescrito para explicar essa regra. Os totais da disciplina não mudaram.

## 4.30 · Resumo: descrições recolhíveis

- Na aba Resumo, cada bloco listado nos módulos mostra título e dados em uma linha, e a **descrição** fica recolhida (clique em "descrição" para abrir). Blocos sem descrição não mostram nada.
- O que foi aberto continua aberto quando o resumo se redesenha (ao editar, por exemplo).

## 4.31 · Totais iguais às aulas nos blocos compostos

- **Problema:** o tempo digitado de uma etapa dentro de uma aula (campo "h min" da etapa na aba Aulas) podia ficar diferente da duração da própria etapa. O cabeçalho do composto e os totais da disciplina somavam a duração da etapa; a aula mostrava o tempo digitado. Resultado: aulas fechadas em 150 h/a e resumo em 150,8 h/a.
- **Correção:** quando uma etapa tem tempo digitado em todas as aulas em que aparece, esse tempo passa a ser a duração dela (e o cabeçalho, a soma das etapas). Vale para etapas de uma aula e de várias aulas. Roda a cada desenho da rede, então planos antigos se corrigem ao abrir.
- Testado com os dois casos reais (etapa de 1 h com 1 h 10 digitada; etapa de 2 h com 1 h digitada) e com as regressões de etapas.

## 4.32 · Distinções nas visualizações e modo escuro

- **Distinções:** fora da edição, `#palavra` e `#{várias palavras}` aparecem sem o `#` e sem chaves, em itálico. Se o plano tem o bloco Distinção correspondente na rede, o termo vira link e leva até esse bloco (a janela de leitura fecha e a rede centraliza nele). Sem o bloco, fica só em itálico, sem link. Vale para a rede, a janela de leitura do bloco, aulas, agenda, biblioteca, resumo, plano de ensino e vistas da rede. Na edição o texto continua com `#`. Dentro de botões (por exemplo o título do bloco na aba Aulas) fica em itálico, sem link. Os filtros por distinção da biblioteca e os botões de inserir continuam com `#`.
- **Atenção:** clicar na distinção no texto da rede não destaca mais os blocos que a usam (antes fazia isso); agora leva ao bloco da distinção.
- **Modo escuro:** revisão com medição de contraste em todas as abas e janelas. Corrigidos botões selecionados com texto branco sobre fundo claro (visibilidade, edição, filtros, abas), o botão "trocar a senha" do aviso, o texto de marca-texto, etiquetas de etapas, caixa do logo e contagens da biblioteca. Nova variável `--on` (cor do texto sobre fundo de destaque).

## 4.33 · Cartão do bloco Distinção

- No cartão de leitura (e no roteiro em PDF) do bloco Distinção não aparecem mais tempo em aula, local nem os demais dados de planejamento. O título "roteiro" passa a "definição". O título do cartão sai sem o `#`.

## 4.34 · Distinções em títulos de blocos

- Distinções (`#palavra`, `#{várias palavras}`) em **títulos** de blocos são reconhecidas e contadas como nas descrições, e aparecem em itálico (com link, quando há o bloco Distinção) na rede, no cartão, em aulas, resumo, plano de ensino, biblioteca, no painel do bloco selecionado, nas verificações e em "trazer blocos". Na edição do título, os botões "distinções do plano" inserem o termo no campo em foco.
- Nas vistas desenhadas em SVG (linha do tempo, apresentação, grupos) o termo aparece sem `#` e sem chaves, sem link.
- O bloco Distinção não vira link para si mesmo (no título dele, em itálico apenas).

## 4.35 · Avaliação do semestre (só na versão do servidor)

- **Formulário único da turma, por plano (disciplina e semestre).** A equipe escolhe quais atividades entram (checkbox por tipo de bloco e por item; bloco composto vale por uma atividade; margem, intervalos, blocos fantasma e etapas soltas nunca entram) e abre o formulário. Cada item tem aprendizado (1 a 5), carga de trabalho (leve, adequada, pesada) e comentário opcional.
- **Estudantes sem conta e anônimos.** O ícone do formulário aparece no menu superior para quem não entrou enquanto ele estiver aberto, e some quando for fechado (o link `?p=ID&aval=1` e o QR code, gerado no próprio navegador, também deixam de aceitar respostas). Uma resposta por aparelho: reenviar substitui a anterior. O servidor guarda só um código aleatório do aparelho, sem nome, e-mail nem IP. A disciplina precisa estar "aberta a todos".
- **Professores e administração** veem um ícone discreto no menu (sempre) que abre o painel: formulário (itens, texto de abertura, slider de peso, abrir e fechar, link e QR), respostas (tabela com qualquer número de respostas, filtros por situação, análise por tópico, respostas individuais que podem ser apagadas) e decisão por bloco.
- **Decisão por bloco, três saídas:** incorporar ao registro após a aula (escolher números e comentários, editar o texto, acrescentar como nova seção ou juntar à seção da visão dos estudantes que já existe), guardar para decidir depois, ou não incorporar. A situação de cada item (pendente, guardado, incorporado, não usado) fica na tabela; ações em lote para vários itens.
- **Nota do professor e peso.** Cada bloco ganha a nota do professor (1 a 5) no registro. O slider de peso (padrão do semestre, ajustável em cada decisão) define quanto a percepção dos estudantes pesa no **indicador combinado**; as duas notas aparecem sempre separadas, e com 0% a visão dos estudantes fica só como texto.
- **No bloco:** campos novos `np` (nota do professor) e `ev` (visões dos estudantes incorporadas, com semestre, n, média, carga, texto e peso), separados de `rv`, que continua igual. Aparecem na edição completa (seção do registro) e no painel lateral. Viajam com o bloco entre planos; não saem na visão pública nem na rede entre instalações.
- **Servidor:** tabelas `aval` (configuração, itens, peso, decisões) e `aval_r` (respostas); ações `aval_state`, `aval_form`, `aval_send` (públicas), `aval_get`, `aval_cfg`, `aval_dec`, `aval_rdel` (equipe do plano e administração). Aviso de privacidade atualizado.
- **Testado:** fluxo completo com três respostas de aparelhos diferentes, reenvio, incorporação com nota e peso, persistência no servidor, visão pública sem `ev`/`np`/respostas, fechamento (ícone some e envio recusado), permissões (anônimo 401/403, plano travado 403), QR decodificado por leitor de QR, disciplina "só com login" e regressões de horas e etapas.

## 4.36 (18/12/2026) — marca de Spencer-Brown e vista "distinções"

- As distinções (`#palavra`, `#{várias palavras}`) agora aparecem nas visualizações com a marca de distinção de Spencer-Brown: um traço em cima e um gancho à direita, na cor do texto (não prejudica a leitura em blocos coloridos nem no modo escuro). Continuam em itálico e viram link quando existe o bloco Distinção.
- Nova vista da rede **distinções**, entre "linha do tempo" e "linhagem": distinções à esquerda (ordenadas por uso, com a marca desenhada), blocos que as usam à direita. Clicar numa distinção destaca seus blocos; clicar de novo solta; clicar num bloco abre o cartão.
- Não muda o `api.php`: basta enviar o `index.html`.

## 4.37 (18/12/2026) — "não considerar" e apagar respostas do formulário

- Na avaliação do semestre, cada resposta individual ganhou o botão **não considerar** (e **considerar**, para desfazer). A resposta ignorada fica riscada e some das médias, tabelas, análise por tópico e indicador; o contador mostra "N respostas (M ignoradas)". Serve para testes.
- **Apagar** (já existia) continua para envios por engano; agora a lista de respostas individuais fica aberta depois de cada ação.
- Servidor: nova coluna `ign` em `aval_r` (criada sozinha) e ação `aval_rign`. **Envie `index.html` e `api.php`.**

## 4.38 (26/12/2026) — linha do tempo mais legível

Só a vista **linha do tempo** da rede mudou; as outras vistas e os dados do plano ficam como estavam.

- **Blocos viram barras** que ocupam as aulas em que acontecem (um bloco de 2 aulas ocupa 2 colunas), com o título escrito dentro, em até duas linhas. Antes eram bolinhas com o texto miúdo ao lado. O texto troca de cor (claro ou escuro) conforme a cor da barra.
- **Datas e meses**: cada coluna mostra o número da aula e a data do calendário (dd/mm); uma faixa por cima marca os meses. Os números se repetem embaixo para não se perder ao rolar.
- **Faixas por módulo** com fundo alternado e uma barra na cor do módulo; as barras de blocos não se sobrepõem.
- **Carga em aula por aula**: gráfico de barras embaixo, com uma linha tracejada na capacidade da aula (horas/aula × tamanho da hora/aula). A barra fica vermelha quando passa da capacidade.
- **Hoje**: linha tracejada vermelha na data atual, quando ela cai dentro do calendário.
- **Setas** das relações saem da ponta de uma barra e chegam na outra; quando as barras se sobrepõem na horizontal, a seta vai por cima ou por baixo.
- **Escala** nos ajustes da vista: "legível" (padrão, abre no início do semestre com texto de tamanho confortável; arraste ou use a roda para andar) e "ver tudo" (cabe o semestre inteiro na tela).
- Não muda o `api.php`: basta enviar o `index.html`.

## 4.39 (26/12/2026) — data de entrega nas atividades

- Cada atividade ganhou o campo opcional **Data de entrega** (em "quando e onde" do bloco). A data é livre: vale para atividades sem tempo em aula e para datas depois do fim das aulas ou da duração da atividade.
- **Cronograma do plano de ensino**: a entrega aparece em **negrito** ("Entrega: título"). Se a data é de uma aula, entra na linha dessa aula; se cai em outro dia, ganha uma linha própria na ordem das datas, com leve destaque.
- **Agenda** (mês e lista): chip em negrito com contorno "entrega: título", também em dias sem aula.
- **Arquivo .ics** (assinatura de calendário): cada entrega vira um evento de dia inteiro "Entrega · título".
- Cartões dos blocos e janela do bloco mostram "Entrega: dd/mm/aaaa". O campo é guardado como `ent` (texto AAAA-MM-DD) no bloco; o `api.php` não muda, basta enviar o `index.html`.

## 4.40 (26/12/2026) — linha do tempo: barras só para o que dura, pontos para o que é pontual

Ajuste da 4.38 na vista **linha do tempo**:

- Blocos com **mais de uma aula** viram uma **barra colorida** que percorre da primeira à última aula, com a ponta arredondada e um ponto claro em cada aula em que o bloco de fato acontece (útil quando as aulas não são seguidas). O título fica à direita da barra.
- Blocos com **uma aula** (ou sem aula) voltam a ser um **ponto** colorido na coluna da aula, com o título ao lado.
- As setas das relações saem e chegam nas pontas das barras ou nos pontos; o destaque ao clicar acompanha a forma (anel redondo no ponto, anel em pílula na barra).
- Datas, meses, carga por aula, "hoje" e a escala "legível / ver tudo" da 4.38 continuam iguais. Não muda o `api.php`.

## 4.41 (26/12/2026) — ver como estudante, sem sair da conta

- Quem está logado ganhou um botão de **olho** no menu superior (ao lado de "minha conta"): **Ver como estudante**. Ele abre **uma nova aba** com a disciplina exatamente como uma pessoa não logada a vê: só a versão pública, sem o que é privado (registro, avaliação dos estudantes, notas), sem editar e com o ícone do formulário só quando ele estiver aberto. A conta continua logada na aba original.
- A nova aba mostra uma faixa na base ("Visão do estudante") com o botão **fechar esta aba**. O endereço é o da disciplina com `&est=1`, e esse endereço serve também para testar como estudante em qualquer navegador.
- Servidor: a ação `public` aceita `est=1` e, nesse caso, devolve sempre a versão pública mesmo com sessão ativa. **Envie `index.html` e `api.php`.**

## 4.42 (26/12/2026) — menu superior compacto

- O menu superior estourava e o botão "+" caía para a segunda linha, ficando sobre a paleta de ferramentas da rede. Agora o texto do menu é menor (13,5 px), com menos espaço entre os botões, e o título da disciplina fica numa linha só, com reticências quando não cabe.
- Os rótulos "montar", "ver" e "entregar" só aparecem em telas bem largas (a partir de 1820 px de largura); entre 1480 e 1819 px somem para dar lugar ao título.
- Em larguras de 1280 px ou mais o menu cabe em uma linha. Abaixo disso os botões passam para uma segunda linha, sem sobrepor a rede. Só CSS, `api.php` não muda.

## 4.43 · 29/12/2026 · Soberania digital: busca protegida e formatos abertos

- **Busca de referências pelo servidor.** Nova ação `refproxy` no `api.php`: o ISBN/DOI deixa de ser consultado direto do navegador. Exige login, aceita só https e só 5 serviços (api.crossref.org, doi.org, brasilapi.com.br, openlibrary.org, www.googleapis.com), tem tempo limite de 8 s, tamanho máximo da resposta e limite de 120 consultas por 10 minutos por sessão. Sem servidor (versão sem login) a busca continua direta.
- **Referências em BibTeX e RIS**: botões "Baixar BibTeX" e "Baixar RIS" na aba de referências (Zotero, Mendeley, EndNote, LaTeX).
- **Plano de ensino em ODT**: botão "Baixar em ODT" ao lado de imprimir (abre no LibreOffice, Word e Google Docs). Gerado no navegador, sem biblioteca externa.
- Painel de soberania: busca protegida 0% → 100%; formatos 55% → 85% (falta importar BibTeX/RIS).
- Atualizar: enviar `index.html` **e** `api.php`.

## 4.44 · 29/12/2026 · Plano de ensino em folha branca no modo escuro

- A aba **Plano de ensino** passa a aparecer sempre como folha branca (texto escuro, tabelas claras), também com o modo escuro do celular ou do navegador. Resolve logos com fundo branco ou transparente escuro, que ficavam ruins sobre o fundo preto.
- Só CSS; nenhuma mudança no `api.php` (enviar apenas o `index.html`).

## 4.45 · 29/12/2026 · Barra "Visão do estudante" legível no modo escuro

- A barra inferior da visão do estudante usava uma cor que ficava clara no modo escuro, com texto branco invisível. Agora tem fundo preto fixo e texto branco, nos dois modos.
- Em telas pequenas, o texto quebra em linhas, o título fica em destaque e o botão "fechar esta aba" fica compacto, ao lado do texto, respeitando a área segura do celular.
- Só CSS; enviar apenas o `index.html`. A versão sem servidor não tem essa barra (só mudou o número da versão).
