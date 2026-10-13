<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Buat Daftar Permission
        $permissions = [
            // User & Master Data
            'manage_users',
            'manage_master_data',
            // Data Personel
            'view_all_personel',
            'view_own_personel',
            'create_personel',
            'update_personel',
            'import_excel_personel',
            // Pengajuan & Usulan
            'submit_data_change',
            'verify_data_change',
            'create_promotion_proposal',
            'process_promotion_proposal',
            // Laporan & Dokumen
            'view_dashboard_sdm',
            'view_dashboard_pimpinan',
            'generate_pdf_proposal',
            // Audit & System
            'view_audit_logs',
            'manage_backups',
        ];

        foreach ($permissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        // 2. Buat Role & Asosiasikan Permission
        // Superadmin TIK
        $superadmin = Role::findOrCreate('superadmin', 'web');
        $superadmin->givePermissionTo(Permission::all());

        // Admin SDM
        $adminSdm = Role::findOrCreate('admin_sdm', 'web');
        $adminSdm->givePermissionTo([
            'manage_master_data',
            'view_all_personel',
            'create_personel',
            'update_personel',
            'import_excel_personel',
            'verify_data_change',
            'process_promotion_proposal',
            'view_dashboard_sdm',
            'generate_pdf_proposal',
        ]);

        // Personel Polisi Biasa
        $personel = Role::findOrCreate('personel', 'web');
        $personel->givePermissionTo([
            'view_own_personel',
            'submit_data_change',
            'create_promotion_proposal',
            'generate_pdf_proposal',
        ]);

        // Pimpinan (Kapolres / Wakapolres)
        $pimpinan = Role::findOrCreate('pimpinan', 'web');
        $pimpinan->givePermissionTo([
            'view_dashboard_pimpinan',
            'view_all_personel',
        ]);
    }
}
