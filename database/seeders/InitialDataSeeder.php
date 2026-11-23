<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Region;
use App\Models\RequestType;
use App\Models\Role;
use Illuminate\Database\Seeder;

class InitialDataSeeder extends Seeder
{
    public function run(): void
    {
        // Data Role
        $roles = [
            'PM' => 'Project Manager',
            'Admin Finance' => 'Administrator Finance',
            'PM Office' => 'Project Management Office',
            'Head Admin Finance' => 'Kepala Administrasi Kantor',
            'Owner' => 'Pemilik Perusahaan',
            'Administrator Sistem' => 'Pengelola sistem aplikasi',
        ];

        foreach ($roles as $name => $description) {
            Role::firstOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
        }

        // Data Regional
        $regions = [
            'Banjarmasin',
            'Singkawang',
            'Pontianak',
        ];

        foreach ($regions as $name) {
            Region::firstOrCreate(
                ['name' => $name],
                ['is_active' => true]
            );
        }

        // Data Project
        Project::firstOrCreate(
            ['name' => 'ZTE MYREPH'],
            [
                'description' => 'Proyek ZTE MYREPH',
                'is_active' => true,
            ]
        );

        // Data Jenis Pengajuan
        $requestTypes = [
            'Kasbon Mandor',
            'Kompensasi',
            'Operasional Tim Proyek',
            'Opname Mandor',
        ];

        foreach ($requestTypes as $name) {
            RequestType::firstOrCreate(
                ['name' => $name],
                [
                    'description' => $name,
                    'is_active' => true,
                ]
            );
        }
    }
}
