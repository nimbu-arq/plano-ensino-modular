# Funcionalidades principais e versões em que entraram

Plano de ensino modular, por Erica Mattos e Diego Fagundes. Este quadro resume o que a ferramenta faz e em que versão cada recurso apareceu. O detalhe de cada mudança está em [`HISTORICO.md`](HISTORICO.md).

Como ler: **base** quer dizer que o recurso já existia quando o histórico por versão começou (antes da 2.44). O histórico traz cada mudança com número a partir da 2.44; o que veio antes está descrito nele sem número próprio.

Versão atual: **4.45** (29/12/2026). "S" marca recursos que só existem na versão com servidor (PHP/SQLite). A versão sem servidor (um arquivo HTML) tem o resto.

## 1. Montar a disciplina

| Recurso | Versão |
|---|---|
| Rede de blocos (atividades, módulos, conexões), zoom, vistas da rede | base; zoom pela roda do mouse 2.47 |
| Tipos de bloco: aula expositiva (drops e aula longa), leitura, prática, orientação, visita, discussão, evento, sintegração, caixa preta, referência, comentário, mídia | base; caixa preta nas pilhas 2.54; sintegração nas pilhas 2.55 |
| Objetivos, etiquetas e registro após a aula | base |
| Entradas e saídas dos blocos; gerações e linhagem | base |
| Blocos compostos por justaposição (etapas e variações, pilhas) | 2.50 |
| Etapas com aulas, datas e horários próprios | 2.56 |
| Horas do cabeçalho de uma pilha na agenda | 2.61 |
| Bloco síntese lista etapas e soma pontos | 3.3 |
| Distinções (`#palavra`) e bloco Distinção | 2.80 |
| Distinções com várias palavras (`#{expressão}`), botão # e variações ("também aparece como") | 4.4 |
| Ligações de atividades com referências e mídias; lâmpada vivo/fantasma | 2.85 |
| Mídias na rede e ligar desenhos aos blocos | base |
| Arrastar arquivos para a rede, anexos e mídias; arquivos até 200 MB (S) | 3.4 |
| Soltar arquivos num bloco de mídia, que vai incorporando | 3.5 |
| Edição de bloco no celular em coluna única | 2.46 |
| Texto com negrito, itálico, listas e link | base |
| Sublinhado, sobrescrito, subscrito, destaque, recuo de parágrafo e janela de link (texto + endereço) | 3.9 |
| Descrição de várias linhas sem numeração automática | 3.9 |

## 2. Aulas, agenda e calendário

| Recurso | Versão |
|---|---|
| Aba Aulas: ordem, minutos por atividade, intervalos | base |
| Intervalo fixo nas aulas (por horário ou depois de um tempo) | base |
| Aba Aulas em leitura mostra o resumo de horários | 2.72 |
| Agenda por mês e lista, com feriados e recessos | base |
| Agenda no calendário: baixar `.ics` e assinar por link (assinatura em S) | 2.94 |
| Turno do curso (matutino, diurno, noturno, integral) | 2.97 e 2.98 |
| Roteiro da aula em PDF (guia Aulas) | 4.0 |
| Aba Aulas legível no celular com blocos compostos | 4.1 |

## 3. Plano de ensino, resumo e impressão

| Recurso | Versão |
|---|---|
| Plano de ensino no formato tradicional (identificação, ementa, objetivos, conteúdo, metodologia, cronograma, avaliação, bibliografia) | base |
| Escolher quais seções entram no documento | 2.62 |
| Resumo com horas, pontos, tipos e módulos | base |
| Classificação da disciplina (prática, teórica, teórico-prática) | base |
| Roteiros de todas as atividades para impressão | base |
| PDF do bloco individual (botão de impressora na visualização) | 4.0 |
| PDF dos roteiros redesenhado: cabeçalho com o logo da instituição, rodapé com número de página, sem página em branco com bloco composto | 4.5 |
| Licença do plano no rodapé do documento | 2.79 |
| Atividade composta com soma das etapas na tabela de avaliação | 3.3 |

## 4. Referências e bibliografia

| Recurso | Versão |
|---|---|
| Referências em ABNT, tipos de fonte, classes de bibliografia | base |
| Base comum de referências (S) | base |
| Referência fora do plano de ensino | 2.45 |
| Busca por ISBN ou DOI | 2.71 |

## 5. Vários planos e biblioteca

| Recurso | Versão |
|---|---|
| Vários planos (disciplinas e semestres), duplicar para o próximo semestre | base |
| Exportar o plano como pasta de arquivos markdown (zip, para Obsidian), com um arquivo por atividade | 4.3 |
| Biblioteca: trazer blocos de outro plano | base |
| Planos agrupados por semestre (atual, em planejamento, anteriores) | 2.68 |
| QR code de cada plano, com tela cheia e cartão para baixar | 2.67 |
| Laboratório de criação (antes "Oficina"): espaço comum para criar e testar blocos | 2.57 e 2.58; novo nome na 4.5 |
| Biblioteca em três níveis (este plano, esta instalação, rede) e filtros | 2.82 |
| Coleções de blocos | 2.91 e 2.92 |
| Pacotes de blocos (`.json`) para exportar e importar | 2.81 |
| Ver o que mudou num bloco trazido (comparação lado a lado) | 2.86 |

## 6. Contas, acesso e administração (S)

| Recurso | Versão |
|---|---|
| Login, modo de leitura sem login, plano compartilhado com conferência do servidor | base |
| Conta, senha, filiações e recuperação pelo administrador | base; várias filiações 2.69 |
| Administração de usuários | base |
| Lixeira e histórico de versões de cada plano | base |
| Criação de contas pela tela de entrada (opcional) | 2.65 |
| Conta `admin` fixa (não se exclui nem perde a administração) | 2.66 |
| Visibilidade da disciplina: aberta a todos ou só com login | 2.75 |
| Cópias de segurança (manual e diária automática), restauração | 2.90 |
| Correções de acesso e sessões separadas por instalação | 2.95 |
| Senha inicial `adminplano` | 2.96 |
| Administração e rede de colaboração em abas próprias | 3.0 |
| Professores com conta, "minhas disciplinas", aviso a quem não é da disciplina, admin que também leciona | 3.7 |
| E-mail de contato de cada professor (opcional, independente da conta), no plano de ensino e nos roteiros em PDF | 4.7 |
| Escolher o professor numa lista das contas, sem digitar | 4.2 |
| Quem pode editar cada disciplina: todas as contas, só professores ou travada | 3.8 |

| Baixar meus dados: perfil e todos os planos de que a pessoa participa (JSON completo e pasta markdown), com os arquivos anexados | 4.5 |
| Pacote completo para migrar de servidor (banco e arquivos enviados) e restauração que ajusta os links ao novo endereço | 4.5 |
| Ajustar links dos arquivos depois de mudar de pasta ou de endereço | 4.8 |
| Nome da instalação definido pela administração, usado como título da aba do navegador | 4.9 |
| Agenda mostra, em bloco composto, só as horas das etapas de cada aula | 4.10 |
| Cabeçalho do bloco composto: tempo e aulas bloqueados, vindos das etapas | 4.11 |
| Corrigido: aulas de uma etapa editada pelo próprio bloco chegam ao cabeçalho | 4.12 |
| Rateio exato de minutos entre aulas; etapas não somem mais ao atualizar com outra aba aberta | 4.13 |
| Duração da etapa é manual; na aba Aulas o cabeçalho mostra só a soma das etapas | 4.14 |
| Duração das etapas em horas e minutos | 4.15 |
| Removido "Distribuir pelas aulas" do cabeçalho | 4.16 |
| Tempo por aula digitado no bloco da etapa chega à aba Aulas | 4.17 |
| Código com mapa e seções numeradas; guias ARQUITETURA, RECEITAS, TESTES e DICIONARIO-CODIGO | 4.18 |
| Presença: iniciais de quem está no plano, marca "editando" no bloco, aviso na janela do bloco, opção de não aparecer, coluna na administração (S) | 4.19 |
| Novo bloco Margem (uma aula, só tempo em aula; botão na aba Aulas; fora do plano de ensino) | 4.20 |
| Blocos Margem escondidos na rede para visitantes sem login | 4.21 |
| Aviso de privacidade cita a presença; guia DADOS-E-API; documentação técnica a 80% no painel de soberania | 4.22 |
| Zoom com o mouse mantém o ponto sob o cursor (rolagem acompanha o zoom) | 4.23 |
| Etapas clicáveis na aba Aulas; botão "ver na rede" no cartão do bloco | 4.24 |
| Aviso do cabeçalho da aula: "não contabiliza intervalo do cálculo de h/a" | 4.25 |
| Separadores verticais no cabeçalho da aula (aula e data / horário / h/a) | 4.26 |
| "Oficina" renomeada de vez para "Laboratório de criação" (migração no servidor) | 4.27 |
| Aviso de h/a no cabeçalho da aula virou botão "?" com popup | 4.28 |
| h/a do cabeçalho da aula soma só os blocos (não varia com o intervalo) | 4.29 |
| Resumo: descrições dos blocos recolhidas | 4.30 |
| Blocos compostos: tempo digitado nas aulas passa a ser a duração da etapa (totais batem com as aulas) | 4.31 |
| Distinções nas visualizações em itálico, sem #, com link para o bloco; revisão do modo escuro | 4.32 |
| Cartão da Distinção sem tempo e local; "Definição" no lugar de "Roteiro" | 4.33 |
| Distinções em títulos de blocos em todas as visualizações | 4.34 |
| Avaliação do semestre: formulário da turma (QR e ícone no menu), respostas só para a equipe, decisão por bloco, nota do professor e peso | 4.35 |
| Vista "distinções" na rede e marca de Spencer-Brown (traço + gancho na cor do texto) nas distinções | 4.36 |
| Respostas do formulário: "não considerar" (para testes) e apagar | 4.37 |
| Linha do tempo em barras por aula, com datas, meses, carga por aula, "hoje" e escala legível / ver tudo | 4.38 |
| Data de entrega nas atividades (negrito no cronograma, na agenda e no .ics) | 4.39 |
| Linha do tempo: barras para blocos com mais de uma aula e pontos para os de uma aula | 4.40 |
| "Ver como estudante": nova aba com a visão pública, sem sair da conta | 4.41 |
| Menu superior compacto (texto menor, uma linha em telas de 1280 px ou mais) | 4.42 |

| Busca de referências pelo servidor; exportar referências em BibTeX/RIS; baixar plano em ODT | 4.43 |
| Plano de ensino em folha branca também no modo escuro | 4.44 |
| Barra da visão do estudante legível no modo escuro e em telas pequenas | 4.45 |
## 7. Rede de colaboração entre instalações (S)

| Recurso | Versão |
|---|---|
| Compartilhar blocos entre instalações (feed público, pacotes, trazer com origem) | 2.81 |
| Diagnóstico da rede | 2.85 |
| Seguir com pedido e aceite, chave secreta, bloquear e excluir seguidoras | 2.99 |
| Compartilhar um bloco é decisão de quem edita, dentro do que a instalação permite | 3.1 |

## 8. Soberania, licenças e código aberto

| Recurso | Versão |
|---|---|
| Fonte local (sem Google Fonts), visão pública enxuta, aviso de privacidade | 2.77 |
| Aba "soberania digital" em minha conta | 2.76 |
| Licenças: código AGPL-3.0-or-later, guia CC BY-SA 4.0, fonte OFL | 2.77 e 2.90 |
| Código em github.com/nimbu-arq/plano-ensino-modular | 2.93 |
| Painel de configuração, `config.js` e guias para editar sem programar | 2.89 |
| Instruções ilustradas dentro da ferramenta e créditos | 2.69 e 2.70 |

## 9. Linguagem e interface

| Recurso | Versão |
|---|---|
| Convenções de linguagem e interface | 2.44 |
| Abas em grupos (montar, ver, entregar) e cartões da rede mais legíveis | 2.49 |
| Menus e botões da conta reorganizados | 3.0 |

## Correções importantes

| Problema | Corrigido em |
|---|---|
| Encaixe depois de desfazer | 2.53 |
| Linha cinza sobre o menu | 2.84 |
| Entrar com a senha inicial | 2.95 |
| Abas objetivos, registro, anexos e pessoas do bloco não abriam | 3.2 |
| Janela de edição de bloco não abria nem salvava | 3.6 |
| Guia Aulas passando da largura no celular | 4.1 |
