/* PulseClass summary page (FR-6.3 AC6; design.md §6.6): the Print button. */
(function () {
  'use strict';

  const button = document.getElementById('pc-print');
  if (button !== null) {
    button.addEventListener('click', function () {
      window.print();
    });
  }
}());
