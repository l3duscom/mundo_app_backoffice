<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Entities\ContratoDocumento;
use App\Services\ResendService;

class ContratoDocumentos extends BaseController
{
    private $documentoModel;
    private $modeloModel;
    private $contratoModel;
    private $expositorModel;
    private $eventoModel;
    private $resendService;

    public function __construct()
    {
        $this->documentoModel = new \App\Models\ContratoDocumentoModel();
        $this->modeloModel = new \App\Models\ContratoDocumentoModeloModel();
        $this->contratoModel = new \App\Models\ContratoModel();
        $this->expositorModel = new \App\Models\ExpositorModel();
        $this->eventoModel = new \App\Models\EventoModel();
        $this->resendService = new ResendService();
    }

    /**
     * Exibe documentos de um contrato
     */
    public function gerenciar(int $contratoId = null)
    {
        if (!$this->usuarioLogado()->temPermissaoPara('listar-contratos')) {
            return redirect()->back()->with('atencao', 'Você não tem permissão para acessar esse menu.');
        }

        $contrato = $this->buscaContratoOu404($contratoId);
        $expositor = $this->expositorModel->find($contrato->expositor_id);
        $evento = $this->eventoModel->find($contrato->event_id);
        
        $documentos = $this->documentoModel->buscaPorContrato($contratoId);
        $modelos = $this->modeloModel->listaAtivos();

        // Histórico de envios por documento (para exibir na timeline)
        $envioModel = new \App\Models\ContratoDocumentoEnvioModel();
        $enviosPorDocumento = [];
        foreach ($documentos as $doc) {
            $enviosPorDocumento[$doc->id] = $envioModel->buscaPorDocumento((int) $doc->id);
        }

        $data = [
            'titulo' => 'Gerenciar Documentos - ' . esc($contrato->codigo ?? '#' . $contrato->id),
            'contrato' => $contrato,
            'expositor' => $expositor,
            'evento' => $evento,
            'documentos' => $documentos,
            'modelos' => $modelos,
            'envios_por_documento' => $enviosPorDocumento,
        ];

        return view('ContratoDocumentos/gerenciar', $data);
    }

    /**
     * Gera um novo documento a partir de um modelo
     */
    public function gerar()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $retorno['token'] = csrf_hash();

        try {
            $contratoId = $this->request->getPost('contrato_id');
            $modeloId = $this->request->getPost('modelo_id');

            if (empty($contratoId)) {
                $retorno['erro'] = 'ID do contrato não informado.';
                return $this->response->setJSON($retorno);
            }

            $contrato = $this->buscaContratoOu404($contratoId);

            // Verifica se modelo_id é vazio ou não numérico
            $modeloIdInt = !empty($modeloId) ? (int)$modeloId : null;

            // Gera o documento
            $documentoId = $this->documentoModel->gerarDocumento($contratoId, $modeloIdInt);

            if ($documentoId) {
                // Muda situação do contrato para aguardando_contrato
                if (in_array($contrato->situacao, ['proposta', 'proposta_aceita'])) {
                    $contrato->situacao = 'aguardando_contrato';
                    $this->contratoModel->save($contrato);
                }
                
                $retorno['sucesso'] = 'Documento gerado com sucesso!';
                $retorno['documento_id'] = $documentoId;
                return $this->response->setJSON($retorno);
            }

            // Se não gerou, verifica os erros de validação
            $erros = $this->documentoModel->errors();
            if (!empty($erros)) {
                $retorno['erro'] = 'Erro de validação: ' . implode(', ', $erros);
            } else {
                $retorno['erro'] = 'Erro ao gerar documento. Verifique se existe um modelo configurado para este tipo de contrato.';
            }
            return $this->response->setJSON($retorno);

        } catch (\Exception $e) {
            log_message('error', 'Erro ao gerar documento: ' . $e->getMessage() . ' - ' . $e->getTraceAsString());
            $retorno['erro'] = 'Erro interno: ' . $e->getMessage();
            return $this->response->setJSON($retorno);
        }
    }

    /**
     * Visualiza um documento
     */
    public function visualizar(int $id = null)
    {
        $documento = $this->documentoModel->withDeleted(true)->find($id);

        if (!$documento) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Documento não encontrado");
        }

        $contrato = $this->contratoModel->withDeleted(true)->find($documento->contrato_id);

        if (!$contrato) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Contrato não encontrado");
        }

        $data = [
            'titulo' => 'Visualizar Documento',
            'documento' => $documento,
            'contrato' => $contrato,
        ];

        return view('ContratoDocumentos/visualizar', $data);
    }

    /**
     * Visualiza um documento por hash (público para o expositor)
     * Apenas documentos assinados ou confirmados podem ser visualizados
     */
    public function visualizarPorHash(string $hash = null)
    {
        if (empty($hash)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Link inválido");
        }

        $documento = $this->documentoModel->buscaPorHash($hash);

        if (!$documento) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Documento não encontrado");
        }

        // Só permite visualizar documentos assinados ou confirmados
        if (!in_array($documento->status, ['assinado', 'confirmado'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Documento ainda não assinado");
        }

        $contrato = $this->contratoModel->find($documento->contrato_id);
        $expositor = $this->expositorModel->find($contrato->expositor_id);
        $evento = $this->eventoModel->find($contrato->event_id);

        $data = [
            'titulo' => 'Visualizar Contrato',
            'documento' => $documento,
            'contrato' => $contrato,
            'expositor' => $expositor,
            'evento' => $evento,
        ];

        return view('ContratoDocumentos/visualizar_publico', $data);
    }
    /**
     * Edita o conteúdo de um documento
     */
    public function editar(int $id = null)
    {
        if (!$this->usuarioLogado()->temPermissaoPara('editar-contratos')) {
            return redirect()->back()->with('atencao', 'Você não tem permissão para editar documentos.');
        }

        $documento = $this->documentoModel->find($id);
        
        if (!$documento) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Documento não encontrado");
        }

        if (!$documento->podeEditar()) {
            return redirect()->back()->with('atencao', 'Este documento não pode mais ser editado.');
        }

        $contrato = $this->contratoModel->find($documento->contrato_id);

        $data = [
            'titulo' => 'Editar Documento',
            'documento' => $documento,
            'contrato' => $contrato,
        ];

        return view('ContratoDocumentos/editar', $data);
    }

    /**
     * Salva alterações do documento
     */
    public function salvar()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $retorno['token'] = csrf_hash();

        $id = $this->request->getPost('id');
        $conteudo = $this->request->getPost('conteudo_html');

        $documento = $this->documentoModel->find($id);

        if (!$documento || !$documento->podeEditar()) {
            $retorno['erro'] = 'Documento não pode ser editado.';
            return $this->response->setJSON($retorno);
        }

        $documento->conteudo_html = $conteudo;

        if ($this->documentoModel->save($documento)) {
            $retorno['sucesso'] = 'Documento salvo com sucesso!';
            return $this->response->setJSON($retorno);
        }

        $retorno['erro'] = 'Erro ao salvar documento.';
        return $this->response->setJSON($retorno);
    }

    /**
     * Envia documento para assinatura
     */
    public function enviarParaAssinatura()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $retorno['token'] = csrf_hash();

        $id = $this->request->getPost('id');

        $documento = $this->documentoModel->find($id);

        if (!$documento) {
            $retorno['erro'] = 'Documento não encontrado.';
            return $this->response->setJSON($retorno);
        }

        // Delega para o service que centraliza geração/envio
        $service = new \App\Services\ContratoDocumentoService();
        $resultado = $service->enviarParaAssinatura($documento, null, null, $this->usuarioLogado()->id);

        if (!$resultado['ok']) {
            $retorno['erro'] = $resultado['erro'];
            return $this->response->setJSON($retorno);
        }

        $retorno['sucesso'] = $resultado['email_enviado']
            ? 'Documento enviado para assinatura! Um email foi enviado para o expositor.'
            : 'Documento marcado como pendente de assinatura, mas o e-mail não pôde ser enviado. Reenvie pela tela de documentos.';
        $retorno['url_assinatura'] = $resultado['url_assinatura'];
        return $this->response->setJSON($retorno);
    }

    /**
     * Reenvia o e-mail de assinatura de um documento pendente
     */
    public function reenviar()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $retorno['token'] = csrf_hash();

        $id = $this->request->getPost('id');

        $service = new \App\Services\ContratoDocumentoService();
        $resultado = $service->reenviar((int) $id, $this->usuarioLogado()->id);

        if (!$resultado['ok']) {
            $retorno['erro'] = $resultado['erro'];
            return $this->response->setJSON($retorno);
        }

        $retorno['sucesso'] = $resultado['email_enviado']
            ? 'Contrato reenviado ao expositor com sucesso!'
            : 'Não foi possível reenviar o e-mail ao expositor. Tente novamente mais tarde.';
        $retorno['url_assinatura'] = $resultado['url_assinatura'];
        return $this->response->setJSON($retorno);
    }

    /**
     * Painel público do expositor (por hash): mostra o contrato, itens,
     * parcelas e o link de pagamento num só lugar.
     */
    public function painel(string $hash = null)
    {
        if (empty($hash)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Link inválido");
        }

        $documento = $this->documentoModel->buscaPorHash($hash);

        if (!$documento) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Documento não encontrado");
        }

        $contrato = $this->contratoModel->find($documento->contrato_id);

        if (!$contrato) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Contrato não encontrado");
        }

        $expositor = $this->expositorModel->find($contrato->expositor_id);
        $evento = $this->eventoModel->find($contrato->event_id);

        $itemModel = new \App\Models\ContratoItemModel();
        $parcelaModel = new \App\Models\ContratoParcelaModel();

        $data = [
            'titulo'    => 'Painel do Expositor',
            'documento' => $documento,
            'contrato'  => $contrato,
            'expositor' => $expositor,
            'evento'    => $evento,
            'itens'     => $itemModel->buscaPorContrato((int) $contrato->id),
            'parcelas'  => $parcelaModel->buscaPorContrato((int) $contrato->id),
            'totais'    => $parcelaModel->calculaTotais((int) $contrato->id),
        ];

        return view('ContratoDocumentos/painel_publico', $data);
    }

    /**
     * Página de assinatura (público para o expositor)
     */
    public function assinar(string $hash = null)
    {
        if (empty($hash)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Link inválido");
        }

        $documento = $this->documentoModel->buscaPorHash($hash);

        if (!$documento) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Documento não encontrado ou link expirado");
        }

        $contrato = $this->contratoModel->find($documento->contrato_id);
        $expositor = $this->expositorModel->find($contrato->expositor_id);
        $evento = $this->eventoModel->find($contrato->event_id);

        $data = [
            'titulo' => 'Assinatura de Contrato',
            'documento' => $documento,
            'contrato' => $contrato,
            'expositor' => $expositor,
            'evento' => $evento,
        ];

        return view('ContratoDocumentos/assinar', $data);
    }

    /**
     * Processa a assinatura do documento
     */
    public function processarAssinatura()
    {
        $retorno['token'] = csrf_hash();

        $hash = $this->request->getPost('hash');
        $nomeAssinante = $this->request->getPost('nome_assinante');
        $documentoAssinante = $this->request->getPost('documento_assinante');
        $concordo = $this->request->getPost('concordo');

        if (!$concordo) {
            $retorno['erro'] = 'Você deve concordar com os termos para assinar o documento.';
            return $this->response->setJSON($retorno);
        }

        if (empty($nomeAssinante) || empty($documentoAssinante)) {
            $retorno['erro'] = 'Preencha seu nome e documento para assinar.';
            return $this->response->setJSON($retorno);
        }

        $documento = $this->documentoModel->buscaPorHash($hash);

        if (!$documento || !$documento->podeAssinar()) {
            $retorno['erro'] = 'Documento não pode ser assinado. Verifique se o link está correto.';
            return $this->response->setJSON($retorno);
        }

        // Registra a assinatura
        $documento->status = 'assinado';
        $documento->assinado_por = $nomeAssinante;
        $documento->documento_assinante = preg_replace('/[^0-9]/', '', $documentoAssinante);
        $documento->data_assinatura = date('Y-m-d H:i:s');
        $documento->ip_assinatura = $this->request->getIPAddress();
        $documento->user_agent_assinatura = $this->request->getUserAgent()->getAgentString();

        if ($this->documentoModel->save($documento)) {
            // Busca dados do contrato e expositor para enviar o email de notificação
            $contrato = $this->contratoModel->find($documento->contrato_id);
            $expositor = $this->expositorModel->find($contrato->expositor_id);
            $evento = $this->eventoModel->find($contrato->event_id);

            // Confirma automaticamente o documento (sem necessidade de ação manual do admin)
            $documento->status = 'confirmado';
            $documento->data_confirmacao = date('Y-m-d H:i:s');
            $documento->confirmado_por = null; // Confirmação automática
            $this->documentoModel->save($documento);

            // Muda situação do contrato para aguardando_credenciamento (auto-confirmado)
            if (in_array($contrato->situacao, ['aguardando_contrato', 'proposta', 'proposta_aceita', 'contrato_assinado'])) {
                $contrato->situacao = 'aguardando_credenciamento';
                $contrato->data_assinatura = date('Y-m-d');
                $this->contratoModel->save($contrato);
            }

            // Envia email de confirmação para o expositor
            $this->enviaEmailConfirmacao($documento, $contrato, $expositor, $evento);

            $retorno['sucesso'] = 'Documento assinado e confirmado com sucesso! Você já pode escolher seu espaço.';
            return $this->response->setJSON($retorno);
        }

        $retorno['erro'] = 'Erro ao processar assinatura.';
        return $this->response->setJSON($retorno);
    }

    /**
     * Envia email de notificação para a equipe quando o contrato é assinado
     */
    private function enviaEmailNotificacaoAssinatura($documento, $contrato, $expositor, $evento): void
    {
        $data = [
            'documento' => $documento,
            'contrato' => $contrato,
            'expositor' => $expositor,
            'evento' => $evento,
        ];

        $mensagem = view('ContratoDocumentos/email_contrato_assinado', $data);

        // Enviar via Resend para a equipe de relacionamento
        $this->resendService->enviarEmail(
            'relacionamento@dreamfest.com.br',
            '✅ Contrato Assinado - ' . esc($expositor->nome_fantasia ?? $expositor->razao_social ?? 'Expositor') . ' - ' . esc($contrato->codigo ?? '#' . $contrato->id),
            $mensagem
        );
    }

    /**
     * Confirma documento assinado (admin)
     */
    public function confirmar()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $retorno['token'] = csrf_hash();

        $id = $this->request->getPost('id');

        $documento = $this->documentoModel->find($id);

        if (!$documento || !$documento->podeConfirmar()) {
            $retorno['erro'] = 'Documento não pode ser confirmado.';
            return $this->response->setJSON($retorno);
        }

        // Confirma o documento
        $documento->status = 'confirmado';
        $documento->data_confirmacao = date('Y-m-d H:i:s');
        $documento->confirmado_por = $this->usuarioLogado()->id;

        if ($this->documentoModel->save($documento)) {
            // Atualiza status do contrato para aguardando_credenciamento
            $contrato = $this->contratoModel->find($documento->contrato_id);
            if ($contrato) {
                $db = \Config\Database::connect();
                $db->query("UPDATE contratos SET situacao = 'aguardando_credenciamento', data_assinatura = ? WHERE id = ?", [date('Y-m-d'), $contrato->id]);
            }

            // Busca dados do expositor e evento para enviar o email
            $expositor = $this->expositorModel->find($contrato->expositor_id);
            $evento = $this->eventoModel->find($contrato->event_id);

            // Envia email de confirmação para o expositor (com cópia para relacionamento)
            $this->enviaEmailConfirmacao($documento, $contrato, $expositor, $evento);

            $retorno['sucesso'] = 'Documento confirmado! O contrato foi finalizado e o expositor foi notificado.';
            return $this->response->setJSON($retorno);
        }

        $retorno['erro'] = 'Erro ao confirmar documento.';
        return $this->response->setJSON($retorno);
    }

    /**
     * Envia email de confirmação do contrato para o expositor e equipe
     */
    private function enviaEmailConfirmacao($documento, $contrato, $expositor, $evento): void
    {
        $data = [
            'documento' => $documento,
            'contrato' => $contrato,
            'expositor' => $expositor,
            'evento' => $evento,
        ];

        $mensagem = view('ContratoDocumentos/email_contrato_confirmado', $data);

        // Enviar para o expositor e cópia para relacionamento
        $destinatarios = [
            $expositor->email,
            'relacionamento@dreamfest.com.br'
        ];

        $this->resendService->enviarEmailMultiplos(
            $destinatarios,
            '🎉 Contrato Confirmado - ' . esc($evento->nome ?? 'Evento'),
            $mensagem
        );
    }

    /**
     * Cancela um documento
     */
    public function cancelar()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $retorno['token'] = csrf_hash();

        $id = $this->request->getPost('id');

        $documento = $this->documentoModel->find($id);

        if (!$documento) {
            $retorno['erro'] = 'Documento não encontrado.';
            return $this->response->setJSON($retorno);
        }

        if ($documento->status === 'confirmado') {
            $retorno['erro'] = 'Documentos confirmados não podem ser cancelados.';
            return $this->response->setJSON($retorno);
        }

        $documento->status = 'cancelado';

        if ($this->documentoModel->save($documento)) {
            $retorno['sucesso'] = 'Documento cancelado!';
            return $this->response->setJSON($retorno);
        }

        $retorno['erro'] = 'Erro ao cancelar documento.';
        return $this->response->setJSON($retorno);
    }

    /**
     * Busca contrato ou retorna 404
     */
    private function buscaContratoOu404(int $id = null)
    {
        if (!$id || !$contrato = $this->contratoModel->withDeleted(true)->find($id)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Contrato não encontrado");
        }
        return $contrato;
    }

    // ========================================
    // CRUD DE MODELOS DE DOCUMENTO
    // ========================================

    /**
     * Lista modelos de documento
     */
    public function modelos()
    {
        if (!$this->usuarioLogado()->temPermissaoPara('editar-contratos')) {
            return redirect()->back()->with('atencao', 'Você não tem permissão para gerenciar modelos.');
        }

        $modelos = $this->modeloModel->withDeleted(true)->orderBy('nome', 'ASC')->findAll();

        $data = [
            'titulo' => 'Modelos de Documento de Contrato',
            'modelos' => $modelos,
        ];

        return view('ContratoDocumentos/modelos', $data);
    }

    /**
     * Formulário para criar modelo
     */
    public function criarModelo()
    {
        if (!$this->usuarioLogado()->temPermissaoPara('editar-contratos')) {
            return redirect()->back()->with('atencao', 'Você não tem permissão para criar modelos.');
        }

        $data = [
            'titulo' => 'Criar Modelo de Documento',
            'modelo' => new \App\Entities\ContratoDocumentoModelo(),
            'tiposItem' => $this->modeloModel::getTiposItem(),
            'variaveis' => \App\Entities\ContratoDocumentoModelo::getVariaveisPadrao(),
        ];

        return view('ContratoDocumentos/criar_modelo', $data);
    }

    /**
     * Salva novo modelo
     */
    public function salvarModelo()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $retorno['token'] = csrf_hash();

        $post = $this->request->getPost();

        $modelo = new \App\Entities\ContratoDocumentoModelo($post);

        if ($this->modeloModel->save($modelo)) {
            $retorno['sucesso'] = 'Modelo salvo com sucesso!';
            $retorno['id'] = $post['id'] ?? $this->modeloModel->getInsertID();
            return $this->response->setJSON($retorno);
        }

        $retorno['erro'] = 'Erro ao salvar modelo.';
        $retorno['erros_model'] = $this->modeloModel->errors();
        return $this->response->setJSON($retorno);
    }

    /**
     * Edita modelo existente
     */
    public function editarModelo(int $id = null)
    {
        if (!$this->usuarioLogado()->temPermissaoPara('editar-contratos')) {
            return redirect()->back()->with('atencao', 'Você não tem permissão para editar modelos.');
        }

        $modelo = $this->modeloModel->find($id);

        if (!$modelo) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Modelo não encontrado");
        }

        $data = [
            'titulo' => 'Editar Modelo de Documento',
            'modelo' => $modelo,
            'tiposItem' => $this->modeloModel::getTiposItem(),
            'variaveis' => \App\Entities\ContratoDocumentoModelo::getVariaveisPadrao(),
        ];

        return view('ContratoDocumentos/criar_modelo', $data);
    }

    /**
     * Exclui modelo
     */
    public function excluirModelo(int $id = null)
    {
        if (!$this->usuarioLogado()->temPermissaoPara('excluir-contratos')) {
            return redirect()->back()->with('atencao', 'Você não tem permissão para excluir modelos.');
        }

        $modelo = $this->modeloModel->find($id);

        if (!$modelo) {
            return redirect()->back()->with('erro', 'Modelo não encontrado.');
        }

        $this->modeloModel->delete($id);

        return redirect()->to(site_url('contratodocumentos/modelos'))->with('sucesso', 'Modelo excluído com sucesso!');
    }
}

