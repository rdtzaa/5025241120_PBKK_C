<?php

namespace App\Models;

use CodeIgniter\Model;

class RoleModel extends Model
{
    protected $table          = 'roles';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['role_name', 'label', 'description'];
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    public function idByName(string $name): ?int
    {
        $row = $this->where('role_name', $name)->first();

        return $row ? (int) $row['id'] : null;
    }
}
