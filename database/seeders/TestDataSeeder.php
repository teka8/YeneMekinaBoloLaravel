<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\YeneBoloEth1;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        // Admin user
        $admin = User::firstOrCreate(
            ['phone_number' => '+251911111111'],
            [
                'first_name' => 'Admin',
                'last_name' => 'Tewos',
                'password' => Hash::make('password123'),
                'company_id' => 1,
                'company_name' => 'Tewos Tech Solutions',
                'last_login' => now(),
            ]
        );
        $admin->assignRole('Admin');

        // Bolo inspector user
        $bolo = User::firstOrCreate(
            ['phone_number' => '+251922222222'],
            [
                'first_name' => 'Abebe',
                'last_name' => 'Kebede',
                'password' => Hash::make('password123'),
                'company_id' => 2,
                'company_name' => 'Addis Bolo Center',
                'last_login' => now(),
            ]
        );
        $bolo->assignRole('Bolo');

        // Second bolo user
        $bolo2 = User::firstOrCreate(
            ['phone_number' => '+251933333333'],
            [
                'first_name' => 'Tigist',
                'last_name' => 'Hailu',
                'password' => Hash::make('password123'),
                'company_id' => 3,
                'company_name' => 'Bole Bolo Inspection',
                'last_login' => now(),
            ]
        );
        $bolo2->assignRole('Bolo');

        // Regular user
        $user = User::firstOrCreate(
            ['phone_number' => '+251944444444'],
            [
                'first_name' => 'Dawit',
                'last_name' => 'Mekonnen',
                'password' => Hash::make('password123'),
                'company_id' => 4,
                'company_name' => 'Personal',
                'last_login' => now(),
            ]
        );
        $user->assignRole('User');

        // Bolo customers for Abebe's center (various inspect dates for testing)
        $customers = [
            ['customer_name' => 'Yohannes Girma',    'plate_number' => 'AA-12345', 'phone_number' => '0912345678', 'inspect_date' => now()->subDays(340), 'sms_count' => 1, 'sms_sent_date' => now()->subDays(5)],
            ['customer_name' => 'Hana Tesfaye',      'plate_number' => 'AA-23456', 'phone_number' => '0923456789', 'inspect_date' => now()->subDays(345), 'sms_count' => 2, 'sms_sent_date' => now()->subDays(1)],
            ['customer_name' => 'Mikael Assefa',     'plate_number' => 'AA-34567', 'phone_number' => '0934567890', 'inspect_date' => now()->subDays(350), 'sms_count' => 3, 'sms_sent_date' => now()],
            ['customer_name' => 'Sara Bekele',       'plate_number' => 'AA-45678', 'phone_number' => '0945678901', 'inspect_date' => now()->subDays(300), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Biniam Tadesse',    'plate_number' => 'AA-56789', 'phone_number' => '0956789012', 'inspect_date' => now()->subDays(200), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Meron Alemu',       'plate_number' => 'AA-67890', 'phone_number' => '0967890123', 'inspect_date' => now()->subDays(100), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Kebede Worku',      'plate_number' => 'AA-78901', 'phone_number' => '0978901234', 'inspect_date' => now()->subDays(50),  'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Almaz Desta',       'plate_number' => 'OR-11111', 'phone_number' => '0911223344', 'inspect_date' => now()->subDays(10),  'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Getachew Mulatu',   'plate_number' => 'OR-22222', 'phone_number' => '0922334455', 'inspect_date' => now()->subDays(370), 'sms_count' => 1, 'sms_sent_date' => now()->subDays(30)],
            ['customer_name' => 'Tsehay Belay',      'plate_number' => 'OR-33333', 'phone_number' => '0933445566', 'inspect_date' => now()->subDays(1),   'sms_count' => 0, 'sms_sent_date' => null],
        ];

        foreach ($customers as $c) {
            YeneBoloEth1::firstOrCreate(
                ['user_id' => $bolo->id, 'plate_number' => $c['plate_number']],
                array_merge($c, ['user_id' => $bolo->id])
            );
        }

        // Bolo customers for Tigist's center
        $customers2 = [
            ['customer_name' => 'Lemlem Haile',      'plate_number' => 'AA-99001', 'phone_number' => '0911001122', 'inspect_date' => now()->subDays(330), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Tesfaye Negash',    'plate_number' => 'AA-99002', 'phone_number' => '0922112233', 'inspect_date' => now()->subDays(345), 'sms_count' => 1, 'sms_sent_date' => now()],
            ['customer_name' => 'Frehiwot Solomon',  'plate_number' => 'AA-99003', 'phone_number' => '0933223344', 'inspect_date' => now()->subDays(260), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Daniel Yosef',      'plate_number' => 'AA-99004', 'phone_number' => '0944334455', 'inspect_date' => now()->subDays(180), 'sms_count' => 0, 'sms_sent_date' => null],
            ['customer_name' => 'Bethlehem Girma',   'plate_number' => 'AA-99005', 'phone_number' => '0955445566', 'inspect_date' => now()->subDays(60),  'sms_count' => 0, 'sms_sent_date' => null],
        ];

        foreach ($customers2 as $c) {
            YeneBoloEth1::firstOrCreate(
                ['user_id' => $bolo2->id, 'plate_number' => $c['plate_number']],
                array_merge($c, ['user_id' => $bolo2->id])
            );
        }
    }
}
