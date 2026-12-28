<?php

namespace App\Models;

use CodeIgniter\Model;

class LicenseModel extends Model
{
    public const TYPE_DEMO = 2;

    protected $table         = 'license';
    protected $primaryKey    = 'license_id';
    protected $returnType    = 'object';
    protected $useTimestamps = true;
    protected $createdField  = 'license_created_at';
    protected $updatedField  = 'license_updated_at';
    protected $allowedFields = ['license_user_id', 'license_type', 'license_start_date', 'license_end_date', 'license_is_deleted'];

    /**
     * The license of the user that ends last.
     */
    public function latestOf(int $userId): ?object
    {
        return $this->where(['license_user_id' => $userId, 'license_is_deleted' => 0])
            ->orderBy('license_end_date', 'DESC')
            ->first();
    }
}
