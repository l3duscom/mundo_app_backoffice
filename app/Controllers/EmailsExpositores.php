<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\EmailMassaExpositorService;

class EmailsExpositores extends BaseController
{
    private $service;
    private $eventoModel;
    private $campanhaModel;

    public function __construct()
    {
        $this->service       = new EmailMassaExpositorService();
        $this->eventoModel   = new \App\Models\EventoModel();
        $this->campanhaModel = new \App\Models\EmailMassaCampanhaModel();
    }

    /**
     * Tela de composição do e-mail em massa + histórico.
     */
    public function index()
    {
        if (!$this->usuarioLogado()->temPermissaoPara('listar-expositores')) {
            return redirect()->back()->with('atencao', $this->usuarioLogado()->nome . ', você não tem permissão para acessar esse menu.');
        }

        $data = [
            'titulo'    => 'E-mails em massa para expositores',
            'segmentos' => EmailMassaExpositorService::segmentos(),
            'eventos'   => $this->eventoModel->orderBy('id', 'DESC')->findAll(),
            'campanhas' => $this->campanhaModel->ultimas(20),
        ];

        return view('EmailsMassa/index', $data);
    }

    /**
     * Conta destinatários de um segmento (AJAX, para pré-visualização).
     */
    public function contar()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $retorno['token'] = csrf_hash();

        $segmento = $this->request->getPost('segmento');
        $eventId  = $this->request->getPost('event_id');
        $eventId  = $eventId ? (int) $eventId : null;

        $destinatarios = $this->service->resolverDestinatarios((string) $segmento, $eventId);

        $retorno['total'] = count($destinatarios);
        return $this->response->setJSON($retorno);
    }

    /**
     * Dispara o envio em massa (AJAX).
     */
    public function enviar()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        if (!$this->usuarioLogado()->temPermissaoPara('listar-expositores')) {
            return $this->response->setJSON(['erro' => 'Você não tem permissão para enviar e-mails em massa.']);
        }

        $retorno['token'] = csrf_hash();

        $assunto  = (string) $this->request->getPost('assunto');
        $corpo    = (string) $this->request->getPost('corpo_html');
        $segmento = (string) $this->request->getPost('segmento');
        $eventId  = $this->request->getPost('event_id');
        $eventId  = $eventId ? (int) $eventId : null;

        $resultado = $this->service->enviar(
            $assunto,
            $corpo,
            $segmento,
            $eventId,
            $this->usuarioLogado()->id
        );

        if (!$resultado['ok']) {
            $retorno['erro'] = $resultado['erro'];
            return $this->response->setJSON($retorno);
        }

        $retorno['sucesso'] = sprintf(
            'Campanha enviada! Destinatários: %d · Enviados: %d · Falhas: %d',
            $resultado['total'],
            $resultado['enviados'],
            $resultado['falhas']
        );
        return $this->response->setJSON($retorno);
    }
}
