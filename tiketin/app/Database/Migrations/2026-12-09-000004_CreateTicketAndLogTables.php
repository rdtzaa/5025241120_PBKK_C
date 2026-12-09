<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTicketAndLogTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_item_id' => ['type' => 'INT', 'unsigned' => true],
            'ticket_code'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'attendee_name'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'attendee_email'  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'qr_token'        => ['type' => 'VARCHAR', 'constraint' => 64],
            'status'          => ['type' => 'ENUM', 'constraint' => ['valid', 'used', 'cancelled'], 'default' => 'valid'],
            'issued_at'       => ['type' => 'DATETIME'],
            'used_at'         => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ticket_code');
        $this->forge->addUniqueKey('qr_token');
        $this->forge->addKey('booking_item_id');
        $this->forge->addForeignKey('booking_item_id', 'booking_items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('e_tickets');

        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'e_ticket_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'event_id'     => ['type' => 'INT', 'unsigned' => true],
            'officer_id'   => ['type' => 'INT', 'unsigned' => true],
            'scanned_code' => ['type' => 'VARCHAR', 'constraint' => 100],
            'checkin_time' => ['type' => 'DATETIME'],
            'status'       => ['type' => 'ENUM', 'constraint' => ['success', 'rejected']],
            'reason'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('e_ticket_id');
        $this->forge->addKey(['event_id', 'checkin_time']);
        $this->forge->addKey('officer_id');
        $this->forge->addForeignKey('e_ticket_id', 'e_tickets', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('officer_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('check_ins');

        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'activity'    => ['type' => 'VARCHAR', 'constraint' => 60],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'ip_address'  => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'created_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('activity_logs');

        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 60],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('setting_key');
        $this->forge->createTable('settings');

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'expires_at' => ['type' => 'DATETIME'],
            'used_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('token_hash');
        $this->forge->addKey('email');
        $this->forge->createTable('password_resets');
    }

    public function down(): void
    {
        $this->forge->dropTable('password_resets', true);
        $this->forge->dropTable('settings', true);
        $this->forge->dropTable('activity_logs', true);
        $this->forge->dropTable('check_ins', true);
        $this->forge->dropTable('e_tickets', true);
    }
}
