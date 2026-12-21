<?php

namespace App\Services;

/**
 * Orquestra a geração e o envio do documento de contrato para assinatura.
 *
 * Centraliza a lógica que antes estava acoplada ao controller ContratoDocumentos,
 * para que tanto a criação do contrato (envio automático ao expositor) quanto a
 * tela de gerenciamento de documentos usem exatamente o mesmo fluxo.
 */
class ContratoDocumentoService
{
    protected $documentoModel;
    protected $contratoModel;
    protected $expositorModel;
    protected $eventoModel;
    protected $envioModel;
    protected $resendService;

    public function __construct()
    {
        $this->documentoModel = new \App\Models\ContratoDocumentoModel();
        $this->contratoModel  = new \App\Models\ContratoModel();
        $this->expositorModel = new \App\Models\ExpositorModel();
        $this->eventoModel    = new \App\Models\EventoModel();
        $this->envioModel     = new \App\Models\ContratoDocumentoEnvioModel();
        $this->resendService  = new ResendService();
    }

    /**
     * Gera o documento (rascunho) a partir do modelo e já o envia para assinatura.
     * Usado no fluxo de criação de contrato, para que o expositor receba o contrato
     * imediatamente após a criação.
     *
     * @return array ['ok'=>bool, 'erro'=>string, 'documento_id'=>int|null,
     *                 'email_enviado'=>bool, 'url_assinatura'=>string]
     */
    public function gerarEEnviar(int $contratoId, ?int $modeloId = null, ?int $enviadoPor = null): array
    {
        $contrato = $this->contratoModel->find($contratoId);
        if (!$contrato) {
            return $this->erro('Contrato não encontrado.');
        }

        $expositor = $this->expositorModel->find($contrato->expositor_id);
        if (!$expositor) {
            return $this->erro('Expositor não encontrado para este contrato.');
        }

        if (empty($expositor->email)) {
            return $this->erro('O expositor não possui e-mail cadastrado para receber o contrato.');
        }

        if ((float)($contrato->valor_final ?? 0) <= 0) {
            return $this->erro('O contrato não possui itens com valor. Adicione itens antes de enviar.');
        }

        // Idempotência: se já existe documento ativo não-rascunho, não gera outro
        $ativo = $this->documentoModel->buscaDocumentoAtivo($contratoId);
        if ($ativo && $ativo->status !== 'rascunho') {
            return $this->erro('Já existe um documento em andamento para este contrato.');
        }

        // Gera o documento (rascunho)
        $documentoId = $this->documentoModel->gerarDocumento($contratoId, $modeloId);
        if (!$documentoId) {
            return $this->erro(
                $this->documentoModel->getUltimoErro()
                ?? 'Não foi possível gerar o documento. Verifique se há um modelo configurado para este tipo de contrato.'
            );
        }

        $documento = $this->documentoModel->find($documentoId);

        return $this->enviarParaAssinatura($documento, $contrato, $expositor, $enviadoPor);
    }

    /**
     * Envia um documento em rascunho para assinatura: gera o hash, marca como
     * pendente de assinatura e dispara o e-mail com o link para o expositor.
     *
     * @param \App\Entities\ContratoDocumento $documento
     * @return array ['ok'=>bool, 'erro'=>string, 'documento_id'=>int|null,
     *                 'email_enviado'=>bool, 'url_assinatura'=>string]
     */
    public function enviarParaAssinatura($documento, $contrato = null, $expositor = null, ?int $enviadoPor = null): array
    {
        if (!$documento) {
            return $this->erro('Documento não encontrado.');
        }

        if ($documento->status !== 'rascunho') {
            return $this->erro('Apenas documentos em rascunho podem ser enviados para assinatura.');
        }

        $contrato  = $contrato  ?? $this->contratoModel->find($documento->contrato_id);
        $expositor = $expositor ?? ($contrato ? $this->expositorModel->find($contrato->expositor_id) : null);
        $evento    = $contrato  ? $this->eventoModel->find($contrato->event_id) : null;

        if (!$expositor || empty($expositor->email)) {
            return $this->erro('O expositor não possui e-mail cadastrado para receber o contrato.');
        }

        // Marca como pendente de assinatura
        $documento->gerarHashAssinatura();
        $documento->status     = 'pendente_assinatura';
        $documento->data_envio = date('Y-m-d H:i:s');

        if (!$this->documentoModel->save($documento)) {
            return $this->erro('Erro ao preparar o documento para assinatura.');
        }

        // Dispara o e-mail e registra a tentativa no log.
        // Uma falha aqui NÃO invalida o documento gerado: o admin pode reenviar.
        $emailEnviado = $this->dispararEmailAssinatura($documento, $contrato, $expositor, $evento, 'assinatura', $enviadoPor);

        return [
            'ok'             => true,
            'erro'           => '',
            'documento_id'   => (int)$documento->id,
            'email_enviado'  => $emailEnviado,
            'url_assinatura' => $documento->getUrlAssinatura(),
        ];
    }

    /**
     * Reenvia o e-mail de assinatura de um documento que já está pendente de
     * assinatura, sem alterar o hash/status. Atualiza a data de envio e registra
     * a tentativa no log.
     *
     * @return array ['ok'=>bool, 'erro'=>string, 'documento_id'=>int|null,
     *                 'email_enviado'=>bool, 'url_assinatura'=>string]
     */
    public function reenviar(int $documentoId, ?int $enviadoPor = null): array
    {
        $documento = $this->documentoModel->find($documentoId);

        if (!$documento) {
            return $this->erro('Documento não encontrado.');
        }

        if ($documento->status !== 'pendente_assinatura') {
            return $this->erro('Apenas documentos pendentes de assinatura podem ser reenviados.');
        }

        $contrato  = $this->contratoModel->find($documento->contrato_id);
        $expositor = $contrato ? $this->expositorModel->find($contrato->expositor_id) : null;
        $evento    = $contrato ? $this->eventoModel->find($contrato->event_id) : null;

        if (!$expositor || empty($expositor->email)) {
            return $this->erro('O expositor não possui e-mail cadastrado para receber o contrato.');
        }

        // Garante que exista um hash válido (documentos antigos podem não ter)
        if (empty($documento->hash_assinatura)) {
            $documento->gerarHashAssinatura();
        }
        $documento->data_envio = date('Y-m-d H:i:s');
        $this->documentoModel->save($documento);

        $emailEnviado = $this->dispararEmailAssinatura($documento, $contrato, $expositor, $evento, 'reenvio', $enviadoPor);

        return [
            'ok'             => true,
            'erro'           => '',
            'documento_id'   => (int)$documento->id,
            'email_enviado'  => $emailEnviado,
            'url_assinatura' => $documento->getUrlAssinatura(),
        ];
    }

    /**
     * Renderiza e dispara o e-mail de assinatura, registrando a tentativa no log.
     * Retorna true se o e-mail foi enviado com sucesso.
     */
    private function dispararEmailAssinatura($documento, $contrato, $expositor, $evento, string $tipo, ?int $enviadoPor): bool
    {
        $erro = null;
        $sucesso = false;

        try {
            $mensagem = view('ContratoDocumentos/email_assinatura', [
                'documento'      => $documento,
                'contrato'       => $contrato,
                'expositor'      => $expositor,
                'evento'         => $evento,
                'url_assinatura' => $documento->getUrlAssinatura(),
            ]);

            $this->resendService->enviarEmail(
                $expositor->email,
                'Seu contrato está pronto para assinatura - ' . esc($evento->nome ?? 'Evento'),
                $mensagem
            );

            $sucesso = true;
        } catch (\Throwable $e) {
            $erro = $e->getMessage();
            log_message('error', 'ContratoDocumentoService: falha ao enviar e-mail (' . $tipo . ') do documento '
                . $documento->id . ': ' . $erro);
        }

        $this->envioModel->registrar(
            (int) $documento->contrato_id,
            (int) $documento->id,
            $expositor->email,
            $tipo,
            $sucesso,
            $erro,
            $enviadoPor
        );

        return $sucesso;
    }

    /**
     * Monta um retorno de erro padronizado.
     */
    private function erro(string $mensagem): array
    {
        return [
            'ok'             => false,
            'erro'           => $mensagem,
            'documento_id'   => null,
            'email_enviado'  => false,
            'url_assinatura' => '',
        ];
    }
}
