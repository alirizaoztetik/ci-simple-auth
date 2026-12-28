<?php

namespace App\Models;

use CodeIgniter\Model;

class DeviceModel extends Model
{
    protected $table         = 'user_devices';
    protected $primaryKey    = 'user_device_id';
    protected $returnType    = 'object';
    protected $useTimestamps = true;
    protected $createdField  = 'user_device_created_at';
    protected $updatedField  = 'user_device_updated_at';
    protected $allowedFields = ['user_device_user_id', 'user_device_ip_address', 'user_device_log', 'user_device_is_deleted'];

    /**
     * IP addresses of the devices the user has registered.
     *
     * @return list<string>
     */
    public function addressesOf(int $userId): array
    {
        return $this->where(['user_device_user_id' => $userId, 'user_device_is_deleted' => 0])
            ->findColumn('user_device_ip_address') ?? [];
    }
}
