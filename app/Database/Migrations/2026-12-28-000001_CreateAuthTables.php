<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAuthTables extends Migration
{
    public function up(): void
    {
        $id   = ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
        $user = ['type' => 'INT', 'unsigned' => true];
        $flag = ['type' => 'TINYINT', 'default' => 0];
        $date = ['type' => 'DATETIME', 'null' => true];

        $this->forge->addField([
            'group_id'         => $id,
            'group_name'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'group_child'      => ['type' => 'INT', 'default' => 0],
            'group_permission' => ['type' => 'TEXT', 'null' => true],
            'group_created_at' => $date,
            'group_updated_at' => $date,
            'group_is_deleted' => $flag,
        ]);
        $this->forge->addPrimaryKey('group_id');
        $this->forge->createTable('groups');

        $this->forge->addField([
            'user_id'              => $id,
            'user_level'           => ['type' => 'TINYINT', 'default' => 2], // 1: admin, 2: user
            'user_group'           => ['type' => 'INT', 'default' => 0],
            'user_email'           => ['type' => 'VARCHAR', 'constraint' => 190],
            'user_password'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'user_name'            => ['type' => 'VARCHAR', 'constraint' => 50],
            'user_surname'         => ['type' => 'VARCHAR', 'constraint' => 50],
            'user_phone'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => ''],
            'user_token'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true], // empty: account is verified
            'user_last_ip'         => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_last_login'      => $date,
            'user_ip_code'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true], // hash of the security code
            'user_ip_code_expires' => $date,
            'user_attempts'        => ['type' => 'TINYINT', 'default' => 0],
            'user_locked_until'    => $date,
            'user_is_deleted'      => $flag,
            'user_created_at'      => $date,
            'user_updated_at'      => $date,
        ]);
        $this->forge->addPrimaryKey('user_id');
        $this->forge->addUniqueKey('user_email');
        $this->forge->createTable('users');

        $this->forge->addField([
            'license_id'         => $id,
            'license_user_id'    => $user,
            'license_type'       => ['type' => 'TINYINT', 'default' => 1], // 1: license, 2: demo
            'license_start_date' => ['type' => 'DATE'],
            'license_end_date'   => ['type' => 'DATE'],
            'license_is_deleted' => $flag,
            'license_created_at' => $date,
            'license_updated_at' => $date,
        ]);
        $this->forge->addPrimaryKey('license_id');
        $this->forge->addForeignKey('license_user_id', 'users', 'user_id', '', 'CASCADE');
        $this->forge->createTable('license');

        $this->forge->addField([
            'user_device_id'         => $id,
            'user_device_user_id'    => $user,
            'user_device_ip_address' => ['type' => 'VARCHAR', 'constraint' => 45],
            'user_device_log'        => ['type' => 'TEXT'],
            'user_device_created_at' => $date,
            'user_device_updated_at' => $date,
            'user_device_is_deleted' => $flag,
        ]);
        $this->forge->addPrimaryKey('user_device_id');
        $this->forge->addForeignKey('user_device_user_id', 'users', 'user_id', '', 'CASCADE');
        $this->forge->createTable('user_devices');
    }

    public function down(): void
    {
        foreach (['user_devices', 'license', 'users', 'groups'] as $table) {
            $this->forge->dropTable($table);
        }
    }
}
