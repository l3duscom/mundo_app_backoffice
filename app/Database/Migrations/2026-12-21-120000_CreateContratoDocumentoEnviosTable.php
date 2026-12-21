<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateContratoDocumentoEnviosTable extends Migration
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
            'contrato_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'comment'    => 'ID do contrato',
            ],
            'documento_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'comment'    => 'ID do documento enviado',
            ],
            'destinatario' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'comment'    => 'E-mail do destinatário',
            ],
            'tipo' => [
                'type'       => 'ENUM',
                'constraint' => ['assinatura', 'reenvio', 'confirmacao'],
                'default'    => 'assinatura',
                'comment'    => 'Tipo do envio',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['enviado', 'falhou'],
                'default'    => 'enviado',
                'comment'    => 'Resultado do envio',
            ],
            'erro' => [
                'type'    => 'TEXT',
                'null'    => true,
                'comment' => 'Mensagem de erro, quando o envio falha',
            ],
            'enviado_por' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'comment'    => 'ID do usuário que disparou (null = automático)',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('contrato_id');
        $this->forge->addKey('documento_id');
        $this->forge->addKey('status');
        $this->forge->createTable('contrato_documento_envios');
    }

    public function down()
    {
        $this->forge->dropTable('contrato_documento_envios');
    }
}
