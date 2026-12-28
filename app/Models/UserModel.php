<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table         = 'users';
    protected $primaryKey    = 'user_id';
    protected $returnType    = 'object';
    protected $useTimestamps = true;
    protected $createdField  = 'user_created_at';
    protected $updatedField  = 'user_updated_at';
    protected $allowedFields = [
        'user_level', 'user_group', 'user_email', 'user_password', 'user_name', 'user_surname',
        'user_phone', 'user_token', 'user_last_ip', 'user_last_login', 'user_ip_code',
        'user_ip_code_expires', 'user_attempts', 'user_locked_until', 'user_is_deleted',
    ];

    public function findByEmail(string $email): ?object
    {
        return $this->where(['user_email' => $email, 'user_is_deleted' => 0])->first();
    }
}
