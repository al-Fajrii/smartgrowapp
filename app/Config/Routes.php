<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
// Website Produk SmartGrow IoT (Landing Page Responsif, Login/Register, & Download APK)
$routes->get('/', 'Website::index');
$routes->get('login', 'Website::login');
$routes->get('register', 'Website::register');
$routes->get('download/apk', 'Website::downloadApk');

// Aplikasi Khusus Mobile (Preview Web Mobile / Hybrid)
$routes->get('mobile', 'Home::index');
$routes->get('app', 'Home::index');

// Endpoint Telemetri (GET untuk Web/Mobile Polling, POST untuk kiriman sensor ESP32 / Simulator)
$routes->get('api/telemetry', 'Home::telemetry');
$routes->post('api/telemetry', 'Home::ingestTelemetry');

// Endpoint Preset Tanaman (Rekomendasi Riset + CRUD Preset Kustom) & Kalender Umur Tanam (HST)
$routes->match(['GET', 'POST'], 'api/preset', 'Home::applyPreset');
$routes->post('api/preset/save', 'Home::savePreset');
$routes->post('api/preset/delete', 'Home::deletePreset');
$routes->post('api/planting', 'Home::updatePlanting');

// Endpoint Kontrol Aktuator & Pengaturan Proteksi (device_controls)
$routes->post('api/control', 'Home::updateControl');

// Preflight CORS untuk Mobile App (Capacitor) & IoT
$routes->options('api/(:any)', static function () {
    return service('response')->setStatusCode(204);
});
$routes->options('api/(:segment)/(:segment)', static function () {
    return service('response')->setStatusCode(204);
});
