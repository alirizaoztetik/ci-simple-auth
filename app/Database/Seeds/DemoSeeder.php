<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Demo accounts for local testing. Do not run it on a live site.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        foreach ([1 => 'Admin', 2 => 'User'] as $level => $name) {
            $this->db->table('users')->insert([
                'user_level'      => $level,
                'user_email'      => strtolower($name) . '@test.com',
                'user_password'   => password_hash('123', PASSWORD_DEFAULT),
                'user_name'       => $name,
                'user_surname'    => 'Test',
                'user_created_at' => $now,
                'user_updated_at' => $now,
            ]);
        }

        $this->db->table('license')->insert([
            'license_user_id'    => $this->db->insertID(),
            'license_type'       => 1,
            'license_start_date' => date('Y-m-d'),
            'license_end_date'   => date('Y-m-d', strtotime('+1 year')),
            'license_created_at' => $now,
            'license_updated_at' => $now,
        ]);
    }
}
