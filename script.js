/**
 * Estimasi Biaya BBM - Interaksi & validasi sisi klien
 *
 * Catatan: PHP tetap memvalidasi ulang semua input di server.
 * JavaScript di sini membuat pengalaman pengguna lebih cepat
 * (pesan error langsung tampil tanpa memuat ulang halaman).
 */

(function () {
    'use strict';

    var form = document.getElementById('bbm-form');
    if (!form) {
        return;
    }

    var vehicleSelect = document.getElementById('vehicle');
    var distanceInput = document.getElementById('distance');
    var consumptionInput = document.getElementById('consumption');
    var priceInput = document.getElementById('price');
    var pricePreview = document.getElementById('price-preview');
    var resetButton = document.getElementById('reset-btn');
    var resultSection = document.getElementById('hasil');

    var fields = {
        vehicle: vehicleSelect,
        distance: distanceInput,
        consumption: consumptionInput,
        price: priceInput
    };

    // ------------------------------------------------------------
    // Utilitas
    // ------------------------------------------------------------

    /** Ambil pesan error yang sudah dirender PHP untuk suatu field. */
    function getErrorElement(name) {
        return form.querySelector('.field-error[data-error-for="' + name + '"]');
    }

    /** Tampilkan / sembunyikan pesan error pada field. */
    function setError(name, message) {
        var input = fields[name];
        var errorEl = getErrorElement(name);

        if (input) {
            input.classList.toggle('is-invalid', Boolean(message));
            input.setAttribute('aria-invalid', message ? 'true' : 'false');
        }

        if (!errorEl) {
            if (!message) {
                return;
            }
            // Buat elemen error baru jika belum ada
            errorEl = document.createElement('p');
            errorEl.className = 'field-error';
            errorEl.setAttribute('data-error-for', name);
            errorEl.setAttribute('role', 'alert');

            if (input && input.closest('.field')) {
                input.closest('.field').appendChild(errorEl);
            }
        }

        errorEl.textContent = message || '';
        errorEl.hidden = !message;
    }

    /** Hapus seluruh pesan error. */
    function clearErrors() {
        Object.keys(fields).forEach(function (name) {
            setError(name, '');
        });
    }

    /** Format angka gaya Indonesia untuk pratinjau harga. */
    function formatRibuan(value) {
        return 'Rp' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value);
    }

    /** Baca nilai angka; kembalikan null jika kosong / bukan angka. */
    function readNumber(input) {
        var raw = input.value.trim();
        if (raw === '') {
            return null;
        }

        // Tolak format yang bukan angka biasa (mis. "10.000" atau "1e5")
        if (!/^-?(\d+(\.\d+)?|\.\d+)$/.test(raw)) {
            return NaN;
        }

        return Number(raw);
    }

    // ------------------------------------------------------------
    // Pratinjau harga BBM dalam format Rupiah
    // ------------------------------------------------------------
    function updatePricePreview() {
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

    // ------------------------------------------------------------
    // Konsumsi BBM otomatis mengikuti pilihan kendaraan
    // ------------------------------------------------------------
    function applyVehicleConsumption() {
        var option = vehicleSelect.options[vehicleSelect.selectedIndex];
        var value = option ? option.getAttribute('data-consumption') : '';

        if (option && option.value === 'lainnya') {
            // Kendaraan lainnya: pengguna mengisi konsumsi manual
            consumptionInput.value = '';
        } else if (value !== null && value !== '') {
            consumptionInput.value = value;
        }

        setError('consumption', '');
        setError('vehicle', '');
    }

    // ------------------------------------------------------------
    // Validasi lengkap sebelum form dikirim ke PHP
    // ------------------------------------------------------------
    function validateForm() {
        clearErrors();

        var isValid = true;
        var firstInvalid = null;

        function fail(name, message) {
            setError(name, message);
            isValid = false;
            if (!firstInvalid) {
                firstInvalid = fields[name];
            }
        }

        // Kendaraan
        if (!vehicleSelect.value) {
            fail('vehicle', 'Silakan pilih jenis kendaraan.');
        }

        // Jarak
        var distance = readNumber(distanceInput);
        if (distanceInput.value.trim() === '') {
            fail('distance', 'Jarak perjalanan wajib diisi.');
        } else if (distance === null || Number.isNaN(distance)) {
            fail('distance', 'Jarak harus berupa angka yang valid.');
        } else if (distance <= 0) {
            fail('distance', 'Jarak harus lebih besar dari 0 km.');
        }

        // Konsumsi BBM
        var consumption = readNumber(consumptionInput);
        if (consumptionInput.value.trim() === '') {
            fail('consumption', 'Konsumsi BBM wajib diisi.');
        } else if (consumption === null || Number.isNaN(consumption)) {
            fail('consumption', 'Konsumsi BBM harus berupa angka yang valid.');
        } else if (consumption <= 0) {
            fail('consumption', 'Konsumsi BBM harus lebih besar dari 0 km/liter.');
        }

        // Harga BBM
        var price = readNumber(priceInput);
        if (priceInput.value.trim() === '') {
            fail('price', 'Harga BBM per liter wajib diisi.');
        } else if (price === null || Number.isNaN(price)) {
            fail('price', 'Harga BBM harus berupa angka yang valid.');
        } else if (price <= 0) {
            fail('price', 'Harga BBM harus lebih besar dari 0.');
        }

        if (!isValid && firstInvalid) {
            firstInvalid.focus();
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        return isValid;
    }

    // ------------------------------------------------------------
    // Event listener
    // ------------------------------------------------------------
    vehicleSelect.addEventListener('change', applyVehicleConsumption);

    priceInput.addEventListener('input', updatePricePreview);

    // Hapus error suatu field saat pengguna mulai memperbaikinya
    Object.keys(fields).forEach(function (name) {
        var input = fields[name];
        var eventName = input.tagName === 'SELECT' ? 'change' : 'input';

        input.addEventListener(eventName, function () {
            if (input.classList.contains('is-invalid')) {
                setError(name, '');
            }
        });
    });

    form.addEventListener('submit', function (event) {
        if (!validateForm()) {
            event.preventDefault();
        }
    });

    // Reset: kosongkan isian dan hilangkan hasil perhitungan
    if (resetButton) {
        resetButton.addEventListener('click', function (event) {
            event.preventDefault();

            vehicleSelect.value = 'matic';
            distanceInput.value = '';
            consumptionInput.value =
                vehicleSelect.options[vehicleSelect.selectedIndex].getAttribute('data-consumption') || '45';
            priceInput.value = '';
            priceInput.defaultValue = '';
            distanceInput.defaultValue = '';

            var tripSekali = document.getElementById('trip-sekali');
            if (tripSekali) {
                tripSekali.checked = true;
            }

            clearErrors();
            updatePricePreview();

            if (resultSection) {
                resultSection.remove();
                resultSection = null;
            }

            distanceInput.focus();
        });
    }

    // Inisialisasi tampilan awal
    updatePricePreview();

    // Saat halaman dimuat dengan hasil dari PHP, arahkan fokus ke hasil
    if (resultSection) {
        window.setTimeout(function () {
            resultSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            resultSection.focus({ preventScroll: true });
        }, 250);
    }
})();
