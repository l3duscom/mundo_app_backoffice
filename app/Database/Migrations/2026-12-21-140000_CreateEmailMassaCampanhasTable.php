<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEmailMassaCampanhasTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'assunto' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'comment'    => 'Assunto do e-mail enviado',
            ],
            'segmento' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'comment'    => 'Segmento de destinatários',
            ],
            'event_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'comment'    => 'Evento usado no filtro (quando aplicável)',
            ],
            'total_destinatarios' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'enviados' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'falhas' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'reply_to' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'comment'    => 'Endereço de resposta usado no envio',
            ],
            'enviado_por' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'comment'    => 'ID do usuário que disparou a campanha',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('event_id');
        $this->forge->addKey('segmento');
        $this->forge->createTable('email_massa_campanhas');
    }

    public function down()
    {
        $this->forge->dropTable('email_massa_campanhas');
    }
}
