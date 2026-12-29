<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateKnowledgeFiles extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'department_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'article_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'token'         => ['type' => 'VARCHAR', 'constraint' => 32],
            'stored_name'   => ['type' => 'VARCHAR', 'constraint' => 64],
            'original_name' => ['type' => 'VARCHAR', 'constraint' => 200],
            'title'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'send_when'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'extension'     => ['type' => 'VARCHAR', 'constraint' => 10],
            'size'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'ai_use'        => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'none'],
            'shareable'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'read_status'   => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'none'],
            'read_note'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'text_chars'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'uploaded_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('token');
        $this->forge->addKey('department_id');
        $this->forge->addKey('article_id');
        $this->forge->createTable('knowledge_files', true);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'message_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'file_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('message_id');
        $this->forge->addKey('file_id');
        $this->forge->createTable('ticket_message_files', true);

        foreach (['knowledge_articles', 'guardrails'] as $table) {
            if (! $this->db->fieldExists('source_file_id', $table)) {
                $this->forge->addColumn($table, [
                    'source_file_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                ]);
                $this->db->query('CREATE INDEX ' . $table . '_source_file ON ' . $table . ' (source_file_id)');
            }
        }
    }

    public function down()
    {
        foreach (['knowledge_articles', 'guardrails'] as $table) {
            if ($this->db->fieldExists('source_file_id', $table)) {
                $this->db->table($table)->where('source_file_id IS NOT NULL', null, false)->delete();
                $this->forge->dropColumn($table, 'source_file_id');
            }
        }

        $this->forge->dropTable('ticket_message_files', true);
        $this->forge->dropTable('knowledge_files', true);
    }
}
