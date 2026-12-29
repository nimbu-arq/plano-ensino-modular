# Como testar uma mudança antes de enviar

Regra de ouro: **teste no seu computador, com uma cópia, antes de enviar ao servidor.** Os passos 1 a 3 servem para qualquer mudança. O passo 4 é uma lista para conferir à mão.

## 1. Conferir se o JavaScript ainda é válido (30 segundos)

Um erro de digitação (uma vírgula, uma aspa) deixa a tela em branco. Esta conferência acusa o erro antes de abrir o navegador. Precisa do Node.js instalado (nodejs.org). No terminal, na pasta do arquivo:

```
node -e "const fs=require('fs');const h=fs.readFileSync('index.html','utf8');[...h.matchAll(/<script>([\s\S]*?)<\/script>/g)].forEach((x,i)=>{try{new Function(x[1]);console.log('script',i,'ok')}catch(e){console.log('script',i,'ERRO:',e.message)}})"
```

Resposta esperada: `script 0 ok` (e `script 1 ok`, `script 2 ok`…). Se aparecer `ERRO`, a mensagem diz o tipo do erro. Procure perto do que você mexeu.

Para o `api.php`, se tiver PHP no computador: `php -l api.php` deve responder `No syntax errors detected`.

## 2. Abrir a versão sem servidor

Dê dois cliques em `plano-ensino-modular.html` (pasta `sem-servidor`). Ela funciona sem instalar nada e guarda os dados no navegador. Use o botão de console do navegador (F12) para ver erros em vermelho.

## 3. Abrir a versão com servidor no seu computador

Precisa do PHP (php.net). Copie `index.html` e `api.php` para uma pasta de teste (nunca o seu banco de produção) e rode:

```
php -S 127.0.0.1:8000
```

Abra `http://127.0.0.1:8000/index.html`. Na primeira chamada o sistema cria a conta `admin` com a senha inicial descrita no `README.md`. Troque a senha ao entrar. Crie contas de teste só nessa pasta.

## 4. Lista de conferência

Marque o que a sua mudança pode ter afetado. Para mudanças em horas, faça sempre a parte **B**.

**A. Geral (2 minutos)**
- [ ] A página abre sem mensagem vermelha no console (F12).
- [ ] Criar um bloco, editar, salvar, recarregar a página: o bloco continua lá.
- [ ] Ligar dois blocos com uma seta.
- [ ] Trocar de aba (rede, aulas, disciplina, agenda, plano de ensino, resumo).
- [ ] Desfazer (Ctrl+Z) volta a última mudança.

**B. Horas e aulas (quando mexer em tempo, aulas ou blocos compostos)**
- [ ] Bloco comum de 1 h 40 em 3 aulas: na aba Aulas aparecem 34 + 33 + 33 min (soma 100).
- [ ] Bloco composto com 3 etapas (2 h, 1 h, 1 h 30), cada uma em uma aula:
  - o cabeçalho mostra 4 h 30 e os campos de tempo e de aulas dele estão bloqueados;
  - mude o tempo de uma etapa: o cabeçalho acompanha na hora;
  - na aba Aulas, o cabeçalho mostra "soma das etapas" e cada etapa tem horas e minutos.
- [ ] Etapa em duas aulas, com tempos diferentes por aula (ex.: 3 h 20 e 2 h 20): a aba Aulas mostra os mesmos valores.
- [ ] Trocar de aba (Aulas, Disciplina) e voltar à rede: as etapas continuam coladas ao cabeçalho.

**C. Impressão (quando mexer em PDF ou CSS de impressão)**
- [ ] Aba Aulas, botão "Roteiro em PDF": abre a impressão com cabeçalho, logo (se houver) e "página X de Y".
- [ ] Um bloco composto longo não deixa a primeira página em branco.

**D2. Avaliação do semestre (quando mexer nela)**
- [ ] Logado, o ícone discreto do menu abre o painel; escolher itens, salvar, abrir: aparecem o link e o QR code (leia o QR com o celular).
- [ ] Sem login (janela anônima): o ícone aparece enquanto está aberto, o formulário lista os itens, o envio funciona e reenviar substitui.
- [ ] Respostas: a tabela mostra qualquer n; decidir "incorporar" cria a seção "Visão dos estudantes" no bloco (edição completa) e o indicador combinado usa o peso.
- [ ] Fechar o formulário: o ícone some para quem não entrou e o envio é recusado.
- [ ] Sem login, a leitura pública do plano não traz `ev`, `np` nem respostas.

**C2. Vistas da rede (4.36 e 4.38)**
- [ ] Rede → "linha do tempo": datas e meses no alto e a carga por aula embaixo.
- [ ] Bloco com 1 aula aparece como ponto; bloco com mais de 1 aula, como barra do primeiro ao último dia, com ponto em cada aula usada.
- [ ] Clicar num ponto ou numa barra abre o cartão; as setas ligam as pontas.
- [ ] Ajustes da vista → Escala: "ver tudo" cabe o semestre inteiro, "legível" volta ao início com texto maior.
- [ ] Uma aula com mais horas que a capacidade fica com a barra de carga vermelha.
- [ ] Rede → "distinções": cada `#palavra` aparece com a marca de Spencer-Brown; clicar nela destaca os blocos que a usam.
- [ ] Nos textos (aulas, resumo, plano, cartões) as distinções aparecem em itálico, com traço em cima e gancho à direita; no modo escuro e na impressão continuam legíveis.
- [ ] Avaliação do semestre → respostas individuais: "não considerar" tira a resposta das médias e "considerar" devolve; "apagar" remove.

**C3. Data de entrega (4.39)**
- [ ] Na janela do bloco, "Data de entrega" salva e, ao apagar a data, o campo fica vazio.
- [ ] Plano de ensino → cronograma: entrega numa data de aula aparece em negrito na linha da aula; em outro dia, em linha própria.
- [ ] Uma atividade sem aula e com entrega aparece no cronograma e na agenda (mês e lista).
- [ ] O .ics traz um evento "Entrega · título" por entrega.

**C4. Ver como estudante (4.41)**
- [ ] Logado, o botão de olho abre uma nova aba com a faixa "Visão do estudante"; não há botões de editar, entrar nem conta.
- [ ] O registro, as notas e as respostas do formulário não aparecem nessa aba.
- [ ] A aba original continua logada; "fechar esta aba" fecha a visão.

**C5. Menu superior (4.42)**
- [ ] Em telas de 1280 px ou mais o menu cabe em uma linha, sem o "+" cair para baixo; o título aparece com reticências se for longo.
- [ ] Em telas menores o menu passa para duas linhas sem cobrir a rede nem a paleta de ferramentas.

**C6. Formatos e busca (4.43)**
- Logado, buscar um ISBN e um DOI na referência: os campos são preenchidos (a consulta passa pelo servidor).
- Na aba de referências, "Baixar BibTeX" e "Baixar RIS" geram arquivos que o Zotero importa.
- Na aba do plano de ensino, "Baixar em ODT" gera arquivo que abre no LibreOffice com títulos, tabelas e bibliografia.
- `refproxy` com host fora da lista devolve erro 400; sem login, 403/401.

**D. Servidor (quando mexer no `api.php`)**
- [ ] `php -l api.php` sem erros.
- [ ] Entrar, criar plano, salvar, recarregar.
- [ ] Administração: aba Cópias gera uma cópia e o pacote completo baixa.
- [ ] Um usuário comum **não** consegue abrir telas de administração.

## 5. Se um teste falhar

1. Volte à cópia do arquivo e reaplique a mudança em passos menores.
2. Veja o primeiro erro vermelho do console (F12): ele dá o arquivo e a linha.
3. Procure a função citada no `index.html` (pesquise o nome). As seções numeradas e o `DICIONARIO-CODIGO.md` ajudam a achar a parte.

## 6. Testes automáticos (opcional, para quem programa)

Com Node e a biblioteca Playwright (`npm i playwright`), dá para abrir a página, criar blocos e ler valores sem clicar. Um exemplo de roteiro: abrir `http://127.0.0.1:8000/index.html`, criar um plano via `window.__api('save', {...})` e abrir `?p=<id>`. O `window.__api(ação, dados)` conversa com o servidor; use-o para montar planos de teste. Planos de teste ficam só na pasta de testes.
