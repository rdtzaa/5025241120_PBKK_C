<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBookingTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'user_id'      => ['type' => 'INT', 'unsigned' => true],
            'event_id'     => ['type' => 'INT', 'unsigned' => true],
            'booking_date' => ['type' => 'DATETIME'],
            'buyer_name'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'buyer_email'  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'buyer_phone'  => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'subtotal'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'admin_fee'    => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'discount'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'total_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'status'       => ['type' => 'ENUM', 'constraint' => ['pending', 'paid', 'expired', 'cancelled', 'refunded'], 'default' => 'pending'],
            'expired_at'   => ['type' => 'DATETIME'],
            'paid_at'      => ['type' => 'DATETIME', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('booking_code');
        $this->forge->addKey('user_id');
        $this->forge->addKey('event_id');
        $this->forge->addKey(['status', 'expired_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('bookings');

        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_id'         => ['type' => 'INT', 'unsigned' => true],
            'ticket_category_id' => ['type' => 'INT', 'unsigned' => true],
            'ticket_name'        => ['type' => 'VARCHAR', 'constraint' => 80],
            'quantity'           => ['type' => 'INT', 'unsigned' => true],
            'unit_price'         => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'subtotal'           => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'attendees'          => ['type' => 'TEXT', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('booking_id');
        $this->forge->addKey('ticket_category_id');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('ticket_category_id', 'ticket_categories', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('booking_items');

        $this->forge->addField([
            'id'                => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'booking_id'        => ['type' => 'INT', 'unsigned' => true],
            'payment_reference' => ['type' => 'VARCHAR', 'constraint' => 40],
            'payment_method'    => ['type' => 'VARCHAR', 'constraint' => 20],
            'payment_channel'   => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'va_number'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'amount'            => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'payment_status'    => ['type' => 'ENUM', 'constraint' => ['pending', 'paid', 'failed', 'expired', 'refunded'], 'default' => 'pending'],
            'proof_file'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'verified_by'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'paid_at'           => ['type' => 'DATETIME', 'null' => true],
            'expired_at'        => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('payment_reference');
        $this->forge->addKey('booking_id');
        $this->forge->addKey('payment_status');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('verified_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('payments');

        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'payment_id'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'gateway_event_id' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'event_type'       => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'payload'          => ['type' => 'TEXT'],
            'signature_valid'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'notes'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'processed_at'     => ['type' => 'DATETIME', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('payment_id');
        $this->forge->addKey('gateway_event_id');
        $this->forge->addForeignKey('payment_id', 'payments', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('payment_logs');
    }

    public function down(): void
    {
        $this->forge->dropTable('payment_logs', true);
        $this->forge->dropTable('payments', true);
        $this->forge->dropTable('booking_items', true);
        $this->forge->dropTable('bookings', true);
    }
}
