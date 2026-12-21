<?php

namespace App\Models;

use CodeIgniter\Model;

class ContratoDocumentoEnvioModel extends Model
{
    protected $table         = 'contrato_documento_envios';
    protected $returnType    = 'object';
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'contrato_id',
        'documento_id',
        'destinatario',
        'tipo',
        'status',
        'erro',
        'enviado_por',
        'created_at',
    ];

    protected $useTimestamps = false;

    /**
     * Registra uma tentativa de envio de documento.
     */
    public function registrar(
        int $contratoId,
        int $documentoId,
        string $destinatario,
        string $tipo,
        bool $sucesso,
        ?string $erro = null,
        ?int $enviadoPor = null
    ): void {
        $this->insert([
            'contrato_id'  => $contratoId,
            'documento_id' => $documentoId,
            'destinatario' => $destinatario,
            'tipo'         => $tipo,
            'status'       => $sucesso ? 'enviado' : 'falhou',
            'erro'         => $erro,
            'enviado_por'  => $enviadoPor,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Histórico de envios de um documento (mais recentes primeiro).
     */
    public function buscaPorDocumento(int $documentoId): array
    {
        return $this->where('documento_id', $documentoId)
            ->orderBy('id', 'DESC')
            ->findAll();
    }
}
