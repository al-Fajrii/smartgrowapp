/**
 * Build Script Statis untuk Deployment Vercel (Node.js murni, tanpa PHP runtime).
 * Menghasilkan folder `dist/` berisi:
 *   - `/`                : Website Produk SmartGrow (responsif desktop & mobile)
 *   - `/mobile/` & `/app`: Preview Aplikasi Mobile SmartGrow (direct Supabase Cloud)
 *   - `/download/apk`    : Unduhan file SmartGrow-Mobile.apk
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.resolve(__dirname, '..');
const publicDir = path.join(rootDir, 'public');
const webDir = path.join(rootDir, 'web');
const distDir = path.join(rootDir, 'dist');
const distMobileDir = path.join(distDir, 'mobile');
const distLoginDir = path.join(distDir, 'login');

function loadLocalEnv() {
    const envPath = path.join(rootDir, '.env');
    const vars = {};
    if (!fs.existsSync(envPath)) return vars;
    const lines = fs.readFileSync(envPath, 'utf8').split(/\r?\n/);
    for (const raw of lines) {
        const line = raw.trim();
        if (!line || line.startsWith('#') || !line.includes('=')) continue;
        const idx = line.indexOf('=');
        const key = line.slice(0, idx).trim();
        let val = line.slice(idx + 1).trim();
        if ((val.startsWith('"') && val.endsWith('"')) || (val.startsWith("'") && val.endsWith("'"))) {
            val = val.slice(1, -1);
        }
        vars[key] = val;
    }
    return vars;
}

function copyDirRecursive(src, dst, excludeNames = new Set()) {
    if (!fs.existsSync(src)) return;
    fs.mkdirSync(dst, { recursive: true });
    for (const entry of fs.readdirSync(src, { withFileTypes: true })) {
        if (excludeNames.has(entry.name)) continue;
        const srcPath = path.join(src, entry.name);
        const dstPath = path.join(dst, entry.name);
        if (entry.isDirectory()) {
            copyDirRecursive(srcPath, dstPath, excludeNames);
        } else {
            fs.copyFileSync(srcPath, dstPath);
        }
    }
}

function formatIndoDate(dateObj) {
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const dd = String(dateObj.getDate()).padStart(2, '0');
    const mm = months[dateObj.getMonth()] || 'Jan';
    const yyyy = dateObj.getFullYear();
    return `${dd} ${mm} ${yyyy}`;
}

const localEnv = loadLocalEnv();
const env = (key, fallback = '') => process.env[key] ?? localEnv[key] ?? fallback;

// 1. Bersihkan & siapkan folder output dist/
fs.rmSync(distDir, { recursive: true, force: true });
fs.mkdirSync(distMobileDir, { recursive: true });
fs.mkdirSync(distLoginDir, { recursive: true });

// 2. Salin aset website & mobile
copyDirRecursive(path.join(publicDir, 'assets'), path.join(distDir, 'assets'), new Set(['logo-apk.png']));
copyDirRecursive(path.join(publicDir, 'assets'), path.join(distMobileDir, 'assets'), new Set(['logo-apk.png', 'website.css']));

for (const fileName of ['favicon.ico', 'robots.txt', 'manifest.json', 'sw.js']) {
    const srcFile = path.join(publicDir, fileName);
    if (fs.existsSync(srcFile)) {
        fs.copyFileSync(srcFile, path.join(distDir, fileName));
        if (fileName === 'manifest.json' || fileName === 'sw.js') {
            fs.copyFileSync(srcFile, path.join(distMobileDir, fileName));
        }
    }
}

// 3. Salin file APK jika tersedia (prioritas public/downloads/SmartGrow-Mobile.apk, fallback root APK)
const apkCandidates = [
    path.join(publicDir, 'downloads', 'SmartGrow-Mobile.apk'),
    path.join(rootDir, 'SmartGrow-Mobile.apk'),
    path.join(rootDir, 'SmartGrow-IoT-Prototype.apk')
];
const foundApk = apkCandidates.find((p) => fs.existsSync(p));
let apkSizeMb = '5.24';
let apkUpdated = formatIndoDate(new Date());

if (foundApk) {
    const stat = fs.statSync(foundApk);
    apkSizeMb = (stat.size / (1024 * 1024)).toFixed(2);
    apkUpdated = formatIndoDate(stat.mtime);
    fs.copyFileSync(foundApk, path.join(distDir, 'SmartGrow-Mobile.apk'));
    console.log(`[Vercel Build] APK disalin (${apkSizeMb} MB): ${path.basename(foundApk)}`);
} else {
    console.warn('[Vercel Build] Peringatan: File APK belum ditemukan di public/downloads/SmartGrow-Mobile.apk');
}

// 4. Render dist/index.html (Website Produk)
const apkUrl = env('APK_DOWNLOAD_URL', '/download/apk');
const landingTemplatePath = path.join(webDir, 'landing.template.html');
if (!fs.existsSync(landingTemplatePath)) {
    throw new Error('Template web/landing.template.html tidak ditemukan.');
}

let landingHtml = fs.readFileSync(landingTemplatePath, 'utf8');
landingHtml = landingHtml
    .replaceAll('__APK_URL__', apkUrl)
    .replaceAll('__MOBILE_URL__', '/mobile/')
    .replaceAll('__LOGIN_URL__', '/login')
    .replaceAll('__APK_SIZE_MB__', apkSizeMb)
    .replaceAll('__APK_UPDATED__', apkUpdated)
    .replaceAll('__YEAR__', String(new Date().getFullYear()));

fs.writeFileSync(path.join(distDir, 'index.html'), landingHtml, 'utf8');

// 4b. Render dist/login/index.html & dist/register/index.html (Halaman Masuk & Daftar SmartGrow)
const loginTemplatePath = path.join(webDir, 'login.template.html');
if (fs.existsSync(loginTemplatePath)) {
    const baseAuthConfig = {
        homeUrl: '/',
        mobileUrl: '/mobile/',
        initialTab: 'login',
        defaultDeviceId: env('SMARTGROW_DEVICE_ID', 'SG-LITE-001'),
        supabaseUrl: env('SUPABASE_URL', ''),
        supabaseKey: env('SUPABASE_PUBLISHABLE_KEY', '')
    };

    const rawLoginTpl = fs.readFileSync(loginTemplatePath, 'utf8')
        .replaceAll('__APK_URL__', apkUrl)
        .replaceAll('__MOBILE_URL__', '/mobile/')
        .replaceAll('__DEVICE_ID__', baseAuthConfig.defaultDeviceId)
        .replaceAll('__YEAR__', String(new Date().getFullYear()));

    const loginHtml = rawLoginTpl.replace('__SMARTGROW_AUTH_CONFIG_JSON__', JSON.stringify(baseAuthConfig));
    fs.writeFileSync(path.join(distLoginDir, 'index.html'), loginHtml, 'utf8');

    const distRegisterDir = path.join(distDir, 'register');
    fs.mkdirSync(distRegisterDir, { recursive: true });
    const registerHtml = rawLoginTpl.replace(
        '__SMARTGROW_AUTH_CONFIG_JSON__',
        JSON.stringify({ ...baseAuthConfig, initialTab: 'register' })
    );
    fs.writeFileSync(path.join(distRegisterDir, 'index.html'), registerHtml, 'utf8');
}

// 5. Render dist/mobile/index.html (Aplikasi Mobile Direct Supabase)
const mobileTemplatePath = path.join(webDir, 'mobile.template.html');
if (!fs.existsSync(mobileTemplatePath)) {
    throw new Error('Template web/mobile.template.html tidak ditemukan.');
}

const mobileConfig = {
    mode: 'supabase',
    deviceId: env('SMARTGROW_DEVICE_ID', 'SG-LITE-001'),
    telemetryUrl: '',
    presetUrl: '',
    presetSaveUrl: '',
    presetDeleteUrl: '',
    plantingUrl: '',
    controlUrl: '',
    loginUrl: '/login',
    swUrl: './sw.js',
    supabaseUrl: env('SUPABASE_URL', ''),
    supabaseKey: env('SUPABASE_PUBLISHABLE_KEY', ''),
    deviceToken: env('SMARTGROW_DEVICE_TOKEN', '')
};

let mobileHtml = fs.readFileSync(mobileTemplatePath, 'utf8');
mobileHtml = mobileHtml.replace('__SMARTGROW_CONFIG_JSON__', JSON.stringify(mobileConfig));

fs.writeFileSync(path.join(distMobileDir, 'index.html'), mobileHtml, 'utf8');

console.log(`[Vercel Build] Selesai! Output siap di: ${distDir}`);
