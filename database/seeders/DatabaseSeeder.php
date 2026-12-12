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
                'description' => 'Para sa trabaho, valid IDs, at iba pang official transactions.',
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
                'description' => 'Para sa DSWD, medical, school, o financial assistance.',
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
                'description' => 'RA 11261 certification at Oath of Undertaking para sa first-time job applicants.',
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
                'description' => 'Patunay na bona fide resident ka ng Barangay 138.',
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
                'description' => 'Annual barangay clearance para sa negosyo (RA 7160 Art. IV Sec. 152).',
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
                'description' => 'Barangay clearance para sa pagpapatayo, renovation, o repair ng structure.',
                'requirements' => 'Valid ID of Owner; Building/Floor Plans; Proof of Lot Ownership or Authorization',
                'fee' => 0.00,
                'processing_days' => 3,
                'template' => 'building',
                'validity_text' => 'Valid for 3 months',
                'active' => true,
            ],
            [
                'name' => 'Business Closure',
                'slug' => 'business-closure',
                'description' => 'Barangay clearance na nagpapatunay na nagsara na ang operasyon ng negosyo.',
                'requirements' => 'Valid ID of Owner; Proof of Business Ownership or Previous Barangay Business Permit',
                'fee' => 0.00,
                'processing_days' => 1,
                'template' => 'closure',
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
                'password' => Hash::make('dionjared11'),
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff@docu138.test'],
            [
                'name' => 'Barangay Secretary',
                'password' => Hash::make('dionjared11'),
                'role' => 'staff',
                'is_active' => true,
            ]
        );
    }
}
