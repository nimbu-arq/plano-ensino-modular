/* ==========================================================================
   AJUSTES DESTA INSTALAÇÃO · Plano de ensino modular
   --------------------------------------------------------------------------
   Para usar: copie este arquivo com o nome config.js, na mesma pasta do
   index.html, e tire as duas barras (//) da frente das linhas que quiser
   ativar. As atualizações da ferramenta nunca substituem o config.js, então
   suas escolhas ficam guardadas.

   Regras:
   - mude só o que está entre aspas ("...") ou os números;
   - mantenha vírgulas, dois-pontos e chaves { };
   - cores no formato "#rrggbb";
   - depois de salvar, recarregue a página. Se algo não aparecer, abra o
     console do navegador (F12): um aviso diz qual valor não foi aceito.

   Passo a passo com exemplos: docs/EDITAR-SEM-PROGRAMAR.md
   ========================================================================== */

window.PEM_CONFIG = {

  /* Tipos de bloco: nome (n), nome curto (s), cor (c), duração padrão em
     horas (d), lugar padrão (l: "em" aula ou "fora" de aula).
     A chave à esquerda é o nome interno e não muda. Tipos disponíveis:
     expositiva, drops, leitura, pratica, orientacao, visita, discussao,
     evento, sintegracao, caixa, ref, param, comentario, dist, midia. */
  tipos: {
    // pratica:  { n: "Ateliê", s: "Ateliê", c: "#e63b27", d: 3 },
    // leitura:  { d: 2 },
    // visita:   { n: "Saída de campo", s: "Campo" },
  },

  /* Relações entre blocos. Com um k que já existe, muda o nome ou a cor;
     com um k novo, cria uma relação nova para os planos novos.
     n = como se lê no sentido da seta; p = no sentido contrário;
     c = cor; s = tracejado ("" contínua, "6 4" tracejada);
     d = seta (">" um sentido, "<>" dois, "-" sem seta).
     Relações existentes: prep, aprof, apl, ret, contra, comp, fund, aval. */
  relacoes: [
    // { k: "prep", n: "leva a", p: "vem de" },
    // { k: "insp", n: "inspira", p: "é inspirado por", c: "#c8609a", s: "", d: ">" },
  ],

  /* Licenças extras que um plano pode escolher:
     chave: [nome curto, nome por extenso, endereço do texto]. */
  licencas: {
    // "ufmg-int": ["Uso interno UFMG", "Uso restrito à comunidade UFMG", ""],
  },

  /* Nomes dos estados de um bloco no Laboratório de criação. */
  estadosOficina: {
    // r: "rascunho", t: "em teste", p: "publicado",
  },

  /* Avanço da soberania digital nesta instalação: título exato do item,
     porcentagem e, se quiser, um texto novo. Útil quando a sua instituição
     resolve algo por conta própria (por exemplo, faz backup diário). */
  soberania: {
    // "Backup e restauração": [100, "Backup diário feito pelo servidor da universidade."],
  },

};
