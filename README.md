# Plano de ensino modular

Ferramenta web para planejar disciplinas como uma **rede de blocos**: atividades, leituras, visitas, caixas pretas, sintegrações, distinções, referências e mídias, ligados entre si e distribuídos pelas aulas do semestre. A partir da rede, a ferramenta monta a agenda, o roteiro de cada aula e o plano de ensino pronto para imprimir.

Desenvolvida por **Erica Mattos** e **Diego Fagundes da Silva**.

Repositório: [github.com/nimbu-arq/plano-ensino-modular](https://github.com/nimbu-arq/plano-ensino-modular)

![A rede de blocos de uma disciplina](docs/capturas/01-rede.png)

## O que tem

- **Rede de blocos**, com módulos, blocos compostos (etapas e variações), relações nomeadas, gerações e linhagem
- **Caixa preta**: sugestões de atividades a partir do próprio plano, sem inteligência artificial
- **Distinções**: `#palavra` em qualquer texto cria uma distinção; o bloco Distinção guarda a definição
- **Agenda, aulas e resumo** de horas, e o **plano de ensino** pronto para imprimir ou salvar em PDF
- **Biblioteca em três níveis**: este plano, nesta instalação e na rede de instalações parceiras, com cartões de linhagem e *ver o que mudou*
- **Rede de instalações**: escolas diferentes trocam blocos sem servidor central, cada uma guardando os seus dados
- Contas, colaboração, histórico de versões, leitura pública e QR code para estudantes
- Busca de referências por ISBN e DOI

| Plano de ensino gerado | Ver o que mudou num bloco da rede |
|---|---|
| ![Plano de ensino](docs/capturas/02-plano-de-ensino.png) | ![Comparação de versões](docs/capturas/03-ver-o-que-mudou.png) |

## Duas versões

| Pasta | Para quê |
|---|---|
| [`servidor/`](servidor/) | A versão completa, para instalar num servidor com PHP: contas, colaboração, Oficina, rede de instalações |
| [`sem-servidor/`](sem-servidor/) | Um arquivo HTML só. Abre direto no navegador e guarda tudo nele mesmo. Bom para experimentar ou usar sozinho |

## Instalação no servidor

Requisitos: PHP 7.4 ou mais novo, com `pdo_sqlite`. Sem banco externo, sem compilação, sem dependências.

1. Copie o conteúdo de `servidor/` (incluindo o `.htaccess`) para uma pasta do servidor.
2. Garanta que o PHP possa criar a pasta `data/` ao lado, ou ajuste `DB_FILE` em `api.php` para um caminho fora da pasta pública.
3. Abra o endereço no navegador, clique em **entrar para editar** e entre com o usuário **admin** e a senha **adminplano** (a conta é criada sozinha no primeiro acesso).
   Em seguida, troque a senha: **minha conta** › senha atual `adminplano` › nova senha (no mínimo 8 caracteres) › salvar. Enquanto não trocar, uma barra no rodapé avisa.
   Se não entrar, recarregue com Ctrl+F5 e confira se o `api.php` novo foi enviado.
4. Opcional: copie `config.exemplo.js` para `config.js` para ajustar nomes, cores e relações sem mexer no código (as atualizações não apagam esse arquivo).
5. Opcional: copie `criar_usuarios.exemplo.php` para `criar_usuarios.php`, defina as contas, suba e abra uma vez. Ele cria as contas e se apaga.

Ajustes no início do `api.php`: `MAIL_FROM` (remetente dos e-mails de senha), `PRIVACY_CONTACT` (contato para a LGPD) e `ALLOW_REGISTER` (valor inicial do cadastro livre, que depois se muda em *minha conta*).

Para ligar a rede de instalações, veja o guia em *minha conta › instruções › rede de instalações*.

## Soberania digital

Roda inteira no seu servidor. Não usa CDN, fontes externas, métricas nem IA. Os planos são JSON aberto e podem ser exportados. A aba *soberania digital*, em *minha conta*, mostra o estado de cada item.

## Documentação

| Para quem | Documento |
|---|---|
| quer ajustar a ferramenta sem programar | [`docs/EDITAR-SEM-PROGRAMAR.md`](docs/EDITAR-SEM-PROGRAMAR.md) |
| quer entender os nomes do código e dos dados | [`docs/GLOSSARIO.md`](docs/GLOSSARIO.md) |
| quer contribuir | [`CONTRIBUTING.md`](CONTRIBUTING.md) |

## Histórico

As funcionalidades principais e as versões em que entraram estão em [`docs/FUNCIONALIDADES.md`](docs/FUNCIONALIDADES.md). O histórico completo de versões está em [`docs/HISTORICO.md`](docs/HISTORICO.md).

## Como contribuir

Veja [`CONTRIBUTING.md`](CONTRIBUTING.md).

## Licença

- Código sob **AGPL-3.0-or-later** ([`LICENSE`](LICENSE)).
- Guia, esquemas e aviso de privacidade sob **CC BY-SA 4.0** ([`LICENSE-CC-BY-SA-4.0.txt`](LICENSE-CC-BY-SA-4.0.txt)).
- Fonte Archivo sob **SIL OFL 1.1** ([`FONTE-OFL.txt`](FONTE-OFL.txt)).

Resumo em [`LICENCA.md`](LICENCA.md).
