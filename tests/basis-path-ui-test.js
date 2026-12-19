/**
 * Pengujian Basis Path Testing untuk fungsi hitungEstimasiBBM()
 * melalui antarmuka aplikasi (Chrome DevTools Protocol).
 *
 * Prasyarat:
 *   1. Aplikasi berjalan di http://127.0.0.1:8010
 *      (php -S 127.0.0.1:8010 -t estimasi-biaya-bbm)
 *   2. Node.js 22+ (WebSocket dan fetch bawaan)
 *   3. Google Chrome terpasang (atau atur CHROME_PATH)
 *
 * Cara menjalankan:
 *   node tests/basis-path-ui-test.js
 *   node tests/basis-path-ui-test.js --base-url=http://localhost/estimasi-biaya-bbm
 *   node tests/basis-path-ui-test.js --chrome="C:/path/ke/chrome.exe"
 *
 * Catatan metode:
 *   - Semua kolom form diisi lewat DOM halaman (event input/change).
 *   - Form dikirim dengan HTMLFormElement.submit() agar validasi JavaScript
 *     tidak menghentikan request. Dengan begitu percabangan di fungsi PHP
 *     hitungEstimasiBBM() benar-benar dieksekusi di server.
 *   - Hasil aktual dibaca dari halaman yang dirender server, lalu setiap
 *     kasus disimpan sebagai screenshot bukti-pengujian-uas/jalur-N.png.
 */

'use strict';

const fs = require('fs');
const http = require('http');
const os = require('os');
const path = require('path');
const { spawn } = require('child_process');

const ROOT = path.resolve(__dirname, '..');
const OUTPUT_FILE = path.join(__dirname, 'hasil_basis_path.json');
const BUKTI_DIR = path.join(ROOT, 'bukti-pengujian-uas');

const DASAR = {
    nama: 'Basis Path',
    jenis: 'matic',
    jarak: '60',
    konsumsi: '40',
    harga: '10000',
    perjalanan: 'sekali',
};

const AWAL = 'N1 → N2 → N3(F) → N5(F) → N7(F)';

const CASES = [
    {
        jalur: 1,
        nodes: `${AWAL} → N6(F) → N7(F) → N8(F) → N9(F) → N10(F) → N11(F) → N12(F) → N13 → N14(F) → N16 → N17 → N18`,
        cabang: 'Semua kondisi valid; perjalanan sekali jalan',
        input: 'Basis Path, Motor Matic, 60 km, 40 km/liter, Rp10.000, Sekali Jalan',
        form: { ...DASAR },
        harap: 'terima',
        cek: { jarakTotal: '60 km', konsumsi: '40 km/liter', perjalanan: 'Sekali Jalan', liter: '1,5 liter', biaya: 'Rp15.000' },
        expected: 'Diterima. Jarak total 60 km; kebutuhan BBM 1,5 liter; total biaya Rp15.000.',
    },
    {
        jalur: 2,
        nodes: `${AWAL} → N6(F) → N7(F) → N8(F) → N9(F) → N10(F) → N11(F) → N12(F) → N13 → N14(T) → N15 → N16 → N17 → N18`,
        cabang: 'Kondisi perjalanan = pulang (true)',
        input: 'Basis Path, Motor Matic, 60 km, 40 km/liter, Rp10.000, Pulang-Pergi',
        form: { ...DASAR, perjalanan: 'pulang' },
        harap: 'terima',
        cek: { jarakTotal: '120 km', konsumsi: '40 km/liter', perjalanan: 'Pulang-Pergi', liter: '3 liter', biaya: 'Rp30.000' },
        expected: 'Diterima. Jarak total 120 km; kebutuhan BBM 3 liter; total biaya Rp30.000.',
    },
    {
        jalur: 3,
        nodes: 'N1 → N2 → N3(T) → N18',
        cabang: 'nama kosong (true)',
        input: 'Nama kosong, Motor Matic, 60 km, 40 km/liter, Rp10.000, Sekali Jalan',
        form: { ...DASAR, nama: '' },
        harap: 'tolak',
        field: 'name',
        pesan: 'Nama kendaraan wajib diisi.',
        expected: 'Ditolak dengan pesan "Nama kendaraan wajib diisi."',
    },
    {
        jalur: 4,
        nodes: 'N1 → N2 → N3(F) → N4(T) → N18',
        cabang: 'panjang nama > 60 karakter (true)',
        input: 'Nama 61 karakter, Motor Matic, 60 km, 40 km/liter, Rp10.000, Sekali Jalan',
        form: { ...DASAR, nama: 'A'.repeat(61) },
        harap: 'tolak',
        field: 'name',
        pesan: 'Nama kendaraan maksimal 60 karakter.',
        expected: 'Ditolak dengan pesan "Nama kendaraan maksimal 60 karakter."',
    },
    {
        jalur: 5,
        nodes: 'N1 → N2 → N3(F) → N4(F) → N5(T) → N18',
        cabang: 'jenis kendaraan tidak dikenal (true)',
        input: 'Basis Path, jenis kendaraan "kapal", 60 km, 40 km/liter, Rp10.000, Sekali Jalan',
        form: { ...DASAR, jenis: 'kapal' },
        harap: 'tolak',
        field: 'vehicle',
        pesan: 'Silakan pilih jenis kendaraan.',
        expected: 'Ditolak dengan pesan "Silakan pilih jenis kendaraan."',
    },
    {
        jalur: 6,
        nodes: `${AWAL} → N6(T) → N18`,
        cabang: 'jarak kosong (true)',
        input: 'Basis Path, Motor Matic, jarak kosong, 40 km/liter, Rp10.000, Sekali Jalan',
        form: { ...DASAR, jarak: '' },
        harap: 'tolak',
        field: 'distance',
        pesan: 'Jarak perjalanan wajib diisi.',
        expected: 'Ditolak dengan pesan "Jarak perjalanan wajib diisi."',
    },
    {
        jalur: 7,
        nodes: 'N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(T) → N18',
        cabang: 'jarak bukan angka (true)',
        input: 'Basis Path, Motor Matic, jarak "abc", 40 km/liter, Rp10.000, Sekali Jalan',
        form: { ...DASAR, jarak: 'abc' },
        harap: 'tolak',
        field: 'distance',
        pesan: 'Jarak harus berupa angka yang valid.',
        expected: 'Ditolak dengan pesan "Jarak harus berupa angka yang valid."',
    },
    {
        jalur: 8,
        nodes: 'N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(F) → N8(T) → N18',
        cabang: 'jarak < 1 km (true)',
        input: 'Basis Path, Motor Matic, 0 km, 40 km/liter, Rp10.000, Sekali Jalan',
        form: { ...DASAR, jarak: '0' },
        harap: 'tolak',
        field: 'distance',
        pesan: 'Jarak perjalanan minimal 1 km.',
        expected: 'Ditolak dengan pesan "Jarak perjalanan minimal 1 km."',
    },
    {
        jalur: 9,
        nodes: 'N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(F) → N8(F) → N9(T) → N18',
        cabang: 'jarak > 1.000 km (true)',
        input: 'Basis Path, Motor Matic, 1001 km, 40 km/liter, Rp10.000, Sekali Jalan',
        form: { ...DASAR, jarak: '1001' },
        harap: 'tolak',
        field: 'distance',
        pesan: 'Jarak perjalanan maksimal 1.000 km.',
        expected: 'Ditolak dengan pesan "Jarak perjalanan maksimal 1.000 km."',
    },
    {
        jalur: 10,
        nodes: 'N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(F) → N8(F) → N9(F) → N10(T) → N18',
        cabang: 'jenis perjalanan tidak dikirim (true)',
        input: 'Basis Path, Motor Matic, 60 km, 40 km/liter, Rp10.000, tanpa pilihan perjalanan',
        form: { ...DASAR, perjalanan: '' },
        harap: 'tolak',
        field: 'trip',
        pesan: 'Silakan pilih jenis perjalanan.',
        expected: 'Ditolak dengan pesan "Silakan pilih jenis perjalanan."',
    },
    {
        jalur: 11,
        nodes: 'N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(F) → N8(F) → N9(F) → N10(F) → N11(T) → N18',
        cabang: 'konsumsi BBM tidak valid (true)',
        input: 'Basis Path, Motor Matic, 60 km, konsumsi 0 km/liter, Rp10.000, Sekali Jalan',
        form: { ...DASAR, konsumsi: '0' },
        harap: 'tolak',
        field: 'consumption',
        pesan: 'Konsumsi BBM harus lebih besar dari 0 km/liter.',
        expected: 'Ditolak dengan pesan "Konsumsi BBM harus lebih besar dari 0 km/liter."',
    },
    {
        jalur: 12,
        nodes: 'N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(F) → N8(F) → N9(F) → N10(F) → N11(F) → N12(T) → N18',
        cabang: 'harga BBM tidak valid (true)',
        input: 'Basis Path, Motor Matic, 60 km, 40 km/liter, harga Rp0, Sekali Jalan',
        form: { ...DASAR, harga: '0' },
        harap: 'tolak',
        field: 'price',
        pesan: 'Harga BBM harus lebih besar dari 0.',
        expected: 'Ditolak dengan pesan "Harga BBM harus lebih besar dari 0."',
    },
];

// ------------------------------------------------------------------
// Argumen & utilitas
// ------------------------------------------------------------------
function argValue(nama, bawaan) {
    const prefix = `--${nama}=`;
    const arg = process.argv.find((item) => item.startsWith(prefix));
    return arg ? arg.slice(prefix.length) : bawaan;
}

const BASE_URL = argValue('base-url', process.env.BBM_BASE_URL || 'http://127.0.0.1:8010').replace(/\/+$/, '');
const CHROME_PATH = argValue('chrome', process.env.CHROME_PATH || '');

function findChrome() {
    const kandidat = [
        CHROME_PATH,
        'C:/Program Files/Google/Chrome/Application/chrome.exe',
        'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
        path.join(process.env.LOCALAPPDATA || '', 'Google/Chrome/Application/chrome.exe'),
        '/usr/bin/google-chrome',
        '/usr/bin/chromium',
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    ].filter(Boolean);

    for (const file of kandidat) {
        if (fs.existsSync(file)) {
            return file;
        }
    }

    throw new Error('Google Chrome tidak ditemukan. Atur environment CHROME_PATH atau pakai --chrome="path".');
}

function delay(ms) {
    return new Promise((resolve) => setTimeout(resolve, ms));
}

function httpRequest(url, method = 'GET', timeoutMs = 3000) {
    return new Promise((resolve, reject) => {
        const req = http.request(url, { method, headers: { Connection: 'close' } }, (res) => {
            let body = '';
            res.setEncoding('utf8');
            res.on('data', (chunk) => {
                body += chunk;
            });
            res.on('end', () => {
                resolve({ status: res.statusCode || 0, body });
            });
        });
        req.setTimeout(timeoutMs, () => req.destroy(new Error('Waktu permintaan habis.')));
        req.on('error', reject);
        req.end();
    });
}

async function httpJson(url, method = 'GET') {
    const res = await httpRequest(url, method);
    if (res.status < 200 || res.status >= 300) {
        throw new Error(`HTTP ${res.status} dari ${url}`);
    }
    return JSON.parse(res.body);
}

// ------------------------------------------------------------------
// Klien CDP sederhana
// ------------------------------------------------------------------
class CDP {
    constructor(wsUrl) {
        this.wsUrl = wsUrl;
        this.nextId = 0;
        this.pending = new Map();
        this.waiters = new Map();
    }

    connect() {
        return new Promise((resolve, reject) => {
            this.ws = new WebSocket(this.wsUrl);

            this.ws.addEventListener('open', () => resolve());
            this.ws.addEventListener('error', () => reject(new Error('Gagal terhubung ke WebSocket Chrome.')));
            this.ws.addEventListener('message', (event) => {
                let msg;
                try {
                    msg = JSON.parse(event.data);
                } catch (error) {
                    return;
                }

                if (msg.id && this.pending.has(msg.id)) {
                    const { resolve: ok, reject: fail } = this.pending.get(msg.id);
                    this.pending.delete(msg.id);
                    if (msg.error) {
                        fail(new Error(`${msg.error.message} (${msg.error.code})`));
                    } else {
                        ok(msg.result);
                    }
                    return;
                }

                if (msg.method && this.waiters.has(msg.method)) {
                    const daftar = this.waiters.get(msg.method);
                    this.waiters.delete(msg.method);
                    daftar.forEach((fn) => fn(msg.params));
                } else if (msg.method === 'Page.loadEventFired') {
                    const daftar = this.waiters.get('__load') || [];
                    this.waiters.delete('__load');
                    daftar.forEach((fn) => fn(msg.params));
                }
            });
        });
    }

    send(method, params = {}) {
        return new Promise((resolve, reject) => {
            const id = ++this.nextId;
            this.pending.set(id, { resolve, reject });
            this.ws.send(JSON.stringify({ id, method, params }));
        });
    }

    once(method, timeoutMs = 15000) {
        return new Promise((resolve, reject) => {
            const timer = setTimeout(() => {
                const daftar = this.waiters.get(method) || [];
                this.waiters.set(method, daftar.filter((fn) => fn !== selesai));
                reject(new Error(`Waktu habis menunggu event ${method}.`));
            }, timeoutMs);

            const selesai = (params) => {
                clearTimeout(timer);
                resolve(params);
            };

            const daftar = this.waiters.get(method) || [];
            daftar.push(selesai);
            this.waiters.set(method, daftar);
        });
    }

    async evaluate(expression) {
        const hasil = await this.send('Runtime.evaluate', {
            expression,
            returnByValue: true,
            awaitPromise: true,
        });

        if (hasil.exceptionDetails) {
            const detail = hasil.exceptionDetails;
            throw new Error(detail.exception?.description || detail.text || 'Terjadi error JavaScript di halaman.');
        }

        return hasil.result ? hasil.result.value : undefined;
    }

    close() {
        try {
            this.ws.close();
        } catch (error) {
            // Abaikan error saat menutup koneksi.
        }
    }
}

async function tungguSelector(cdp, selector, timeoutMs = 10000) {
    const batas = Date.now() + timeoutMs;

    while (Date.now() < batas) {
        try {
            const ada = await cdp.evaluate(`Boolean(document.querySelector(${JSON.stringify(selector)}))`);
            if (ada) {
                return;
            }
        } catch (error) {
            // Konteks halaman sedang berganti karena navigasi; coba lagi.
        }
        await delay(120);
    }

    throw new Error(`Elemen ${selector} tidak muncul dalam ${timeoutMs} ms.`);
}

const JS_STATE = `(() => {
    const hasil = document.getElementById('hasil');
    const items = {};
    const errors = {};

    if (hasil) {
        hasil.querySelectorAll('.result-item').forEach((item) => {
            const label = item.querySelector('dt');
            const value = item.querySelector('dd');
            if (label && value) {
                items[label.textContent.trim()] = value.textContent.trim().replace(/\\s+/g, ' ');
            }
        });
    }

    document.querySelectorAll('.field-error').forEach((el) => {
        const field = el.getAttribute('data-error-for');
        if (field) {
            errors[field] = el.textContent.trim().replace(/\\s+/g, ' ');
        }
    });

    return {
        siap: document.readyState,
        url: location.href,
        hasResult: Boolean(hasil),
        biaya: hasil ? hasil.querySelector('.result-hero-value').textContent.trim() : '',
        liter: hasil ? hasil.querySelector('.result-hero-sub strong').textContent.trim() : '',
        items,
        errors,
        topAlert: (() => {
            const alert = document.querySelector('#kalkulator > .alert-error');
            return alert ? alert.textContent.trim().replace(/\\s+/g, ' ') : '';
        })(),
    };
})()`;

async function ambilState(cdp, timeoutMs = 10000) {
    const batas = Date.now() + timeoutMs;
    let state = null;

    while (Date.now() < batas) {
        try {
            state = await cdp.evaluate(JS_STATE);
            if (state.siap === 'complete') {
                return state;
            }
        } catch (error) {
            // Halaman sedang dimuat ulang setelah POST; coba lagi.
        }
        await delay(150);
    }

    if (state === null) {
        throw new Error('Tidak dapat membaca keadaan halaman setelah POST.');
    }

    return state;
}

async function screenshot(cdp, file) {
    const tinggi = await cdp.evaluate('Math.max(document.documentElement.scrollHeight, 900)');
    await cdp.send('Emulation.setDeviceMetricsOverride', {
        width: 1280,
        height: Math.min(Math.max(tinggi, 900), 4000),
        deviceScaleFactor: 1,
        mobile: false,
    });
    await delay(250);

    const shot = await cdp.send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true });
    fs.writeFileSync(file, Buffer.from(shot.data, 'base64'));

    await cdp.send('Emulation.setDeviceMetricsOverride', {
        width: 1280,
        height: 1000,
        deviceScaleFactor: 1,
        mobile: false,
    });
}

// ------------------------------------------------------------------
// Langkah pengujian satu jalur melalui antarmuka
// ------------------------------------------------------------------
async function jalankanKasus(cdp, kasus) {
    const siapMuat = cdp.once('Page.loadEventFired');
    await cdp.send('Page.navigate', { url: `${BASE_URL}/index.php` });
    await siapMuat;
    await tungguSelector(cdp, '#bbm-form');

    const form = kasus.form;

    const terisi = await cdp.evaluate(`(() => {
        const isi = (id, nilai) => {
            const el = document.getElementById(id);
            if (!el) {
                return;
            }
            el.focus();
            if (el.type === 'number' && !/^-?\\d*(\\.\\d*)?$/.test(String(nilai))) {
                el.type = 'text';
            }
            el.value = nilai;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        };

        isi('name', ${JSON.stringify(form.nama)});
        isi('distance', ${JSON.stringify(form.jarak)});

        if (${JSON.stringify(form.jenis)} !== '') {
            const select = document.getElementById('vehicle');
            const ada = Array.from(select.options).some((opt) => opt.value === ${JSON.stringify(form.jenis)});
            if (!ada) {
                const opt = document.createElement('option');
                opt.value = ${JSON.stringify(form.jenis)};
                opt.textContent = 'Jenis tidak dikenal';
                select.appendChild(opt);
            }
            isi('vehicle', ${JSON.stringify(form.jenis)});
        }

        isi('consumption', ${JSON.stringify(form.konsumsi)});
        isi('price', ${JSON.stringify(form.harga)});

        const radio = ${JSON.stringify(form.perjalanan)} === ''
            ? null
            : document.querySelector('input[name="trip"][value="' + ${JSON.stringify(form.perjalanan)} + '"]');

        if (radio) {
            radio.click();
        } else {
            document.querySelectorAll('input[name="trip"]').forEach((el) => {
                el.checked = false;
            });
        }

        return {
            name: document.getElementById('name').value,
            vehicle: document.getElementById('vehicle').value,
            distance: document.getElementById('distance').value,
            consumption: document.getElementById('consumption').value,
            price: document.getElementById('price').value,
            trip: document.querySelector('input[name="trip"]:checked') ? document.querySelector('input[name="trip"]:checked').value : ''
        };
    })()`);

    if (
        terisi.name !== form.nama ||
        terisi.vehicle !== form.jenis ||
        terisi.distance !== form.jarak ||
        terisi.consumption !== form.konsumsi ||
        terisi.price !== form.harga ||
        terisi.trip !== form.perjalanan
    ) {
        throw new Error(`Input jalur ${kasus.jalur} tidak terisi dengan benar: ${JSON.stringify(terisi)}`);
    }

    const siapKirim = cdp.once('Page.loadEventFired', 15000);
    await cdp.evaluate(`document.getElementById('bbm-form').submit()`);
    await siapKirim;
    await tungguSelector(cdp, '#bbm-form');

    return ambilState(cdp);
}

// ------------------------------------------------------------------
// Main
// ------------------------------------------------------------------
async function main() {
    let serverReady = false;
    try {
        const cek = await httpRequest(`${BASE_URL}/index.php`);
        serverReady = cek.status === 200;
    } catch (error) {
        serverReady = false;
    }

    if (!serverReady) {
        throw new Error(`Aplikasi tidak dapat diakses di ${BASE_URL}. Jalankan dulu: php -S 127.0.0.1:8010 -t estimasi-biaya-bbm`);
    }

    fs.mkdirSync(BUKTI_DIR, { recursive: true });

    const chromePath = findChrome();
    const port = 9300 + Math.floor(Math.random() * 500);
    const userDataDir = fs.mkdtempSync(path.join(os.tmpdir(), 'bbm-basis-path-chrome-'));

    const chrome = spawn(
        chromePath,
        [
            '--headless=new',
            '--disable-gpu',
            '--no-first-run',
            '--no-default-browser-check',
            '--disable-extensions',
            '--disable-background-networking',
            '--window-size=1280,1000',
            `--remote-debugging-port=${port}`,
            `--user-data-dir=${userDataDir}`,
            'about:blank',
        ],
        { stdio: 'ignore' }
    );

    let cdp = null;

    try {
        let versi = null;
        const batas = Date.now() + 20000;
        while (Date.now() < batas) {
            try {
                versi = await httpJson(`http://127.0.0.1:${port}/json/version`);
                break;
            } catch (error) {
                // Chrome belum siap.
            }
            await delay(200);
        }

        if (!versi) {
            throw new Error('Chrome tidak siap dalam 20 detik.');
        }

        let target;
        try {
            target = await httpJson(`http://127.0.0.1:${port}/json/new?about:blank`, 'PUT');
        } catch (error) {
            target = await httpJson(`http://127.0.0.1:${port}/json/new?about:blank`);
        }

        if (!target.webSocketDebuggerUrl) {
            throw new Error('Tidak mendapatkan WebSocket target Chrome.');
        }

        cdp = new CDP(target.webSocketDebuggerUrl);
        await cdp.connect();
        await cdp.send('Page.enable');
        await cdp.send('Runtime.enable');
        await cdp.send('Emulation.setDeviceMetricsOverride', {
            width: 1280,
            height: 1000,
            deviceScaleFactor: 1,
            mobile: false,
        });

        const hasilKasus = [];

        for (const kasus of CASES) {
            const state = await jalankanKasus(cdp, kasus);
            let status;
            let actual;
            let checks;

            if (kasus.harap === 'tolak') {
                const pesanAktual = state.errors[kasus.field] || '';
                const cocok = pesanAktual === kasus.pesan && !state.hasResult;

                status = cocok ? 'Lulus' : 'Gagal';
                actual = `Ditolak. Pesan pada kolom ${kasus.field}: "${pesanAktual}". Hasil perhitungan tidak ditampilkan.`;
                checks = { pesanAktual, pesanDiharapkan: kasus.pesan, cocok, hasilTidakTampil: !state.hasResult };
            } else {
                const { jarakTotal, konsumsi, perjalanan, liter, biaya } = kasus.cek;
                const cocok = state.hasResult
                    && Object.keys(state.errors).length === 0
                    && state.items['Jarak Total'] === jarakTotal
                    && state.items['Konsumsi BBM'] === konsumsi
                    && state.items['Jenis Perjalanan'] === perjalanan
                    && state.liter === liter
                    && state.biaya === biaya;

                status = cocok ? 'Lulus' : 'Gagal';
                actual = `Diterima. Jarak total ${state.items['Jarak Total'] || '-'}; kebutuhan BBM ${state.liter || '-'}; total biaya ${state.biaya || '-'}.`;
                checks = {
                    jarakTotal: state.items['Jarak Total'] || '',
                    konsumsi: state.items['Konsumsi BBM'] || '',
                    perjalanan: state.items['Jenis Perjalanan'] || '',
                    liter: state.liter,
                    biaya: state.biaya,
                    cocok,
                };
            }

            const namaBukti = `jalur-${kasus.jalur}.png`;
            await screenshot(cdp, path.join(BUKTI_DIR, namaBukti));

            hasilKasus.push({
                jalur: kasus.jalur,
                nodes: kasus.nodes,
                cabang: kasus.cabang,
                input: kasus.input,
                expected: kasus.expected,
                actual,
                status,
                screenshot: `bukti-pengujian-uas/${namaBukti}`,
                checks,
            });

            console.log(`Jalur ${kasus.jalur}: ${status} - ${actual}`);
        }

        const keluaran = {
            executed_at: new Date().toISOString(),
            base_url: BASE_URL,
            browser: versi.Browser || '',
            method: 'Node.js + Chrome DevTools Protocol: semua kolom diisi lewat DOM, form dikirim dengan HTMLFormElement.submit() agar validasi JavaScript tidak menghentikan request, hasil dibaca dari halaman yang dirender server, lalu screenshot diambil per jalur.',
            vertex_count: 18,
            edge_count: 28,
            predicate_count: 11,
            cyclomatic_complexity: 12,
            cases: hasilKasus,
        };

        fs.writeFileSync(OUTPUT_FILE, JSON.stringify(keluaran, null, 2) + '\n', 'utf8');
        console.log(`\nHasil ditulis ke ${path.relative(ROOT, OUTPUT_FILE)}`);
        console.log(`Screenshot disimpan di ${path.relative(ROOT, BUKTI_DIR)}`);

        if (hasilKasus.some((item) => item.status !== 'Lulus')) {
            process.exitCode = 1;
        }
    } finally {
        if (cdp) {
            cdp.close();
        }
        try {
            chrome.kill();
        } catch (error) {
            // Abaikan.
        }
        await delay(500);
        try {
            fs.rmSync(userDataDir, { recursive: true, force: true });
        } catch (error) {
            // Folder sementara mungkin masih terkunci sebentar; tidak masalah.
        }
    }
}

main().catch((error) => {
    console.error('Pengujian gagal dijalankan:', error.message);
    process.exitCode = 1;
});
