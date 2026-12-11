<?php

namespace Database\Seeders;

use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'Barangay Clearance',
                'slug' => 'barangay-clearance',
                'description' => 'For jobs, valid IDs, and other official transactions.',
                'requirements' => 'Valid Government-Issued ID; Proof of Residency in Barangay 138 (present originals upon pickup)',
                'fee' => 0.00,
                'processing_days' => 1,
                'template' => 'clearance',
                'validity_text' => 'Valid for 3 months',
                'active' => true,
            ],
            [
                'name' => 'Barangay Indigency',
                'slug' => 'barangay-indigency',
                'description' => 'For DSWD, medical, school, or financial assistance.',
                'requirements' => 'Valid ID; Proof of Residency in Barangay 138 (present originals upon pickup)',
                'fee' => 0.00,
                'processing_days' => 1,
                'template' => 'indigency',
                'validity_text' => 'Valid for 3 months',
                'active' => true,
            ],
            [
                'name' => 'First Time Job Seeker',
                'slug' => 'first-time-job-seeker',
                'description' => 'RA 11261 certification & Oath of Undertaking for first-time job applicants.',
                'requirements' => 'Valid ID; Proof of Residency (at least 6 months); Signed Oath of Undertaking at Barangay Hall',
                'fee' => 0.00,
                'processing_days' => 1,
                'template' => 'jobseeker',
                'validity_text' => 'Valid for 1 year (RA 11261)',
                'active' => true,
            ],
            [
                'name' => 'Barangay Certificate',
                'slug' => 'barangay-certificate',
                'description' => 'Shows that you are a bona fide resident of Barangay 138.',
                'requirements' => 'Valid Government-Issued ID; Proof of Residency in Barangay 138 (present originals upon pickup)',
                'fee' => 0.00,
                'processing_days' => 1,
                'template' => 'certificate',
                'validity_text' => 'Valid for 3 months',
                'active' => true,
            ],
            [
                'name' => 'Business Permit',
                'slug' => 'business-permit',
                'description' => 'Annual barangay business permit clearance (RA 7160 Art. IV Sec. 152).',
                'requirements' => 'Valid ID of Owner; DTI/SEC Registration; Lease Contract or Proof of Business Ownership',
                'fee' => 0.00,
                'processing_days' => 3,
                'template' => 'business',
                'validity_text' => 'Valid for 1 year',
                'active' => true,
            ],
            [
                'name' => 'Building Permit',
                'slug' => 'building-permit',
                'description' => 'Barangay clearance to build, renovate, or repair a structure.',
                'requirements' => 'Valid ID of Owner; Building/Floor Plans; Proof of Lot Ownership or Authorization',
                'fee' => 0.00,
                'processing_days' => 3,
                'template' => 'building',
                'validity_text' => 'Valid for 3 months',
                'active' => true,
            ],
        ];

        foreach ($types as $type) {
            DocumentType::updateOrCreate(
                ['slug' => $type['slug']],
                $type
            );
        }

        User::updateOrCreate(
            ['email' => 'admin@docu138.test'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('ChangeMe!138'),
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff@docu138.test'],
            [
                'name' => 'Barangay Secretary',
                'password' => Hash::make('ChangeMe!138'),
                'role' => 'staff',
                'is_active' => true,
            ]
        );
    }
}
