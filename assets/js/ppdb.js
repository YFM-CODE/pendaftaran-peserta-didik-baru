/**
 * Aplikasi PPDB SMK PGRI 2 Ponorogo
 * Arsitektur JS: Unidirectional Data Flow (State -> UI) + Event Delegation
 * 5 Event Wajib: onclick (click), onchange (change), oninput (input), onsubmit (submit), onkeyup (keyup)
 */
(function () {
    'use strict';

    const form = document.getElementById('formPendaftaran');
    if (!form) {
        return;
    }

    // Referensi elemen UI
    const alertClient = document.getElementById('alertClient');
    const alertClientList = document.getElementById('alertClientList');
    const modalEl = document.getElementById('modalKonfirmasi');
    const modalInstance = modalEl ? new bootstrap.Modal(modalEl) : null;

    const btnKonfirmasi = document.getElementById('btnKonfirmasi');
    const btnKirimFinal = document.getElementById('btnKirimFinal');
    const btnPerbaiki = document.getElementById('btnPerbaiki');
    const btnReset = document.getElementById('btnReset');

    const namaFeedback = document.getElementById('namaFeedback');
    const nilaiFeedback = document.getElementById('nilaiFeedback');
    const nisnCounter = document.getElementById('nisnCounter');
    const nisnKeyupStatus = document.getElementById('nisnKeyupStatus');
    const noHpKeyupStatus = document.getElementById('noHpKeyupStatus');
    const infoJurusan = document.getElementById('infoJurusan');
    const infoJurusanTitle = document.getElementById('infoJurusanTitle');
    const infoJurusanDesc = document.getElementById('infoJurusanDesc');
    const errorJenisKelamin = document.getElementById('errorJenisKelamin');
    const formProgressBar = document.getElementById('formProgressBar');
    const formProgressText = document.getElementById('formProgressText');
    const draftStatus = document.getElementById('draftStatus');

    const DRAFT_STORAGE_KEY = 'ppdb_smkpgri2_draft_v1';

    const JURUSAN_DETAILS = {
        RPL: {
            title: 'RPL — Rekayasa Perangkat Lunak',
            desc: 'Fokus pada pengembangan aplikasi web, mobile, basis data, desain UI/UX, dan rekayasa sistem perangkat lunak. Kualifikasi minimal nilai rata-rata: 75.00.',
            minNilai: 75,
            modifier: ''
        },
        TKJ: {
            title: 'TKJ — Teknik Komputer dan Jaringan',
            desc: 'Fokus pada administrasi jaringan komputer, konfigurasi server, routing/switching, cloud, dan keamanan siber. Kualifikasi minimal nilai rata-rata: 70.00.',
            minNilai: 70,
            modifier: 'ppdb-jurusan-preview--tkj'
        }
    };

    // Single Source of Truth (State -> UI)
    const state = {
        values: {
            nama_lengkap: '',
            nisn: '',
            tempat_lahir: '',
            tanggal_lahir: '',
            jenis_kelamin: '',
            alamat: '',
            asal_sekolah: '',
            no_hp: '',
            jurusan: '',
            nilai_rata_rata: ''
        },
        errors: {},
        isConfirmed: false,
        nisnDuplicate: false,
        lastCheckedNisn: ''
    };

    let nisnAbortController = null;

    function checkNisnAvailability(nisnValue) {
        if (!/^\d{10}$/.test(nisnValue)) {
            state.nisnDuplicate = false;
            state.lastCheckedNisn = '';
            return;
        }

        if (nisnValue === state.lastCheckedNisn) {
            return;
        }

        if (nisnAbortController) {
            nisnAbortController.abort();
        }
        nisnAbortController = new AbortController();

        if (nisnKeyupStatus) {
            nisnKeyupStatus.textContent = 'Memeriksa ketersediaan NISN di database...';
            nisnKeyupStatus.className = 'form-text text-secondary fw-medium';
        }

        fetch('api_cek_nisn.php?nisn=' + encodeURIComponent(nisnValue), {
            method: 'GET',
            headers: { 'Accept': 'application/json' },
            signal: nisnAbortController.signal
        })
            .then(function (response) {
                return response.json();
            })
            .then(function (payload) {
                if (state.values.nisn !== nisnValue) {
                    return;
                }

                state.lastCheckedNisn = nisnValue;
                state.nisnDuplicate = Boolean(payload && payload.exists);

                if (state.nisnDuplicate) {
                    const dupMsg = payload.message || 'NISN sudah terdaftar sebelumnya.';
                    state.errors.nisn = dupMsg;
                    renderFieldValidity('nisn', dupMsg);
                    if (nisnKeyupStatus) {
                        nisnKeyupStatus.textContent = dupMsg;
                        nisnKeyupStatus.className = 'form-text text-danger fw-medium';
                    }
                } else {
                    delete state.errors.nisn;
                    renderFieldValidity('nisn', '');
                    if (nisnKeyupStatus) {
                        nisnKeyupStatus.textContent = (payload && payload.message)
                            ? payload.message
                            : 'NISN tersedia dan siap didaftarkan.';
                        nisnKeyupStatus.className = 'form-text text-success fw-medium';
                    }
                }
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
                // Fallback halus bila offline/server sibuk; validasi server saat POST tetap aktif
                state.nisnDuplicate = false;
            });
    }

    // Sinkronisasi state dari DOM
    function syncStateFromForm() {
        const fields = [
            'nama_lengkap',
            'nisn',
            'tempat_lahir',
            'tanggal_lahir',
            'alamat',
            'asal_sekolah',
            'no_hp',
            'jurusan',
            'nilai_rata_rata'
        ];

        fields.forEach(function (name) {
            const el = form.elements[name];
            if (el) {
                state.values[name] = el.value.trim();
            }
        });

        const checkedGender = form.querySelector('input[name="jenis_kelamin"]:checked');
        state.values.jenis_kelamin = checkedGender ? checkedGender.value : '';
    }

    // Validasi per-field (pure function)
    function validateField(name, value) {
        switch (name) {
            case 'nama_lengkap':
                if (!value) return 'Nama lengkap wajib diisi.';
                if (value.length < 3) return 'Nama lengkap minimal 3 karakter.';
                if (value.length > 100) return 'Nama lengkap maksimal 100 karakter.';
                return '';
            case 'nisn':
                if (!value) return 'NISN wajib diisi.';
                if (!/^\d{10}$/.test(value)) return 'NISN harus terdiri dari tepat 10 digit angka.';
                if (state.nisnDuplicate && value === state.lastCheckedNisn) {
                    return 'NISN ' + value + ' sudah terdaftar sebelumnya. Setiap NISN hanya dapat mendaftar satu kali.';
                }
                return '';
            case 'tempat_lahir':
                if (!value) return 'Tempat lahir wajib diisi.';
                if (value.length > 50) return 'Tempat lahir maksimal 50 karakter.';
                return '';
            case 'tanggal_lahir':
                if (!value) return 'Tanggal lahir wajib diisi.';
                if (new Date(value) > new Date()) return 'Tanggal lahir tidak boleh melebihi hari ini.';
                return '';
            case 'jenis_kelamin':
                if (value !== 'Laki-laki' && value !== 'Perempuan') return 'Jenis kelamin wajib dipilih.';
                return '';
            case 'alamat':
                if (!value) return 'Alamat lengkap wajib diisi.';
                if (value.length < 5) return 'Alamat lengkap minimal 5 karakter.';
                return '';
            case 'asal_sekolah':
                if (!value) return 'Asal sekolah wajib diisi.';
                if (value.length > 100) return 'Asal sekolah maksimal 100 karakter.';
                return '';
            case 'no_hp':
                if (!value) return 'Nomor HP wajib diisi.';
                if (!/^\+?[0-9]{10,15}$/.test(value) || value.length > 15) {
                    return 'Nomor HP hanya boleh berisi angka (opsional + di awal), panjang 10–15 karakter.';
                }
                return '';
            case 'jurusan':
                if (value !== 'RPL' && value !== 'TKJ') return 'Pilihan jurusan wajib dipilih (RPL atau TKJ).';
                return '';
            case 'nilai_rata_rata': {
                if (!value) return 'Nilai rata-rata rapor wajib diisi.';
                const num = Number(value);
                if (Number.isNaN(num) || num < 0 || num > 100) {
                    return 'Nilai rata-rata rapor harus berupa angka antara 0 hingga 100.';
                }
                return '';
            }
            default:
                return '';
        }
    }

    function validateAll() {
        syncStateFromForm();
        const nextErrors = {};

        Object.keys(state.values).forEach(function (field) {
            const msg = validateField(field, state.values[field]);
            if (msg) {
                nextErrors[field] = msg;
            }
        });

        state.errors = nextErrors;
        return Object.keys(nextErrors).length === 0;
    }

    // Render status validasi satu field ke UI
    function renderFieldValidity(name, errorMessage) {
        if (name === 'jenis_kelamin') {
            const radios = form.querySelectorAll('input[name="jenis_kelamin"]');
            radios.forEach(function (radio) {
                radio.classList.toggle('is-invalid', Boolean(errorMessage));
                radio.classList.toggle('is-valid', !errorMessage && Boolean(state.values.jenis_kelamin));
            });
            if (errorJenisKelamin) {
                errorJenisKelamin.textContent = errorMessage;
                errorJenisKelamin.classList.toggle('d-none', !errorMessage);
            }
            return;
        }

        const el = form.elements[name];
        if (!el) return;

        const feedbackEl = document.getElementById('error_' + name);
        if (errorMessage) {
            el.classList.remove('is-valid');
            el.classList.add('is-invalid');
            if (feedbackEl) feedbackEl.textContent = errorMessage;
        } else if (state.values[name]) {
            el.classList.remove('is-invalid');
            el.classList.add('is-valid');
            if (feedbackEl) feedbackEl.textContent = '';
        } else {
            el.classList.remove('is-valid', 'is-invalid');
            if (feedbackEl) feedbackEl.textContent = '';
        }
    }

    function renderAllFieldValidities() {
        Object.keys(state.values).forEach(function (field) {
            renderFieldValidity(field, state.errors[field] || '');
        });
    }

    function renderAlertSummary() {
        if (!alertClient || !alertClientList) return;
        const messages = Object.values(state.errors);

        if (messages.length === 0) {
            alertClient.classList.add('d-none');
            alertClientList.innerHTML = '';
            return;
        }

        alertClientList.innerHTML = '';
        messages.forEach(function (msg) {
            const li = document.createElement('li');
            li.textContent = msg;
            alertClientList.appendChild(li);
        });
        alertClient.classList.remove('d-none');
    }

    function renderJurusanPreview(jurusanValue) {
        if (!infoJurusan || !infoJurusanTitle || !infoJurusanDesc) return;
        const info = JURUSAN_DETAILS[jurusanValue];

        if (!info) {
            infoJurusan.classList.add('d-none');
            infoJurusan.classList.remove('ppdb-jurusan-preview--tkj');
            return;
        }

        infoJurusanTitle.textContent = info.title;
        infoJurusanDesc.textContent = info.desc;
        infoJurusan.classList.remove('d-none', 'ppdb-jurusan-preview--tkj');
        if (info.modifier) {
            infoJurusan.classList.add(info.modifier);
        }
    }

    function renderNisnCounter(rawValue) {
        if (!nisnCounter) return;
        const len = rawValue.length;
        const isExact = /^\d{10}$/.test(rawValue);
        nisnCounter.textContent = len + '/10 digit';
        nisnCounter.className = 'badge ppdb-counter-badge ' + (
            isExact ? 'text-bg-success' : (len > 0 ? 'text-bg-warning' : 'text-bg-secondary')
        );
    }

    function renderNilaiQualification() {
        if (!nilaiFeedback) return;
        const val = state.values.nilai_rata_rata;
        const jurusan = state.values.jurusan;

        if (!val) {
            nilaiFeedback.textContent = 'Ambang kualifikasi: RPL minimal 75.00, TKJ minimal 70.00.';
            nilaiFeedback.className = 'form-text text-muted';
            return;
        }

        const num = Number(val);
        if (Number.isNaN(num) || num < 0 || num > 100) {
            nilaiFeedback.textContent = 'Masukkan angka valid antara 0 hingga 100.';
            nilaiFeedback.className = 'form-text text-danger fw-medium';
            return;
        }

        const info = JURUSAN_DETAILS[jurusan];
        if (!info) {
            nilaiFeedback.textContent = 'Nilai ' + num.toFixed(2) + ' tercatat. Pilih jurusan untuk melihat status kualifikasi.';
            nilaiFeedback.className = 'form-text text-secondary fw-medium';
            return;
        }

        if (num >= info.minNilai) {
            nilaiFeedback.textContent = 'Memenuhi kualifikasi minimal ' + jurusan + ' (>= ' + info.minNilai + ').';
            nilaiFeedback.className = 'form-text text-success fw-medium';
        } else {
            nilaiFeedback.textContent = 'Di bawah ambang minimal ' + jurusan + ' (' + info.minNilai + ') — tetap dapat mendaftar, keputusan akhir di Panitia.';
            nilaiFeedback.className = 'form-text text-warning-emphasis fw-medium';
        }
    }

    function renderModalSummary() {
        const v = state.values;
        const map = {
            confirm_nama_lengkap: v.nama_lengkap,
            confirm_nisn: v.nisn,
            confirm_ttl: v.tempat_lahir + ', ' + v.tanggal_lahir,
            confirm_jenis_kelamin: v.jenis_kelamin,
            confirm_alamat: v.alamat,
            confirm_asal_sekolah: v.asal_sekolah,
            confirm_no_hp: v.no_hp,
            confirm_jurusan: JURUSAN_DETAILS[v.jurusan] ? JURUSAN_DETAILS[v.jurusan].title : v.jurusan,
            confirm_nilai_rata_rata: v.nilai_rata_rata ? Number(v.nilai_rata_rata).toFixed(2) : '-'
        };

        Object.keys(map).forEach(function (id) {
            const cell = document.getElementById(id);
            if (cell) {
                cell.textContent = map[id];
            }
        });
    }

    function focusFirstErrorField() {
        const firstField = Object.keys(state.errors)[0];
        if (!firstField) return;
        const target = firstField === 'jenis_kelamin'
            ? form.querySelector('input[name="jenis_kelamin"]')
            : form.elements[firstField];
        if (target) {
            target.focus();
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    function updateProgress() {
        const fields = Object.keys(state.values);
        let validCount = 0;

        fields.forEach(function (field) {
            if (state.values[field] && !validateField(field, state.values[field])) {
                validCount++;
            }
        });

        const percent = Math.round((validCount / fields.length) * 100);
        if (formProgressBar) {
            formProgressBar.style.width = percent + '%';
            if (formProgressBar.parentElement) {
                formProgressBar.parentElement.setAttribute('aria-valuenow', String(percent));
            }
        }
        if (formProgressText) {
            formProgressText.textContent = 'Progres pengisian: ' + validCount + '/' + fields.length + ' kolom valid (' + percent + '%)';
        }
    }

    function saveDraft() {
        try {
            window.localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(state.values));
            if (draftStatus) {
                draftStatus.textContent = 'Draf tersimpan otomatis';
            }
        } catch (e) {
            // Abaikan bila localStorage tidak tersedia
        }
    }

    function clearDraft() {
        try {
            window.localStorage.removeItem(DRAFT_STORAGE_KEY);
            if (draftStatus) {
                draftStatus.textContent = '';
            }
        } catch (e) {
            // Abaikan
        }
    }

    function restoreDraftIfAvailable() {
        if (form.getAttribute('data-has-old') === '1') {
            return;
        }
        try {
            const raw = window.localStorage.getItem(DRAFT_STORAGE_KEY);
            if (!raw) return;
            const saved = JSON.parse(raw);
            if (!saved || typeof saved !== 'object') return;

            let restoredAny = false;
            Object.keys(state.values).forEach(function (field) {
                if (!saved[field]) return;
                if (field === 'jenis_kelamin') {
                    const radio = form.querySelector('input[name="jenis_kelamin"][value="' + saved[field] + '"]');
                    if (radio) {
                        radio.checked = true;
                        restoredAny = true;
                    }
                } else if (form.elements[field]) {
                    form.elements[field].value = saved[field];
                    restoredAny = true;
                }
            });

            if (restoredAny && draftStatus) {
                draftStatus.textContent = 'Draf sebelumnya dipulihkan';
            }
        } catch (e) {
            // Abaikan bila JSON rusak
        }
    }

    // =========================================================================
    // 1. EVENT ONINPUT (Delegasi di form induk) — Umpan balik real-time nama & NISN
    // =========================================================================
    form.addEventListener('input', function (event) {
        const target = event.target;
        const name = target.name;
        if (!name || !(name in state.values)) return;

        state.isConfirmed = false;
        state.values[name] = target.value.trim();

        if (name === 'nama_lengkap' && namaFeedback) {
            const len = state.values.nama_lengkap.length;
            if (len === 0) {
                namaFeedback.textContent = 'Masukkan nama lengkap sesuai ijazah/akta kelahiran.';
                namaFeedback.className = 'form-text text-muted';
            } else if (len < 3) {
                namaFeedback.textContent = 'Terlalu pendek (' + len + ' karakter, minimal 3 karakter).';
                namaFeedback.className = 'form-text text-danger fw-medium';
            } else {
                namaFeedback.textContent = 'Nama terbaca baik (' + len + ' karakter).';
                namaFeedback.className = 'form-text text-success fw-medium';
            }
        }

        if (name === 'nisn') {
            const trimmedNisn = target.value.trim();
            if (trimmedNisn !== state.lastCheckedNisn) {
                state.nisnDuplicate = false;
                state.lastCheckedNisn = '';
            }
            renderNisnCounter(trimmedNisn);
            if (/^\d{10}$/.test(trimmedNisn)) {
                checkNisnAvailability(trimmedNisn);
            }
        }

        if (name === 'nilai_rata_rata') {
            renderNilaiQualification();
        }

        const err = validateField(name, state.values[name]);
        if (err) {
            state.errors[name] = err;
        } else {
            delete state.errors[name];
        }
        renderFieldValidity(name, err);
        updateProgress();
        saveDraft();
    });

    // =========================================================================
    // 2. EVENT ONCHANGE (Delegasi di form induk) — Deteksi perubahan jurusan & radio
    // =========================================================================
    form.addEventListener('change', function (event) {
        const target = event.target;
        const name = target.name;
        if (!name || !(name in state.values)) return;

        state.isConfirmed = false;
        syncStateFromForm();

        if (name === 'jurusan') {
            renderJurusanPreview(state.values.jurusan);
            renderNilaiQualification();
        }

        if (name === 'nilai_rata_rata') {
            renderNilaiQualification();
        }

        const err = validateField(name, state.values[name]);
        if (err) {
            state.errors[name] = err;
        } else {
            delete state.errors[name];
        }
        renderFieldValidity(name, err);
        updateProgress();
        saveDraft();
    });

    // =========================================================================
    // 3. EVENT ONKEYUP (Delegasi di form induk) — Respons live saat tombol keyboard dilepas
    // =========================================================================
    form.addEventListener('keyup', function (event) {
        const target = event.target;
        const name = target.name;

        if (name === 'no_hp' && noHpKeyupStatus) {
            const val = target.value.trim();
            if (!val) {
                noHpKeyupStatus.textContent = 'Contoh: 081234567890 (10–15 digit angka).';
                noHpKeyupStatus.className = 'form-text text-muted';
            } else if (!/^\+?[0-9]+$/.test(val)) {
                noHpKeyupStatus.textContent = 'Karakter tidak valid terdeteksi: gunakan angka saja.';
                noHpKeyupStatus.className = 'form-text text-danger fw-medium';
            } else if (val.length < 10 || val.length > 15) {
                noHpKeyupStatus.textContent = 'Panjang nomor HP saat ini ' + val.length + ' karakter (wajib 10–15).';
                noHpKeyupStatus.className = 'form-text text-warning-emphasis fw-medium';
            } else {
                noHpKeyupStatus.textContent = 'Format nomor HP valid (' + val.length + ' karakter).';
                noHpKeyupStatus.className = 'form-text text-success fw-medium';
            }
        }

        if (name === 'nisn' && nisnKeyupStatus) {
            const val = target.value.trim();
            if (!val) {
                nisnKeyupStatus.textContent = 'Wajib tepat 10 digit angka (disimpan sebagai teks).';
                nisnKeyupStatus.className = 'form-text text-muted';
            } else if (!/^\d+$/.test(val)) {
                nisnKeyupStatus.textContent = 'NISN hanya boleh berisi angka 0–9.';
                nisnKeyupStatus.className = 'form-text text-danger fw-medium';
            } else if (val.length < 10) {
                nisnKeyupStatus.textContent = 'Kurang ' + (10 - val.length) + ' digit lagi.';
                nisnKeyupStatus.className = 'form-text text-warning-emphasis fw-medium';
            } else if (val.length > 10) {
                nisnKeyupStatus.textContent = 'Kelebihan ' + (val.length - 10) + ' digit (harus tepat 10 digit).';
                nisnKeyupStatus.className = 'form-text text-danger fw-medium';
            } else {
                checkNisnAvailability(val);
            }
        }
    });

    // =========================================================================
    // 4. EVENT ONCLICK — Tombol Konfirmasi, Perbaiki, Kirim Final, & Reset
    // =========================================================================
    if (btnKonfirmasi) {
        btnKonfirmasi.addEventListener('click', function () {
            const isValid = validateAll();
            renderAllFieldValidities();
            renderAlertSummary();

            if (!isValid) {
                focusFirstErrorField();
                return;
            }

            renderModalSummary();
            if (modalInstance) {
                modalInstance.show();
            }
        });
    }

    if (btnPerbaiki) {
        btnPerbaiki.addEventListener('click', function () {
            state.isConfirmed = false;
            if (modalInstance) {
                modalInstance.hide();
            }
            const firstInput = form.elements['nama_lengkap'];
            if (firstInput) {
                firstInput.focus();
            }
        });
    }

    if (btnKirimFinal) {
        btnKirimFinal.addEventListener('click', function () {
            if (!validateAll()) {
                renderAllFieldValidities();
                renderAlertSummary();
                if (modalInstance) modalInstance.hide();
                focusFirstErrorField();
                return;
            }

            state.isConfirmed = true;
            clearDraft();
            btnKirimFinal.disabled = true;
            btnKirimFinal.textContent = 'Menyimpan Data...';
            form.submit();
        });
    }

    if (btnReset) {
        btnReset.addEventListener('click', function () {
            state.isConfirmed = false;
            state.nisnDuplicate = false;
            state.lastCheckedNisn = '';
            state.errors = {};
            clearDraft();
            setTimeout(function () {
                syncStateFromForm();
                updateProgress();
                form.querySelectorAll('.is-valid, .is-invalid').forEach(function (el) {
                    el.classList.remove('is-valid', 'is-invalid');
                });
                if (errorJenisKelamin) errorJenisKelamin.classList.add('d-none');
                renderAlertSummary();
                renderJurusanPreview('');
                renderNisnCounter('');
                if (namaFeedback) {
                    namaFeedback.textContent = 'Masukkan nama lengkap sesuai ijazah/akta kelahiran.';
                    namaFeedback.className = 'form-text text-muted';
                }
                if (nisnKeyupStatus) {
                    nisnKeyupStatus.textContent = 'Wajib tepat 10 digit angka (disimpan sebagai teks).';
                    nisnKeyupStatus.className = 'form-text text-muted';
                }
                if (noHpKeyupStatus) {
                    noHpKeyupStatus.textContent = 'Contoh: 081234567890 (10–15 digit angka).';
                    noHpKeyupStatus.className = 'form-text text-muted';
                }
            }, 0);
        });
    }

    // =========================================================================
    // 5. EVENT ONSUBMIT — Mencegah pengiriman form jika tidak valid / belum konfirmasi
    // =========================================================================
    form.addEventListener('submit', function (event) {
        if (state.isConfirmed) {
            return;
        }

        event.preventDefault();

        const isValid = validateAll();
        renderAllFieldValidities();
        renderAlertSummary();

        if (!isValid) {
            focusFirstErrorField();
            return;
        }

        // Jika valid namun user menekan Enter langsung, tampilkan Modal Konfirmasi terlebih dahulu
        renderModalSummary();
        if (modalInstance) {
            modalInstance.show();
        }
    });

    // Inisialisasi awal (pulihkan draft bila tidak ada old_input dari server)
    restoreDraftIfAvailable();
    syncStateFromForm();
    renderNisnCounter(state.values.nisn);
    renderJurusanPreview(state.values.jurusan);
    renderNilaiQualification();
    updateProgress();
})();
