<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddKnowledgeAudienceCompany extends Migration
{
    public function up()
    {
        foreach (['knowledge_articles', 'knowledge_files'] as $table) {
            $this->forge->addColumn($table, [
                'audience' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => false, 'default' => 'everyone'],
                'company'  => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            ]);
        }
    }

    public function down()
    {
        foreach (['knowledge_articles', 'knowledge_files'] as $table) {
            $this->forge->dropColumn($table, ['audience', 'company']);
        }
    }
}
