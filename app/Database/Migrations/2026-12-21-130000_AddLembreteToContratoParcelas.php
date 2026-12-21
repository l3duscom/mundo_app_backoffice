<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLembreteToContratoParcelas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('contrato_parcelas', [
            'ultimo_lembrete_em' => [
                'type'    => 'DATE',
                'null'    => true,
                'after'   => 'synced_at',
                'comment' => 'Data do último lembrete de cobrança enviado',
            ],
            'qtd_lembretes' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
                'after'      => 'ultimo_lembrete_em',
                'comment'    => 'Quantidade de lembretes já enviados',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('contrato_parcelas', ['ultimo_lembrete_em', 'qtd_lembretes']);
    }
}
