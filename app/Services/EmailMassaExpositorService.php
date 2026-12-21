<?php

namespace App\Services;

/**
 * Envio de e-mails em massa para expositores, com segmentação.
 *
 * O Reply-To destes envios é sempre o e-mail comercial (os e-mails
 * transacionais usam o padrão relacionamento@ via ResendService).
 */
class EmailMassaExpositorService
{
    /** Reply-To usado em todos os e-mails em massa para expositores */
    public const REPLY_TO = 'comercial@dreamfest.com.br';

    protected $resendService;
    protected $campanhaModel;

    public function __construct()
    {
        $this->resendService = new ResendService();
        $this->campanhaModel = new \App\Models\EmailMassaCampanhaModel();
    }

    /**
     * Segmentos disponíveis e se exigem evento.
     */
    public static function segmentos(): array
    {
        return [
            'todos'               => ['label' => 'Todos os expositores ativos', 'exige_evento' => false],
            'com_contrato'        => ['label' => 'Com contrato no evento', 'exige_evento' => true],
            'sem_contrato'        => ['label' => 'Sem contrato no evento', 'exige_evento' => true],
            'inadimplentes'       => ['label' => 'Com parcela vencida no evento', 'exige_evento' => true],
            'assinatura_pendente' => ['label' => 'Com contrato pendente de assinatura no evento', 'exige_evento' => true],
        ];
    }

    /**
     * Resolve a lista de destinatários (expositores distintos, ativos e com e-mail).
     *
     * @return array Lista de objetos {id, nome, nome_fantasia, email}
     */
    public function resolverDestinatarios(string $segmento, ?int $eventId = null): array
    {
        $db = \Config\Database::connect();

        $base = "e.ativo = 1 AND e.deleted_at IS NULL AND e.email IS NOT NULL AND e.email <> ''";
        $contratoValido = "c.deleted_at IS NULL AND c.situacao NOT IN ('cancelado','banido')";

        switch ($segmento) {
            case 'todos':
                $sql = "SELECT e.id, e.nome, e.nome_fantasia, e.email
                        FROM expositores e
                        WHERE {$base}";
                return $db->query($sql)->getResult();

            case 'com_contrato':
                $sql = "SELECT DISTINCT e.id, e.nome, e.nome_fantasia, e.email
                        FROM expositores e
                        INNER JOIN contratos c ON c.expositor_id = e.id AND {$contratoValido} AND c.event_id = ?
                        WHERE {$base}";
                return $db->query($sql, [$eventId])->getResult();

            case 'sem_contrato':
                $sql = "SELECT e.id, e.nome, e.nome_fantasia, e.email
                        FROM expositores e
                        WHERE {$base}
                          AND NOT EXISTS (
                              SELECT 1 FROM contratos c
                              WHERE c.expositor_id = e.id AND {$contratoValido} AND c.event_id = ?
                          )";
                return $db->query($sql, [$eventId])->getResult();

            case 'inadimplentes':
                $sql = "SELECT DISTINCT e.id, e.nome, e.nome_fantasia, e.email
                        FROM expositores e
                        INNER JOIN contratos c ON c.expositor_id = e.id AND {$contratoValido} AND c.event_id = ?
                        INNER JOIN contrato_parcelas p ON p.contrato_id = c.id
                            AND (p.status_local = 'vencido'
                                 OR (p.status_local = 'pendente' AND p.data_vencimento < CURDATE()))
                        WHERE {$base}";
                return $db->query($sql, [$eventId])->getResult();

            case 'assinatura_pendente':
                $sql = "SELECT DISTINCT e.id, e.nome, e.nome_fantasia, e.email
                        FROM expositores e
                        INNER JOIN contratos c ON c.expositor_id = e.id AND {$contratoValido} AND c.event_id = ?
                        INNER JOIN contrato_documentos d ON d.contrato_id = c.id AND d.status = 'pendente_assinatura'
                        WHERE {$base}";
                return $db->query($sql, [$eventId])->getResult();

            default:
                return [];
        }
    }

    /**
     * Envia a campanha em massa e registra o resultado.
     *
     * Suporta os placeholders {nome} e {nome_fantasia} no corpo, substituídos
     * por destinatário.
     *
     * @return array ['ok'=>bool, 'erro'=>string, 'total'=>int, 'enviados'=>int, 'falhas'=>int]
     */
    public function enviar(
        string $assunto,
        string $corpoHtml,
        string $segmento,
        ?int $eventId = null,
        ?int $usuarioId = null
    ): array {
        $segmentos = self::segmentos();

        if (!isset($segmentos[$segmento])) {
            return ['ok' => false, 'erro' => 'Segmento inválido.', 'total' => 0, 'enviados' => 0, 'falhas' => 0];
        }

        if ($segmentos[$segmento]['exige_evento'] && empty($eventId)) {
            return ['ok' => false, 'erro' => 'Selecione um evento para este segmento.', 'total' => 0, 'enviados' => 0, 'falhas' => 0];
        }

        if (trim($assunto) === '' || trim(strip_tags($corpoHtml)) === '') {
            return ['ok' => false, 'erro' => 'Preencha o assunto e o conteúdo do e-mail.', 'total' => 0, 'enviados' => 0, 'falhas' => 0];
        }

        $destinatarios = $this->resolverDestinatarios($segmento, $eventId);

        if (empty($destinatarios)) {
            return ['ok' => false, 'erro' => 'Nenhum destinatário encontrado para este segmento.', 'total' => 0, 'enviados' => 0, 'falhas' => 0];
        }

        // Monta um e-mail por destinatário (com personalização)
        $emails = [];
        foreach ($destinatarios as $dest) {
            $nome = $dest->nome_fantasia ?: $dest->nome;
            $corpoPersonalizado = strtr($corpoHtml, [
                '{nome}'          => esc($nome),
                '{nome_fantasia}' => esc($dest->nome_fantasia ?: $dest->nome),
            ]);

            $emails[] = [
                'to'      => $dest->email,
                'subject' => $assunto,
                'html'    => view('EmailsMassa/corpo', ['corpo' => $corpoPersonalizado]),
            ];
        }

        $resultado = $this->resendService->enviarLote($emails, self::REPLY_TO);

        // Registra a campanha
        $this->campanhaModel->insert([
            'assunto'             => $assunto,
            'segmento'            => $segmento,
            'event_id'            => $eventId ?: null,
            'total_destinatarios' => count($destinatarios),
            'enviados'            => $resultado['enviados'],
            'falhas'              => $resultado['falhas'],
            'reply_to'            => self::REPLY_TO,
            'enviado_por'         => $usuarioId,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);

        return [
            'ok'       => true,
            'erro'     => '',
            'total'    => count($destinatarios),
            'enviados' => $resultado['enviados'],
            'falhas'   => $resultado['falhas'],
        ];
    }
}
