<?php

namespace App\Models;

use CodeIgniter\Model;

class CheckInModel extends Model
{
    protected $table          = 'check_ins';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['e_ticket_id', 'event_id', 'officer_id', 'scanned_code', 'checkin_time', 'status', 'reason'];
    protected $useTimestamps  = false;
    protected $createdField   = '';
    protected $updatedField   = '';

}
