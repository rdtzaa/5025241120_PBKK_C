<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table          = 'payments';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['booking_id', 'payment_reference', 'payment_method', 'payment_channel', 'va_number', 'amount', 'payment_status', 'proof_file', 'verified_by', 'paid_at', 'expired_at'];
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

}
