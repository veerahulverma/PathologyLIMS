/* Print pages: print button + optional auto-print (?autoprint=1). */
(function () {
    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-action="print"]')) { e.preventDefault(); window.print(); }
    });
    if (/[?&]autoprint=1/.test(window.location.search)) { window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); }); }
})();
