<?php

namespace Database\Seeders;

use App\Models\Bundle;
use Illuminate\Database\Seeder;

class BundleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $bundles = [
            [
                'name' => 'K20: 500mb, Entertainment, Weekly',
                'offer_id' => '4765',
                'pid' => '6901',
                'price' => 20,
                'data' => '500MB',
                'category' => 'Entertainment',
                'validity' => 'Weekly',
                'da' => '102',
                'uc' => '476501',
                'ut' => '47650101',
                'pam_id' => '14765, 24765, 34765',
                'nact_id' => 'NACT_ZM_Data_6901',
                'display_order' => 1,
            ],
            [
                'name' => 'K25: 1gb, Entertainment, Weekly',
                'offer_id' => '4766',
                'pid' => '6902',
                'price' => 25,
                'data' => '1GB',
                'category' => 'Entertainment',
                'validity' => 'Weekly',
                'da' => '102',
                'uc' => '476601',
                'ut' => '47660101',
                'pam_id' => '14766, 24766, 34766',
                'nact_id' => 'NACT_ZM_Data_6902',
                'display_order' => 2,
            ],
            [
                'name' => 'K80: 2Gb, Entertainment, Monthly',
                'offer_id' => '4767',
                'pid' => '6903',
                'price' => 80,
                'data' => '2GB',
                'category' => 'Entertainment',
                'validity' => 'Monthly',
                'da' => '102',
                'uc' => '476701',
                'ut' => '47670101',
                'pam_id' => '14767, 24767, 34767',
                'nact_id' => 'NACT_ZM_Data_6903',
                'display_order' => 3,
            ],
            [
                'name' => 'K70: 500mb, Entertainment, monthly',
                'offer_id' => '4768',
                'pid' => '6904',
                'price' => 70,
                'data' => '500MB',
                'category' => 'Entertainment',
                'validity' => 'Monthly',
                'da' => '102',
                'uc' => '476801',
                'ut' => '47680101',
                'pam_id' => '14768, 24768, 34768',
                'nact_id' => 'NACT_ZM_Data_6904',
                'display_order' => 4,
            ],
            [
                'name' => 'K110: 4Gb, Premier League, Monthly',
                'offer_id' => '4769',
                'pid' => '6905',
                'price' => 110,
                'data' => '4GB',
                'category' => 'Premier League',
                'validity' => 'Monthly',
                'da' => '102',
                'uc' => '476901',
                'ut' => '47690101',
                'pam_id' => '14769, 24769, 34769',
                'nact_id' => 'NACT_ZM_Data_6905',
                'display_order' => 5,
            ],
            [
                'name' => 'K90: 500mb, Premier League, monthly',
                'offer_id' => '4770',
                'pid' => '6906',
                'price' => 90,
                'data' => '500MB',
                'category' => 'Premier League',
                'validity' => 'Monthly',
                'da' => '102',
                'uc' => '477001',
                'ut' => '47700101',
                'pam_id' => '14770, 24770, 34770',
                'nact_id' => 'NACT_ZM_Data_6906',
                'display_order' => 6,
            ],
            [
                'name' => 'K110: 0gb, Entertainment, monthly',
                'offer_id' => '4771',
                'pid' => '6907',
                'price' => 110,
                'data' => '0GB',
                'category' => 'Entertainment',
                'validity' => 'Monthly',
                'da' => null,
                'uc' => '477101',
                'ut' => '47710101',
                'pam_id' => '14771, 24771, 34771',
                'nact_id' => 'NACT_ZM_Data_6907',
                'display_order' => 7,
            ],
            [
                'name' => 'K155: 4Gb, Entertainment+Premier League, Monthly',
                'offer_id' => '4772',
                'pid' => '6908',
                'price' => 155,
                'data' => '4GB',
                'category' => 'Entertainment + Premier League',
                'validity' => 'Monthly',
                'da' => '102',
                'uc' => '477201',
                'ut' => '47720101',
                'pam_id' => '14772, 24772, 34772',
                'nact_id' => 'NACT_ZM_Data_6908',
                'display_order' => 8,
            ],
            [
                'name' => 'K170: 0gb, Entertainment, Premier League, monthly',
                'offer_id' => '4773',
                'pid' => '6909',
                'price' => 170,
                'data' => '0GB',
                'category' => 'Entertainment + Premier League',
                'validity' => 'Monthly',
                'da' => null,
                'uc' => '477301',
                'ut' => '47730101',
                'pam_id' => '14773, 24773, 34773',
                'nact_id' => 'NACT_ZM_Data_6909',
                'display_order' => 9,
            ],
        ];

        foreach ($bundles as $bundle) {
            Bundle::updateOrCreate(
                ['nact_id' => $bundle['nact_id']],
                $bundle
            );
        }
    }
}
