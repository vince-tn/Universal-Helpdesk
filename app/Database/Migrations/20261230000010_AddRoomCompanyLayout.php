<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRoomCompanyLayout extends Migration
{
    public function up()
    {
        $this->forge->addColumn('rooms', [
            'company' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'after' => 'name'],
            'layout'  => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'equipment'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('rooms', ['company', 'layout']);
    }
}
