<?php

namespace App\Models;

use CodeIgniter\Model;

class SettingModel extends Model
{
    protected $table          = 'settings';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['setting_key', 'setting_value'];
    protected $useTimestamps  = true;
    protected $createdField   = '';
    protected $updatedField   = 'updated_at';

}
