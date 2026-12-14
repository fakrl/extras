if (!window._lbOpen) {
    window._lbOpen = function(lightboxId, idx) {
        var dlg = document.getElementById(lightboxId + '-dialog');
        var fotos = JSON.parse(dlg.dataset.fotos);
        var scrollY = window.scrollY || window.pageYOffset || 0;
        dlg.dataset.current = idx;
        dlg.dataset.scrollY = String(scrollY);
        document.getElementById(lightboxId + '-img').src = fotos[idx];
        document.documentElement.style.overflow = 'hidden';
        if (!dlg.dataset.lbBound) {
            dlg.dataset.lbBound = '1';
            dlg.addEventListener('close', function() {
                document.documentElement.style.overflow = '';
                var y = parseInt(dlg.dataset.scrollY || '0', 10);
                if (!isNaN(y)) window.scrollTo(0, y);
            });
        }
        dlg.showModal();
        window.scrollTo(0, scrollY);
    };
    window._lbPrev = function(lightboxId) {
        var dlg = document.getElementById(lightboxId + '-dialog');
        var fotos = JSON.parse(dlg.dataset.fotos);
        var idx = (parseInt(dlg.dataset.current) - 1 + fotos.length) % fotos.length;
        dlg.dataset.current = idx;
        document.getElementById(lightboxId + '-img').src = fotos[idx];
    };
    window._lbNext = function(lightboxId) {
        var dlg = document.getElementById(lightboxId + '-dialog');
        var fotos = JSON.parse(dlg.dataset.fotos);
        var idx = (parseInt(dlg.dataset.current) + 1) % fotos.length;
        dlg.dataset.current = idx;
        document.getElementById(lightboxId + '-img').src = fotos[idx];
    };
}
