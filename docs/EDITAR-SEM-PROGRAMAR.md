# Editar sem programar

Receitas para ajustar o Plano de ensino modular sem precisar entender o código. Cada receita diz **qual arquivo abrir**, **o que mudar** e **como conferir**.

## Antes de começar

- **Use um editor de texto simples:** Bloco de Notas (Windows), TextEdit em modo texto (Mac) ou, melhor, o [VS Code](https://code.visualstudio.com/), que colore o código e mostra erros. Nunca use Word ou Google Docs: eles estragam o arquivo.
- **Guarde uma cópia** do arquivo antes de mexer. Se algo der errado, é só voltar a cópia.
- **Regras de ouro:**
  - mude só o que está entre aspas (`"..."`) ou os números;
  - não apague vírgulas, dois-pontos, chaves `{ }` nem colchetes `[ ]`;
  - cores sempre no formato `"#rrggbb"`. Um seletor de cores na internet dá o código, por exemplo `#e63b27`.
- **Depois de salvar**, recarregue a página no navegador. Se ela ficar em branco ou algo sumir, desfaça a última mudança: quase sempre falta uma vírgula ou uma aspa.

## Onde ficam os ajustes

| Versão | Arquivo | Vale para |
|---|---|---|
| Com servidor | `config.js` (você cria a partir de `config.exemplo.js`) | nomes, cores e durações dos blocos, relações, licenças, estados da Oficina, barra de soberania |
| Com servidor | `api.php`, bloco **AJUSTES DA INSTALAÇÃO** no topo | cadastro livre, e-mails, contato de privacidade, limites |
| Sem servidor | o próprio `plano-ensino-modular.html`, bloco **PAINEL DE CONFIGURAÇÃO** | o mesmo que o `config.js` |

O `config.js` existe para que **as atualizações não apaguem suas escolhas**. Quando você sobe uma versão nova da ferramenta, o `index.html` é substituído, mas o `config.js` fica.

---

## 1. Criar o `config.js` (versão com servidor)

1. Na pasta da ferramenta no servidor, faça uma cópia de `config.exemplo.js` com o nome `config.js`.
2. Abra o `config.js`. Todas as linhas de exemplo começam com `//`, o que quer dizer "desligada".
3. Para ligar um ajuste, apague o `//` do começo da linha e mude os valores.
4. Salve e recarregue a página.

## 2. Mudar o nome, a cor ou a duração de um tipo de bloco

No `config.js`, dentro de `tipos`:

```js
tipos: {
  pratica: { n: "Ateliê", s: "Ateliê", c: "#e63b27", d: 3 },
},
```

- `pratica` é o nome interno do tipo e **não muda**. A lista de nomes internos está no comentário do próprio arquivo.
- `n` é o nome na tela, `s` o nome curto, `c` a cor e `d` a duração padrão em horas.
- Você pode pôr só o que quer mudar. Por exemplo, `leitura: { d: 2 }` muda só a duração.

**Conferir:** crie um bloco novo do tipo e veja o nome, a cor e a duração.

## 3. Renomear uma relação ou criar uma nova

No `config.js`, dentro de `relacoes`:

```js
relacoes: [
  { k: "prep", n: "leva a", p: "vem de" },
  { k: "insp", n: "inspira", p: "é inspirado por", c: "#c8609a", s: "", d: ">" },
],
```

- Com um `k` que já existe (`prep`, `aprof`, `apl`, `ret`, `contra`, `comp`, `fund`, `aval`), você muda o nome ou a cor.
- Com um `k` novo, você cria uma relação, que aparece nos **planos novos**. Planos que já existem guardam a própria lista de relações, editável na aba Rede › relações.
- `n` é como se lê no sentido da seta, `p` no sentido contrário, `c` a cor, `s` o tracejado (`""` para linha contínua, `"6 4"` para tracejada) e `d` a seta (`">"`, `"<>"` ou `"-"`).

## 4. Acrescentar uma licença

No `config.js`, dentro de `licencas`:

```js
licencas: {
  "uso-interno": ["Uso interno", "Uso restrito à comunidade da instituição", ""],
},
```

Os três valores são: nome curto, nome por extenso e endereço do texto da licença (pode ficar vazio).

## 5. Registrar o avanço da soberania digital na sua instalação

Se a sua instituição resolveu algo por conta própria (por exemplo, faz backup diário do servidor), registre no `config.js`:

```js
soberania: {
  "Backup e restauração": [100, "Backup diário feito pelo servidor da universidade."],
},
```

O título tem que ser **exatamente** o que aparece em *minha conta › soberania digital*. O número é a porcentagem; o texto é opcional.

## 6. Ajustes do servidor no `api.php`

Abra o `api.php` e procure o bloco **AJUSTES DA INSTALAÇÃO**, logo no começo:

| Ajuste | O que faz |
|---|---|
| `ALLOW_REGISTER` | `true` deixa qualquer pessoa criar conta na primeira instalação; depois quem administra liga e desliga em *minha conta* |
| `MAIL_FROM` | remetente dos e-mails de troca de senha, por exemplo `'nao-responda@nimbu.com.br'` |
| `PRIVACY_CONTACT` | e-mail para pedidos sobre dados pessoais (LGPD), mostrado no aviso de privacidade |
| `DB_FILE` | onde fica o banco de dados; o ideal é fora da pasta pública |
| `MAX_BYTES` | tamanho máximo de um plano salvo |
| `MAX_ARQUIVO_MB` | tamanho máximo de cada arquivo arrastado ou anexado, em MB (200 por padrão) |
| `RESET_TTL` | validade do link de troca de senha, em segundos |

Os valores em texto ficam entre aspas simples: `'assim'`. **Ao subir uma versão nova**, o `api.php` é substituído: copie de volta os valores que você tinha mudado.

## 7. Mudar textos do guia de instruções

Os textos de *minha conta › instruções* ficam dentro do `index.html`. Para achar um trecho, use a busca do editor (Ctrl+F ou Cmd+F) com uma frase que aparece na tela. Mude só o texto entre as marcações, sem apagar nada que esteja entre `<` e `>`.

Essa mudança **se perde na próxima atualização**, porque o `index.html` é substituído. Se a melhoria serve para todos, mande para o repositório do projeto (veja `CONTRIBUTING.md`), e ela entra na versão oficial.

## 8. Atualizar para uma versão nova sem perder nada

1. Em *minha conta › administração › Cópias*, clique em **Baixar cópia completa agora** e guarde o arquivo. Se preferir, faça também uma cópia da pasta inteira da ferramenta no servidor.
2. Suba os arquivos novos por cima, **menos** a pasta `data/` e o `config.js`. Eles não vêm no pacote, então não são substituídos.
3. Se você tinha mudado algo no bloco de ajustes do `api.php`, copie esses valores de volta.
4. Abra a ferramenta e confira a versão em *minha conta › instruções*, no cartão de créditos.

## 9. Cópias de segurança e restauração

Em *minha conta › administração › Cópias*:

- **Baixar cópia completa agora**: um arquivo `.sqlite` com tudo (planos, contas, histórico, lixeira, referências, ajustes da rede). Guarde fora do servidor.
- **Guardadas no servidor**: o servidor faz uma cópia por dia e guarda as dos últimos 7 dias (`data/copias/`). Também guarda as três últimas cópias "antes da restauração".
- **Restaurar**: troca tudo pelo conteúdo da cópia. Antes, guarda o estado atual, para dar para voltar atrás.

**Restaurar pelo FTP**, quando o arquivo é grande demais para a página ou a ferramenta não abre:

1. Na pasta `data/`, renomeie `plano.sqlite` para `plano-antigo.sqlite`.
2. Apague, se existirem, `plano.sqlite-wal` e `plano.sqlite-shm`.
3. Envie a cópia para `data/` com o nome `plano.sqlite`.
4. Abra a ferramenta e entre com uma conta que exista na cópia.

Para **mudar de servidor**, instale a ferramenta no servidor novo e restaure a cópia ali. O fuso horário usado nos nomes das cópias fica em `FUSO`, no bloco de ajustes do `api.php`.

## 10. Na versão sem servidor

Abra o `plano-ensino-modular.html` num editor de texto e procure **PAINEL DE CONFIGURAÇÃO**. Os ajustes são os mesmos das receitas 2 a 4, só que feitos direto ali, com os mesmos nomes de campo. Guarde uma cópia do arquivo antes de mexer.

## Para ir além: mexer no código

Se o ajuste que você quer não está no painel de configuração, os guias abaixo explicam o código com calma:

- `ARQUITETURA.md`: como as partes se ligam e como o tempo dos blocos funciona.
- `RECEITAS.md`: passo a passo de mudanças comuns (novo tipo de bloco, novo campo, PDF, nova aba, nova ação no servidor).
- `DICIONARIO-CODIGO.md`: o que significam os nomes e prefixos das funções e campos.
- `DADOS-E-API.md`: o formato do plano (JSON), as tabelas do banco e todas as ações do servidor.
- `TESTES.md`: como conferir uma mudança antes de enviar.

No `index.html`, um mapa no começo do `<script>` lista as seções; pesquise `SEÇÃO` para pular de uma à outra.

## Se algo der errado

- **A página ficou em branco:** volte a cópia do arquivo ou desfaça a última mudança.
- **Um ajuste não apareceu:** abra o console do navegador (tecla F12, aba *Console*). Se o `config.js` tiver um valor inválido, aparece um aviso começando com `config.js:`.
- **Ainda não resolveu:** abra uma *issue* no repositório descrevendo o que você mudou (veja `CONTRIBUTING.md`).
