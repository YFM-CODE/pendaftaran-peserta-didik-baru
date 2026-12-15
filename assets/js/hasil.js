(function () {
    'use strict';

    // Bersihkan draf formulir lokal setelah pendaftaran berhasil
    try {
        window.localStorage.removeItem('ppdb_smkpgri2_draft_v1');
    } catch (e) {
        // Abaikan
    }

    const btnCetak = document.getElementById('btnCetakBukti');
    if (btnCetak) {
        btnCetak.addEventListener('click', function () {
            window.print();
        });
    }
})();
