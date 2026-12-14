<?php

namespace Database\Seeders;

use App\Models\PriceCap;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SipdanaSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');

        $accounts = [
            // Admin Sistem
            ['username' => 'admin',           'name' => 'Administrator Sistem', 'email' => 'admin@sipdana.local',           'role_code' => 'ADMIN',            'entity_group' => 'ADMIN'],

            // Pemeriksa, Approver & Keuangan
            ['username' => 'checker_org',     'name' => 'Checker Organisasi',   'email' => 'checker.org@sipdana.local',     'role_code' => 'CHECKER_ORG',      'entity_group' => 'CHECKER_ORG'],
            ['username' => 'checker_yayasan', 'name' => 'Checker Yayasan',      'email' => 'checker.yayasan@sipdana.local', 'role_code' => 'CHECKER_YAYASAN',  'entity_group' => 'CHECKER_YAYASAN'],
            ['username' => 'approver',        'name' => 'Pemberi Anggaran',     'email' => 'approver@sipdana.local',        'role_code' => 'PEMBERI_ANGGARAN', 'entity_group' => 'APPROVER'],
            [
                'username'                   => 'ku',
                'name'                       => 'KU (Keuangan)',
                'email'                      => 'ku@sipdana.local',
                'role_code'                  => 'KU',
                'entity_group'               => 'KU',
                'fixed_disbursement_account' => 'BSI - 7001234567 (a.n. Keuangan SIPDANA)',
                'lock_disbursement_account'  => true,
            ],
            ['username' => 'yayasan',         'name' => 'Yayasan',              'email' => 'yayasan@sipdana.local',         'role_code' => 'YAYASAN',          'entity_group' => 'MAIN_ENTITY'],

            // Pengaju Organisasi / Divisi
            ['username' => 'persinas',        'name' => 'Persinas ASAD',        'email' => 'persinas@sipdana.local',        'role_code' => 'PERSINAS',         'entity_group' => 'MAIN_ENTITY'],
            ['username' => 'ldii',            'name' => 'LDII',                 'email' => 'ldii@sipdana.local',            'role_code' => 'LDII',             'entity_group' => 'MAIN_ENTITY'],
            ['username' => 'forsgi',          'name' => 'FORSGI',               'email' => 'forsgi@sipdana.local',          'role_code' => 'FORSGI',           'entity_group' => 'MAIN_ENTITY'],
            ['username' => 'senkom',          'name' => 'Senkom Mitra Polri',   'email' => 'senkom@sipdana.local',          'role_code' => 'SENKOM',           'entity_group' => 'MAIN_ENTITY'],
            ['username' => 'pembangunan',     'name' => 'Tim Pembangunan',      'email' => 'pembangunan@sipdana.local',     'role_code' => 'TIM_PEMBANGUNAN',  'entity_group' => 'MAIN_ENTITY'],
            ['username' => 'ppg',             'name' => 'PPG',                  'email' => 'ppg@sipdana.local',             'role_code' => 'PPG',              'entity_group' => 'MAIN_ENTITY'],

            // Pengaju Sekolah / Pondok
            ['username' => 'ra',              'name' => 'RA',                   'email' => 'ra@sipdana.local',              'role_code' => 'RA',               'entity_group' => 'SCHOOL'],
            ['username' => 'sdit',            'name' => 'SDIT',                 'email' => 'sdit@sipdana.local',            'role_code' => 'SDIT',             'entity_group' => 'SCHOOL'],
            ['username' => 'wustho',          'name' => 'Wustho',               'email' => 'wustho@sipdana.local',          'role_code' => 'WUSTHO',           'entity_group' => 'SCHOOL'],
            ['username' => 'ulya',            'name' => 'Ulya',                 'email' => 'ulya@sipdana.local',            'role_code' => 'ULYA',             'entity_group' => 'SCHOOL'],
            ['username' => 'pondok',          'name' => 'Pondok',               'email' => 'pondok@sipdana.local',          'role_code' => 'PONDOK',           'entity_group' => 'SCHOOL'],
        ];

        $adminOrFirstUserId = null;

        foreach ($accounts as $idx => $acc) {
            $user = User::updateOrCreate(
                ['username' => $acc['username']],
                [
                    'name'                       => $acc['name'],
                    'email'                      => $acc['email'],
                    'password'                   => $password,
                    'role_code'                  => $acc['role_code'],
                    'entity_group'               => $acc['entity_group'],
                    'yayasan_mode'               => 'FUND_PROVIDER',
                    'fixed_disbursement_account' => $acc['fixed_disbursement_account'] ?? null,
                    'lock_disbursement_account'  => $acc['lock_disbursement_account'] ?? false,
                ]
            );

            if ($idx === 0) {
                $adminOrFirstUserId = $user->id;
            }
        }

        $caps = [
            ['item_name' => 'Makan Internal',       'unit' => 'Orang', 'max_price' => 15000, 'scope' => 'ALL'],
            ['item_name' => 'Makan Tamu',           'unit' => 'Orang', 'max_price' => 25000, 'scope' => 'ALL'],
            ['item_name' => 'Snack / Coffee Break', 'unit' => 'Orang', 'max_price' => 12000, 'scope' => 'ALL'],
        ];

        foreach ($caps as $cap) {
            PriceCap::updateOrCreate(
                ['item_name' => $cap['item_name']],
                array_merge($cap, ['is_active' => true, 'created_by' => $adminOrFirstUserId])
            );
        }
    }
}