<?php

namespace App\Models;

use CodeIgniter\Model;

class EmailMassaCampanhaModel extends Model
{
    protected $table         = 'email_massa_campanhas';
    protected $returnType    = 'object';
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'assunto',
        'segmento',
        'event_id',
        'total_destinatarios',
        'enviados',
        'falhas',
        'reply_to',
        'enviado_por',
        'created_at',
    ];

    protected $useTimestamps = false;

    /**
     * Últimas campanhas enviadas (com nome do evento e do usuário).
     */
    public function ultimas(int $limite = 20): array
    {
        return $this->select('email_massa_campanhas.*, eventos.nome AS evento_nome, usuarios.nome AS usuario_nome')
            ->join('eventos', 'eventos.id = email_massa_campanhas.event_id', 'left')
            ->join('usuarios', 'usuarios.id = email_massa_campanhas.enviado_por', 'left')
            ->orderBy('email_massa_campanhas.id', 'DESC')
            ->findAll($limite);
    }
}
