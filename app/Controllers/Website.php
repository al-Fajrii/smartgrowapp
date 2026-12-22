<?php

namespace App\Controllers;

class Website extends BaseController
{
    /**
     * Halaman utama website produk SmartGrow IoT (terpisah dari aplikasi mobile APK).
     */
    public function index()
    {
        $apkPath = ROOTPATH . 'SmartGrow-IoT-Prototype.apk';
        $apkExists = is_file($apkPath);
        $apkSizeMb = $apkExists ? number_format(filesize($apkPath) / (1024 * 1024), 2) : '5.2';
        $apkUpdated = $apkExists ? date('d M Y', filemtime($apkPath)) : date('d M Y');

        return view('website/landing', [
            'page_title'  => 'SmartGrow — Sistem Hidroponik Pintar Berbasis Mobile & Cloud',
            'apk_exists'  => $apkExists,
            'apk_size_mb' => $apkSizeMb,
            'apk_updated' => $apkUpdated,
            'apk_url'     => site_url('download/apk'),
            'mobile_url'  => site_url('mobile'),
            'login_url'   => site_url('login'),
            'apk_error'   => $this->request->getGet('apk_missing') ? 'File APK SmartGrow belum tersedia di server. Silakan jalankan build APK terlebih dahulu.' : null,
        ]);
    }

    /**
     * Halaman Login SmartGrow (Tab Masuk & Daftar Akun).
     */
    public function login()
    {
        return view('website/login', [
            'page_title'   => 'Masuk — SmartGrow Hidroponik Pintar',
            'home_url'     => site_url('/'),
            'mobile_url'   => site_url('mobile'),
            'apk_url'      => site_url('download/apk'),
            'initial_tab'  => 'login',
            'device_id'    => (string) env('SMARTGROW_DEVICE_ID', 'SG-LITE-001'),
            'supabase_url' => (string) env('SUPABASE_URL', ''),
            'supabase_key' => (string) env('SUPABASE_PUBLISHABLE_KEY', ''),
        ]);
    }

    /**
     * Halaman Daftar Akun SmartGrow (membuka langsung tab Daftar Akun).
     */
    public function register()
    {
        return view('website/login', [
            'page_title'   => 'Daftar Akun — SmartGrow Hidroponik Pintar',
            'home_url'     => site_url('/'),
            'mobile_url'   => site_url('mobile'),
            'apk_url'      => site_url('download/apk'),
            'initial_tab'  => 'register',
            'device_id'    => (string) env('SMARTGROW_DEVICE_ID', 'SG-LITE-001'),
            'supabase_url' => (string) env('SUPABASE_URL', ''),
            'supabase_key' => (string) env('SUPABASE_PUBLISHABLE_KEY', ''),
        ]);
    }

    /**
     * Unduh file APK Android SmartGrow IoT secara langsung.
     */
    public function downloadApk()
    {
        $apkPath = ROOTPATH . 'SmartGrow-IoT-Prototype.apk';

        if (! is_file($apkPath)) {
            return redirect()->to(site_url('/?apk_missing=1'));
        }

        return $this->response->download($apkPath, null)->setFileName('SmartGrow-Mobile.apk');
    }
}
