# Plano de ensino modular

Ferramenta web para planejar disciplinas como uma **rede de blocos**: atividades, leituras, visitas, caixas pretas, sintegrações, distinções, referências e mídias, ligados entre si e distribuídos pelas aulas do semestre. Gera o plano de ensino oficial, a agenda e o roteiro de cada aula.

Desenvolvida por **Erica Mattos** e **Diego Fagundes da Silva**.

## O que tem

- Rede de blocos com módulos, blocos compostos (etapas e variações), gerações e linhagem
- Caixa preta: sugestões de atividades a partir do próprio plano, sem inteligência artificial
- Distinções (`#palavra`) e bloco Distinção
- Agenda, aulas, resumo de horas e plano de ensino pronto para imprimir ou salvar em PDF
- Biblioteca de blocos entre planos e Oficina (espaço comum de criação)
- Contas, colaboração, histórico de versões, visão pública só para leitura e QR code para estudantes
- Busca de referências por ISBN e DOI

## Instalação

Requisitos: PHP 7.4 ou mais novo, com `pdo_sqlite`. Nada mais: sem banco externo, sem compilação, sem dependências.

1. Copie `index.html`, `api.php`, `redefinir_senha.php` e `.htaccess` para uma pasta do servidor.
2. Garanta que o PHP possa criar a pasta `data/` ao lado (ou ajuste `DB_FILE` em `api.php` para um caminho fora da pasta pública).
3. Abra o endereço no navegador. A conta **admin** é criada sozinha com a senha **admin**: entre e troque a senha em *minha conta* logo em seguida.
4. Opcional: copie `criar_usuarios.exemplo.php` para `criar_usuarios.php`, defina as contas, suba e abra uma vez (ele se apaga).

Ajustes no início do `api.php`: `MAIL_FROM` (remetente dos e-mails de senha), `PRIVACY_CONTACT` (contato da LGPD) e `ALLOW_REGISTER` (valor inicial do cadastro livre, que depois se muda em *minha conta*).

## Soberania digital

Roda inteira no seu servidor. Não usa CDN, fontes externas, métricas nem IA. Os planos são JSON aberto e podem ser exportados. Veja a aba *soberania digital* em *minha conta*.

## Licença

Código sob **AGPL-3.0-or-later** (`LICENSE`); guia, esquemas e aviso de privacidade sob **CC BY-SA 4.0**; fonte Archivo sob **SIL OFL 1.1**. Resumo em `LICENCA.md`. O histórico de versões está em `HISTORICO.md`.
