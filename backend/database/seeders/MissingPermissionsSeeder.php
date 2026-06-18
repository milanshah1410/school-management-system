<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class MissingPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $missing = [
            'communication.view',
            'communication.send',
            'documents.view',
            'documents.create',
            'documents.delete',
            'id_cards.view',
        ];

        foreach ($missing as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        // Give all permissions to super_admin
        $superAdmin = Role::where('name', 'super_admin')->first();
        $superAdmin?->syncPermissions(Permission::all());

        // Give relevant subset to admin
        $admin = Role::where('name', 'admin')->first();
        $admin?->givePermissionTo($missing);
    }
}
