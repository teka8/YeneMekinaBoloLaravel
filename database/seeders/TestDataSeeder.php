<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Models\YeneBoloEth1;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        // ── Super Admin (no company) ──
        $superAdmin = User::firstOrCreate(
            ['phone_number' => '+251900000000'],
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'password' => Hash::make('password123'),
                'role' => 'super_admin',
                'is_active' => true,
                'last_login' => now(),
            ]
        );
        $superAdmin->assignRole('Admin');

        // ── Company 1: Teka Tech Solutions ──
        $company1 = Company::firstOrCreate(
            ['name' => 'Teka Tech Solutions'],
            ['phone' => '+251911111111', 'is_active' => true]
        );

        $branch1 = Branch::firstOrCreate(
            ['company_id' => $company1->id, 'code' => 'MAIN'],
            [
                'name' => 'Teka Tech Solutions',
                'phone' => '+251911111111',
                'location' => 'Addis Ababa, Bole',
                'sms_sender_id' => 'YeneMekina',
                'sms_template_en' => 'Dear {name}, your vehicle ({plate}) inspection is due on {date}. Please visit us.',
                'sms_template_am' => 'ውድ {name}፣ የተሸከርካሪዎ ({plate}) ምርመራ ቀን {date} ነው። እባክዎ ይምጡ።',
                'auto_reminder_lead_days' => 20,
                'auto_send_daily_batch' => false,
            ]
        );

        $admin1 = User::firstOrCreate(
            ['phone_number' => '+251911111111'],
            [
                'first_name' => 'Admin',
                'last_name' => 'Teka',
                'password' => Hash::make('password123'),
                'company_id' => $company1->id,
                'company_name' => 'Teka Tech Solutions',
                'role' => 'center_admin',
                'is_active' => true,
                'last_login' => now(),
            ]
        );
        $admin1->assignRole('Admin');
        $admin1->branches()->syncWithoutDetaching([$branch1->id]);

        // ── Company 2: Addis Bolo Center ──
        $company2 = Company::firstOrCreate(
            ['name' => 'Addis Bolo Center'],
            ['phone' => '+251922222222', 'is_active' => true]
        );

        $branch2 = Branch::firstOrCreate(
            ['company_id' => $company2->id, 'code' => 'MAIN'],
            [
                'name' => 'Addis Bolo Center',
                'phone' => '+251922222222',
                'location' => 'Addis Ababa, Merkato',
                'sms_sender_id' => 'YeneMekina',
                'auto_reminder_lead_days' => 20,
            ]
        );

        $bolo = User::firstOrCreate(
            ['phone_number' => '+251922222222'],
            [
                'first_name' => 'Abebe',
                'last_name' => 'Kebede',
                'password' => Hash::make('password123'),
                'company_id' => $company2->id,
                'company_name' => 'Addis Bolo Center',
                'role' => 'center_admin',
                'is_active' => true,
                'last_login' => now(),
            ]
        );
        $bolo->assignRole('Bolo');
        $bolo->branches()->syncWithoutDetaching([$branch2->id]);

        // Operator under Company 2
        $operator = User::firstOrCreate(
            ['phone_number' => '+251922222233'],
            [
                'first_name' => 'Lemma',
                'last_name' => 'Bekele',
                'password' => Hash::make('password123'),
                'company_id' => $company2->id,
                'company_name' => 'Addis Bolo Center',
                'role' => 'operator',
                'is_active' => true,
                'created_by' => $bolo->id,
                'last_login' => now(),
            ]
        );
        $operator->assignRole('Bolo');
        $operator->branches()->syncWithoutDetaching([$branch2->id]);

        // Viewer under Company 2
        $viewer = User::firstOrCreate(
            ['phone_number' => '+251922222244'],
            [
                'first_name' => 'Dawit',
                'last_name' => 'Mekonnen',
                'password' => Hash::make('password123'),
                'company_id' => $company2->id,
                'company_name' => 'Addis Bolo Center',
                'role' => 'viewer',
                'is_active' => true,
                'created_by' => $bolo->id,
                'last_login' => now(),
            ]
        );
        $viewer->assignRole('User');
        $viewer->branches()->syncWithoutDetaching([$branch2->id]);

        // ── Company 3: Bole Bolo Inspection ──
        $company3 = Company::firstOrCreate(
            ['name' => 'Bole Bolo Inspection'],
            ['phone' => '+251933333333', 'is_active' => true]
        );

        $branch3 = Branch::firstOrCreate(
            ['company_id' => $company3->id, 'code' => 'MAIN'],
            [
                'name' => 'Bole Bolo Inspection',
                'phone' => '+251933333333',
                'location' => 'Addis Ababa, Bole Sub City',
                'sms_sender_id' => 'YeneMekina',
                'auto_reminder_lead_days' => 15,
            ]
        );

        $bolo2 = User::firstOrCreate(
            ['phone_number' => '+251933333333'],
            [
                'first_name' => 'Tigist',
                'last_name' => 'Hailu',
                'password' => Hash::make('password123'),
                'company_id' => $company3->id,
                'company_name' => 'Bole Bolo Inspection',
                'role' => 'center_admin',
                'is_active' => true,
                'last_login' => now(),
            ]
        );
        $bolo2->assignRole('Bolo');
        $bolo2->branches()->syncWithoutDetaching([$branch3->id]);

        // ── Customers for Company 2 (Abebe's center) ──
        $customers = [
            ['customer_name' => 'Yohannes Girma', 'plate_number' => 'AA-12345', 'phone_number' => '0912345678', 'inspect_date' => now()->subDays(340), 'sms_count' => 1, 'sms_sent_date' => now()->subDays(5)],
            ['customer_name' => 'Hana Tesfaye', 'plate_number' => 'AA-23456', 'phone_number' => '0923456789', 'inspect_date' => now()->subDays(345), 'sms_count' => 2, 'sms_sent_date' => now()->subDays(1)],
            ['customer_name' => 'Mikael Assefa', 'plate_number' => 'AA-34567', 'phone_number' => '0934567890', 'inspect_date' => now()->subDays(350), 'sms_count' => 3, 'sms_sent_date' => now()],
            ['customer_name' => 'Sara Bekele', 'plate_number' => 'AA-45678', 'phone_number' => '0945678901', 'inspect_date' => now()->subDays(300), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Biniam Tadesse', 'plate_number' => 'AA-56789', 'phone_number' => '0956789012', 'inspect_date' => now()->subDays(200), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Meron Alemu', 'plate_number' => 'AA-67890', 'phone_number' => '0967890123', 'inspect_date' => now()->subDays(100), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Kebede Worku', 'plate_number' => 'AA-78901', 'phone_number' => '0978901234', 'inspect_date' => now()->subDays(50), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Almaz Desta', 'plate_number' => 'OR-11111', 'phone_number' => '0911223344', 'inspect_date' => now()->subDays(10), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Getachew Mulatu', 'plate_number' => 'OR-22222', 'phone_number' => '0922334455', 'inspect_date' => now()->subDays(370), 'sms_count' => 1, 'sms_sent_date' => now()->subDays(30)],
            ['customer_name' => 'Tsehay Belay', 'plate_number' => 'OR-33333', 'phone_number' => '0933445566', 'inspect_date' => now()->subDays(1), 'sms_count' => 0, 'sms_sent_date' => null],
        ];

        foreach ($customers as $c) {
            YeneBoloEth1::firstOrCreate(
                ['company_id' => $company2->id, 'plate_number' => $c['plate_number']],
                array_merge($c, [
                    'user_id' => $bolo->id,
                    'company_id' => $company2->id,
                    'branch_id' => $branch2->id,
                ])
            );
        }

        // ── Customers for Company 3 (Tigist's center) ──
        $customers2 = [
            ['customer_name' => 'Lemlem Haile', 'plate_number' => 'AA-99001', 'phone_number' => '0911001122', 'inspect_date' => now()->subDays(330), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Tesfaye Negash', 'plate_number' => 'AA-99002', 'phone_number' => '0922112233', 'inspect_date' => now()->subDays(345), 'sms_count' => 1, 'sms_sent_date' => now()],
            ['customer_name' => 'Frehiwot Solomon', 'plate_number' => 'AA-99003', 'phone_number' => '0933223344', 'inspect_date' => now()->subDays(260), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Daniel Yosef', 'plate_number' => 'AA-99004', 'phone_number' => '0944334455', 'inspect_date' => now()->subDays(180), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Bethlehem Girma', 'plate_number' => 'AA-99005', 'phone_number' => '0955445566', 'inspect_date' => now()->subDays(60), 'sms_count' => 0, 'sms_sent_date' => null],
        ];

        foreach ($customers2 as $c) {
            YeneBoloEth1::firstOrCreate(
                ['company_id' => $company3->id, 'plate_number' => $c['plate_number']],
                array_merge($c, [
                    'user_id' => $bolo2->id,
                    'company_id' => $company3->id,
                    'branch_id' => $branch3->id,
                ])
            );
        }
    }
}
