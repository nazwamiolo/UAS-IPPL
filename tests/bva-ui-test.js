/**
 * Pengujian BVA melalui antarmuka aplikasi (UI) dengan Chrome DevTools Protocol.
 *
 * Prasyarat:
 *   1. Aplikasi berjalan di http://127.0.0.1:8000 (php -S 127.0.0.1:8000)
 *   2. Node.js 22+ (memakai WebSocket dan fetch bawaan)
 *   3. Google Chrome terpasang (atau atur environment CHROME_PATH)
 *
 * Cara menjalankan:
 *   node tests/bva-ui-test.js
 *   node tests/bva-ui-test.js --base-url=http://localhost/estimasi-biaya-bbm
 *   node tests/bva-ui-test.js --chrome="C:/path/ke/chrome.exe"
 *
 * Skrip ini:
 *   - membuka halaman kalkulator di browser headless,
 *   - mengisi semua kolom melalui DOM (input/change event),
 *   - mengklik tombol "Hitung Estimasi" di antarmuka,
 *   - membaca hasil yang benar-benar dirender halaman,
 *   - menulis tests/hasil_bva.json.
 */

'use strict';

const fs = require('fs');
const http = require('http');
const os = require('os');
const path = require('path');
const { spawn } = require('child_process');

const ROOT = path.resolve(__dirname, '..');
const OUTPUT_FILE = path.join(__dirname, 'hasil_bva.json');

const FIXED_INPUT = {
    nama: 'Uji BVA',
    jenis: 'matic',
    konsumsi: '40',
    harga: '10000',
    perjalanan: 'sekali',
};

const CASES = [
    {
        kode: 'BVA 1',
        jarak: '0',
        harap: 'tolak',
        pesan: 'Jarak perjalanan minimal 1 km.',
        expected: 'Ditolak karena di bawah batas minimum. Munculkan pesan validasi.',
    },
    {
        kode: 'BVA 2',
        jarak: '1',
        harap: 'terima',
        jarakTotal: '1 km',
        liter: '0,03 liter',
        biaya: 'Rp250',
        expected: 'Diterima karena tepat pada batas minimum. Sistem melakukan perhitungan.',
    },
    {
        kode: 'BVA 3',
        jarak: '2',
        harap: 'terima',
        jarakTotal: '2 km',
        liter: '0,05 liter',
        biaya: 'Rp500',
        expected: 'Diterima karena berada di atas batas minimum. Sistem melakukan perhitungan.',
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

const BASE_URL = argValue('base-url', process.env.BBM_BASE_URL || 'http://127.0.0.1:8000').replace(/\/+$/, '');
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

/**
 * Permintaan HTTP lokal memakai modul http bawaan Node.
 * (Menghindari fetch/undici yang dapat bermasalah dengan endpoint Chrome.)
 */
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

// ------------------------------------------------------------------
// Langkah pengujian satu kasus melalui antarmuka
// ------------------------------------------------------------------
async function jalankanKasus(cdp, kasus) {
    const targetUrl = `${BASE_URL}/index.php`;
    const siapMuat = cdp.once('Page.loadEventFired');
    await cdp.send('Page.navigate', { url: targetUrl });
    await siapMuat;
    await tungguSelector(cdp, '#bbm-form');

    // Isi semua kolom lewat event antarmuka, seperti pengguna mengetik/memilih.
    const terisi = await cdp.evaluate(`(() => {
        const isi = (id, nilai) => {
            const el = document.getElementById(id);
            el.focus();
            el.value = nilai;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        };

        isi('name', ${JSON.stringify(FIXED_INPUT.nama)});
        isi('vehicle', ${JSON.stringify(FIXED_INPUT.jenis)});
        isi('distance', ${JSON.stringify(kasus.jarak)});
        isi('consumption', ${JSON.stringify(FIXED_INPUT.konsumsi)});
        isi('price', ${JSON.stringify(FIXED_INPUT.harga)});

        const radio = document.querySelector('input[name="trip"][value="${FIXED_INPUT.perjalanan}"]');
        radio.click();

        return {
            name: document.getElementById('name').value,
            vehicle: document.getElementById('vehicle').value,
            distance: document.getElementById('distance').value,
            consumption: document.getElementById('consumption').value,
            price: document.getElementById('price').value,
            trip: document.querySelector('input[name="trip"]:checked').value
        };
    })()`);

    if (
        terisi.name !== FIXED_INPUT.nama ||
        terisi.vehicle !== FIXED_INPUT.jenis ||
        terisi.distance !== kasus.jarak ||
        terisi.consumption !== FIXED_INPUT.konsumsi ||
        terisi.price !== FIXED_INPUT.harga ||
        terisi.trip !== FIXED_INPUT.perjalanan
    ) {
        throw new Error(`Input kasus ${kasus.kode} tidak terisi dengan benar: ${JSON.stringify(terisi)}`);
    }

    // Klik tombol submit yang sesungguhnya di antarmuka.
    await cdp.evaluate(`document.querySelector('#bbm-form button[type="submit"]').click()`);

    // Tunggu sampai hasil (diterima) atau pesan error jarak (ditolak) muncul.
    const batas = Date.now() + 10000;
    let state = null;

    while (Date.now() < batas) {
        try {
            state = await cdp.evaluate(`(() => {
                const hasil = document.getElementById('hasil');
                const errJarak = document.querySelector('.field-error[data-error-for="distance"]');
                const alert = document.querySelector('#kalkulator > .alert-error, #bbm-form .js-form-alert:not([hidden])');
                const items = {};

                if (hasil) {
                    hasil.querySelectorAll('.result-item').forEach((item) => {
                        const label = item.querySelector('dt');
                        const value = item.querySelector('dd');
                        if (label && value) {
                            items[label.textContent.trim()] = value.textContent.trim().replace(/\\s+/g, ' ');
                        }
                    });
                }

                return {
                    siap: document.readyState,
                    url: location.href,
                    adaForm: Boolean(document.getElementById('bbm-form')),
                    hasResult: Boolean(hasil),
                    errorJarak: errJarak ? errJarak.textContent.trim().replace(/\\s+/g, ' ') : '',
                    topAlert: alert ? alert.textContent.trim().replace(/\\s+/g, ' ') : '',
                    biaya: hasil ? hasil.querySelector('.result-hero-value').textContent.trim() : '',
                    liter: hasil ? hasil.querySelector('.result-hero-sub strong').textContent.trim() : '',
                    items: items,
                    nilaiJarak: document.getElementById('distance') ? document.getElementById('distance').value : null,
                    nilaiNama: document.getElementById('name') ? document.getElementById('name').value : null,
                    nilaiKonsumsi: document.getElementById('consumption') ? document.getElementById('consumption').value : null,
                    nilaiHarga: document.getElementById('price') ? document.getElementById('price').value : null,
                    tripTercek: document.querySelector('input[name="trip"]:checked') ? document.querySelector('input[name="trip"]:checked').value : null
                };
            })()`);

            if (state.siap === 'complete' && (state.hasResult || state.errorJarak !== '')) {
                break;
            }
        } catch (error) {
            // Halaman sedang dimuat ulang setelah POST; coba lagi.
        }

        await delay(150);
    }

    if (!state || (!state.hasResult && state.errorJarak === '')) {
        throw new Error(`Kasus ${kasus.kode}: halaman tidak menampilkan hasil atau pesan validasi.`);
    }

    return { terisi, state };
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
        throw new Error(`Aplikasi tidak dapat diakses di ${BASE_URL}. Jalankan dulu: php -S 127.0.0.1:8000`);
    }

    const chromePath = findChrome();
    const port = 9300 + Math.floor(Math.random() * 500);
    const userDataDir = fs.mkdtempSync(path.join(os.tmpdir(), 'bbm-bva-chrome-'));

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
        // Tunggu endpoint debugging Chrome siap.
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
            const { state } = await jalankanKasus(cdp, kasus);
            let actual;
            let status;
            let note;
            let checks;

            if (kasus.harap === 'tolak') {
                const pesanCocok = state.errorJarak === kasus.pesan;
                const hasilTidakTampil = !state.hasResult;
                const alertMuncul = state.topAlert !== '';

                status = pesanCocok && hasilTidakTampil && alertMuncul ? 'Lulus' : 'Gagal';
                actual = state.errorJarak !== ''
                    ? `Ditolak. Pesan validasi: "${state.errorJarak}". Hasil perhitungan tidak ditampilkan.`
                    : 'Tidak ada pesan validasi yang muncul.';
                note = 'Validasi JavaScript menghentikan pengiriman form. Tidak ada elemen hasil (#hasil) di halaman.';
                checks = { pesanCocok, hasilTidakTampil, alertMuncul };
            } else {
                const jarakTotal = state.items['Jarak Total'] || '';
                const konsumsi = state.items['Konsumsi BBM'] || '';
                const perjalanan = state.items['Jenis Perjalanan'] || '';
                const cocok = state.hasResult
                    && state.errorJarak === ''
                    && jarakTotal === kasus.jarakTotal
                    && state.liter === kasus.liter
                    && state.biaya === kasus.biaya;

                status = cocok ? 'Lulus' : 'Gagal';
                actual = state.hasResult
                    ? `Diterima. Jarak total ${jarakTotal}; kebutuhan BBM ${state.liter}; total biaya ${state.biaya}.`
                    : 'Diterima, tetapi hasil perhitungan tidak tampil.';
                note = 'Form dikirim ke server (POST), validasi backend lolos, dan hasil ditampilkan di bawah form.';
                checks = { jarakTotal, konsumsi, perjalanan, liter: state.liter, biaya: state.biaya, cocok };
            }

            hasilKasus.push({
                kode: kasus.kode,
                input: `${kasus.jarak} km`,
                expected: kasus.expected,
                actual,
                status,
                note,
                checks,
            });

            console.log(`${kasus.kode} (jarak ${kasus.jarak} km): ${status} - ${actual}`);
        }

        const keluaran = {
            executed_at: new Date().toISOString(),
            base_url: BASE_URL,
            browser: versi.Browser || '',
            method: 'Node.js + Chrome DevTools Protocol: semua kolom diisi lewat antarmuka, tombol "Hitung Estimasi" diklik di browser, lalu hasil dibaca dari halaman.',
            fixed_input: FIXED_INPUT,
            cases: hasilKasus,
        };

        fs.writeFileSync(OUTPUT_FILE, JSON.stringify(keluaran, null, 2) + '\n', 'utf8');
        console.log(`\nHasil ditulis ke ${path.relative(ROOT, OUTPUT_FILE)}`);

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
