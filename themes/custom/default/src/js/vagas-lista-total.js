/**
 * @file
 * Destaca o número do total ("15 vagas encontradas") na toolbar de /vagas (Figma 196-768).
 * Só visual: separa os dígitos iniciais num <span>; o texto não muda.
 */
(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.vagasListaTotalNum = {
    attach(context) {
      once('vagas-total-num', '.vagas-lista-toolbar__total', context).forEach((el) => {
        const match = el.textContent.trim().match(/^(\d[\d.,]*)(\s.*)$/);
        if (!match) {
          return;
        }
        const num = document.createElement('span');
        num.className = 'vagas-lista-toolbar__total-num';
        num.textContent = match[1];
        el.textContent = '';
        el.append(num, match[2]);
      });
    },
  };
})(Drupal, once);
