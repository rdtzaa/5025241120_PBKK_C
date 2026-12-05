<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserProfile extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'phone' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'address' => ['type' => 'TEXT', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', ['phone', 'address', 'updated_at']);
    }
}
