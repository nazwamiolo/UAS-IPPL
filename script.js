/**
 * Estimasi Biaya BBM - Interaksi & validasi sisi klien
 *
 * PHP tetap memvalidasi ulang semua input di server dengan aturan yang sama.
 * JavaScript di sini membuat pengalaman pengguna lebih cepat: pesan error
 * langsung tampil tanpa memuat ulang halaman, konsumsi terisi otomatis,
 * harga dipratinjau dalam format Rupiah, dan reset mengembalikan kondisi awal.
 */

(function () {
    'use strict';

    var JARAK_MIN = 1;
    var JARAK_MAX = 1000;
    var NAMA_MAKS = 60;

    // ------------------------------------------------------------
    // Utilitas validasi (aturan sama dengan lib/functions.php)
    // ------------------------------------------------------------
    function readNumber(input) {
        var raw = input.value.trim();
        if (raw === '') {
            return null;
        }

        // Tolak format yang bukan angka biasa (mis. "1e5" atau teks)
        if (!/^-?(\d+(\.\d+)?|\.\d+)$/.test(raw)) {
            return NaN;
        }

        return Number(raw);
    }

    function pesanNama(raw) {
        var nilai = raw.trim();
        if (nilai === '') {
            return 'Nama kendaraan wajib diisi.';
        }
        if (Array.from(nilai).length > NAMA_MAKS) {
            return 'Nama kendaraan maksimal ' + NAMA_MAKS + ' karakter.';
        }
        return '';
    }

    function pesanJarak(input) {
        var raw = input.value.trim();
        if (raw === '') {
            return 'Jarak perjalanan wajib diisi.';
        }

        var angka = readNumber(input);
        if (angka === null || Number.isNaN(angka)) {
            return 'Jarak harus berupa angka yang valid.';
        }
        if (angka < JARAK_MIN) {
            return 'Jarak perjalanan minimal 1 km.';
        }
        if (angka > JARAK_MAX) {
            return 'Jarak perjalanan maksimal 1.000 km.';
        }
        return '';
    }

    function pesanKonsumsi(input) {
        var raw = input.value.trim();
        if (raw === '') {
            return 'Konsumsi BBM wajib diisi.';
        }

        var angka = readNumber(input);
        if (angka === null || Number.isNaN(angka)) {
            return 'Konsumsi BBM harus berupa angka yang valid.';
        }
        if (angka <= 0) {
            return 'Konsumsi BBM harus lebih besar dari 0 km/liter.';
        }
        return '';
    }

    function pesanHarga(input) {
        var raw = input.value.trim();
        if (raw === '') {
            return 'Harga BBM per liter wajib diisi.';
        }

        var angka = readNumber(input);
        if (angka === null || Number.isNaN(angka)) {
            return 'Harga BBM harus berupa angka yang valid.';
        }
        if (angka <= 0) {
            return 'Harga BBM harus lebih besar dari 0.';
        }
        return '';
    }

    function formatRibuan(value) {
        return 'Rp' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value);
    }

    // ------------------------------------------------------------
    // Utilitas tampilan error & pratinjau harga
    // ------------------------------------------------------------
    function getFieldContainer(form, name) {
        var errorEl = form.querySelector('.field-error[data-error-for="' + name + '"]');
        if (errorEl) {
            return errorEl.closest('.field');
        }

        var input = form.querySelector('[name="' + name + '"]');
        return input ? input.closest('.field') : null;
    }

    function setError(form, fields, name, message) {
        var input = fields[name] || null;
        var errorEl = form.querySelector('.field-error[data-error-for="' + name + '"]');

        if (input) {
            input.classList.toggle('is-invalid', Boolean(message));
            input.setAttribute('aria-invalid', message ? 'true' : 'false');
        }

        if (!errorEl) {
            if (!message) {
                return;
            }
            errorEl = document.createElement('p');
            errorEl.className = 'field-error';
            errorEl.setAttribute('data-error-for', name);
            errorEl.setAttribute('role', 'alert');

            var container = getFieldContainer(form, name);
            if (container) {
                container.appendChild(errorEl);
            }
        }

        errorEl.textContent = message || '';
        errorEl.hidden = !message;
    }

    function clearErrors(form, fields) {
        Object.keys(fields).forEach(function (name) {
            setError(form, fields, name, '');
        });
    }

    function setFormAlert(form, show) {
        var alertEl = form.querySelector('.js-form-alert');
        if (alertEl) {
            alertEl.hidden = !show;
        }
    }

    function refreshFormAlert(form) {
        if (!form.querySelector('.is-invalid')) {
            setFormAlert(form, false);
        }
    }

    function updatePricePreview(priceInput, pricePreview) {
        if (!pricePreview) {
            return;
        }

        var value = readNumber(priceInput);
        if (value !== null && Number.isFinite(value) && value > 0) {
            pricePreview.textContent = 'Pratinjau: ' + formatRibuan(value) + ' per liter';
        } else {
            pricePreview.textContent = 'Masukkan harga, misalnya 10000.';
        }
    }

    function scrollToSection(section) {
        if (!section) {
            return;
        }
        window.setTimeout(function () {
            section.scrollIntoView({ behavior: 'smooth', block: 'start' });
            section.focus({ preventScroll: true });
        }, 250);
    }

    // ============================================================
    // FITUR 1 - Kalkulator Estimasi Biaya BBM
    // ============================================================
    var calcForm = document.getElementById('bbm-form');

    if (calcForm) {
        (function initCalculator(form) {
            var fields = {
                name: document.getElementById('name'),
                vehicle: document.getElementById('vehicle'),
                distance: document.getElementById('distance'),
                consumption: document.getElementById('consumption'),
                price: document.getElementById('price')
            };
            var pricePreview = document.getElementById('price-preview');
            var resetButton = document.getElementById('reset-btn');
            var resultSection = document.getElementById('hasil');

            function applyVehicleConsumption() {
                var option = fields.vehicle.options[fields.vehicle.selectedIndex];
                var value = option ? option.getAttribute('data-consumption') : '';

                if (option && option.value === 'lainnya') {
                    fields.consumption.value = '';
                } else if (value !== null && value !== '') {
                    fields.consumption.value = value;
                }

                setError(form, fields, 'consumption', '');
                setError(form, fields, 'vehicle', '');
                refreshFormAlert(form);
            }

            function validateForm() {
                clearErrors(form, fields);
                setFormAlert(form, false);

                var isValid = true;
                var firstInvalid = null;

                function fail(name, message) {
                    if (!message) {
                        return;
                    }
                    setError(form, fields, name, message);
                    isValid = false;
                    if (!firstInvalid && fields[name]) {
                        firstInvalid = fields[name];
                    }
                }

                if (!fields.vehicle.value) {
                    fail('vehicle', 'Silakan pilih jenis kendaraan.');
                }

                fail('name', pesanNama(fields.name.value));
                fail('distance', pesanJarak(fields.distance));
                fail('consumption', pesanKonsumsi(fields.consumption));
                fail('price', pesanHarga(fields.price));

                if (!isValid) {
                    setFormAlert(form, true);
                    if (firstInvalid) {
                        firstInvalid.focus();
                        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }

                return isValid;
            }

            fields.vehicle.addEventListener('change', applyVehicleConsumption);
            fields.price.addEventListener('input', function () {
                updatePricePreview(fields.price, pricePreview);
            });

            Object.keys(fields).forEach(function (name) {
                var input = fields[name];
                var eventName = input.tagName === 'SELECT' ? 'change' : 'input';

                input.addEventListener(eventName, function () {
                    if (input.classList.contains('is-invalid')) {
                        setError(form, fields, name, '');
                    }
                    refreshFormAlert(form);
                });
            });

            form.addEventListener('submit', function (event) {
                if (!validateForm()) {
                    event.preventDefault();
                }
            });

            // Reset: kosongkan isian, kembalikan bawaan, hilangkan hasil
            if (resetButton) {
                resetButton.addEventListener('click', function (event) {
                    event.preventDefault();

                    fields.name.value = '';
                    fields.vehicle.value = 'matic';
                    fields.distance.value = '';
                    fields.distance.defaultValue = '';
                    fields.consumption.value =
                        fields.vehicle.options[fields.vehicle.selectedIndex].getAttribute('data-consumption') || '45';
                    fields.price.value = '';
                    fields.price.defaultValue = '';

                    var tripSekali = document.getElementById('trip-sekali');
                    if (tripSekali) {
                        tripSekali.checked = true;
                    }

                    clearErrors(form, fields);
                    setFormAlert(form, false);
                    updatePricePreview(fields.price, pricePreview);

                    if (resultSection) {
                        resultSection.remove();
                        resultSection = null;
                    }

                    fields.distance.focus();
                });
            }

            updatePricePreview(fields.price, pricePreview);
            scrollToSection(resultSection);
        })(calcForm);
    }

    // ============================================================
    // FITUR 3 - Perbandingan Dua Kendaraan
    // ============================================================
    var compareForm = document.getElementById('compare-form');

    if (compareForm) {
        (function initCompare(form) {
            var fields = {
                name_a: document.getElementById('name_a'),
                vehicle_a: document.getElementById('vehicle_a'),
                consumption_a: document.getElementById('consumption_a'),
                name_b: document.getElementById('name_b'),
                vehicle_b: document.getElementById('vehicle_b'),
                consumption_b: document.getElementById('consumption_b'),
                distance: document.getElementById('distance'),
                price: document.getElementById('price')
            };
            var pricePreview = document.getElementById('price-preview');
            var resetButton = document.getElementById('compare-reset-btn');
            var resultSection = document.getElementById('hasil-perbandingan');

            function applyConsumption(sisi) {
                var select = fields['vehicle_' + sisi];
                var consumption = fields['consumption_' + sisi];
                var option = select.options[select.selectedIndex];
                var value = option ? option.getAttribute('data-consumption') : '';

                if (option && option.value === 'lainnya') {
                    consumption.value = '';
                } else if (value !== null && value !== '') {
                    consumption.value = value;
                }

                setError(form, fields, 'consumption_' + sisi, '');
                setError(form, fields, 'vehicle_' + sisi, '');
                refreshFormAlert(form);
            }

            function validateForm() {
                clearErrors(form, fields);
                setFormAlert(form, false);

                var isValid = true;
                var firstInvalid = null;

                function fail(name, message) {
                    if (!message) {
                        return;
                    }
                    setError(form, fields, name, message);
                    isValid = false;
                    if (!firstInvalid && fields[name]) {
                        firstInvalid = fields[name];
                    }
                }

                ['a', 'b'].forEach(function (sisi) {
                    var label = 'Kendaraan ' + sisi.toUpperCase() + ': ';

                    if (!fields['vehicle_' + sisi].value) {
                        fail('vehicle_' + sisi, label + 'Silakan pilih jenis kendaraan.');
                    }
                    fail('name_' + sisi, pesanNama(fields['name_' + sisi].value) ? label + pesanNama(fields['name_' + sisi].value) : '');
                    var errKonsumsi = pesanKonsumsi(fields['consumption_' + sisi]);
                    fail('consumption_' + sisi, errKonsumsi ? label + errKonsumsi : '');
                });

                fail('distance', pesanJarak(fields.distance));
                fail('price', pesanHarga(fields.price));

                if (!isValid) {
                    setFormAlert(form, true);
                    if (firstInvalid) {
                        firstInvalid.focus();
                        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }

                return isValid;
            }

            fields.vehicle_a.addEventListener('change', function () {
                applyConsumption('a');
            });
            fields.vehicle_b.addEventListener('change', function () {
                applyConsumption('b');
            });
            fields.price.addEventListener('input', function () {
                updatePricePreview(fields.price, pricePreview);
            });

            Object.keys(fields).forEach(function (name) {
                var input = fields[name];
                var eventName = input.tagName === 'SELECT' ? 'change' : 'input';

                input.addEventListener(eventName, function () {
                    if (input.classList.contains('is-invalid')) {
                        setError(form, fields, name, '');
                    }
                    refreshFormAlert(form);
                });
            });

            form.addEventListener('submit', function (event) {
                if (!validateForm()) {
                    event.preventDefault();
                }
            });

            if (resetButton) {
                resetButton.addEventListener('click', function (event) {
                    event.preventDefault();

                    fields.name_a.value = '';
                    fields.vehicle_a.value = 'matic';
                    fields.consumption_a.value =
                        fields.vehicle_a.options[fields.vehicle_a.selectedIndex].getAttribute('data-consumption') || '45';
                    fields.name_b.value = '';
                    fields.vehicle_b.value = 'bebek';
                    fields.consumption_b.value =
                        fields.vehicle_b.options[fields.vehicle_b.selectedIndex].getAttribute('data-consumption') || '55';
                    fields.distance.value = '';
                    fields.distance.defaultValue = '';
                    fields.price.value = '';
                    fields.price.defaultValue = '';

                    var tripSekali = document.getElementById('banding-trip-sekali');
                    if (tripSekali) {
                        tripSekali.checked = true;
                    }

                    clearErrors(form, fields);
                    setFormAlert(form, false);
                    updatePricePreview(fields.price, pricePreview);

                    if (resultSection) {
                        resultSection.remove();
                        resultSection = null;
                    }

                    fields.name_a.focus();
                });
            }

            updatePricePreview(fields.price, pricePreview);
            scrollToSection(resultSection);
        })(compareForm);
    }

    // ============================================================
    // Konfirmasi aksi hapus (form dengan atribut data-confirm)
    // ============================================================
    var confirmForms = document.querySelectorAll('form[data-confirm]');
    Array.prototype.forEach.call(confirmForms, function (confirmForm) {
        confirmForm.addEventListener('submit', function (event) {
            var message = confirmForm.getAttribute('data-confirm');
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
})();
