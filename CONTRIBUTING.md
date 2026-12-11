# Como contribuir

Obrigado pelo interesse. O projeto é pequeno e mantido por duas pessoas, então contribuições simples e bem explicadas ajudam mais.

## Relatar um problema ou sugerir uma ideia

Abra uma *issue* usando um dos modelos (problema ou ideia). Diga:

- qual versão você usa (aparece em *minha conta › instruções*, no rodapé dos créditos);
- se é a versão com servidor ou sem servidor;
- o que você fez, o que esperava e o que aconteceu.

Nunca coloque senhas, dados de estudantes ou planos com informação pessoal nas *issues*.

## Mudar o código

- Tudo é um arquivo HTML só (`servidor/index.html` e `sem-servidor/plano-ensino-modular.html`) mais o `servidor/api.php`. Não há etapa de compilação.
- As duas versões compartilham quase todo o código. Uma mudança na interface costuma valer para os dois arquivos.
- Para testar a versão com servidor: `php -S 127.0.0.1:8080` dentro de `servidor/` e abra o endereço. Entre com o usuário `admin` e a senha `adminplano`.
- Mantenha a linguagem visual da ferramenta e os textos em português do Brasil.
- Nada de dependências externas, CDN, métricas ou IA: a ferramenta precisa rodar inteira no servidor de quem a instala.
- Descreva no *pull request* o que mudou e por quê. Uma linha nova em `docs/HISTORICO.md` ajuda.

## Licença das contribuições

Ao contribuir, você concorda que o código entra sob AGPL-3.0-or-later e os textos do guia sob CC BY-SA 4.0, como o resto do projeto.
