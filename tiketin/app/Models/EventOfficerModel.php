<?php

namespace App\Models;

use CodeIgniter\Model;

class EventOfficerModel extends Model
{
    protected $table          = 'event_officers';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['event_id', 'officer_id', 'gate', 'assigned_at'];
    protected $useTimestamps  = false;
    protected $createdField   = '';
    protected $updatedField   = '';

}
