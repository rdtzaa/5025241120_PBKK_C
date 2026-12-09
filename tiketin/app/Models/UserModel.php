<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table          = 'users';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $allowedFields  = ['role_id', 'name', 'email', 'password', 'phone', 'organization', 'status', 'last_login_at'];
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    /** Pengguna beserta nama perannya. */
    public function withRole()
    {
        return $this->select('users.*, roles.role_name, roles.label AS role_label')
            ->join('roles', 'roles.id = users.role_id');
    }

    public function findByEmail(string $email): ?array
    {
        return $this->withRole()->where('users.email', strtolower(trim($email)))->first();
    }
}
