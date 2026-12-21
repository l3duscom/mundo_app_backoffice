<?php

namespace App\Services;

/**
 * Envia lembretes de cobrança de parcelas de contrato por e-mail ao expositor.
 *
 * Deve ser executado uma vez por dia (via cron). Para cada parcela pendente/vencida,
 * verifica se o dia de hoje cai em uma das janelas de lembrete e, se ainda não foi
 * enviado um lembrete hoje, dispara o e-mail e registra a data.
 *
 * Janelas (em dias relativos ao vencimento):
 *   - A vencer: 3 e 1 dia antes, e no próprio dia (0)
 *   - Vencida: 1, 3 e 7 dias depois
 */
class LembreteParcelaService
{
    /** Dias antes do vencimento em que um lembrete é enviado */
    private const DIAS_A_VENCER = [3, 1, 0];

    /** Dias após o vencimento em que um lembrete é enviado */
    private const DIAS_VENCIDA = [1, 3, 7];

    protected $parcelaModel;
    protected $resendService;

    public function __construct()
    {
        $this->parcelaModel  = new \App\Models\ContratoParcelaModel();
        $this->resendService = new ResendService();
    }

    /**
     * Processa e envia os lembretes do dia.
     *
     * @return array ['verificadas'=>int, 'enviados'=>int, 'falhas'=>int]
     */
    public function processar(): array
    {
        $hoje = date('Y-m-d');
        $db   = \Config\Database::connect();

        $sql = "SELECT p.id, p.numero_parcela, p.valor, p.data_vencimento, p.status_local,
                       c.codigo AS contrato_codigo, c.asaas_invoice_url,
                       e.nome AS expositor_nome, e.nome_fantasia AS expositor_fantasia,
                       e.email AS expositor_email,
                       ev.nome AS evento_nome
                FROM contrato_parcelas p
                INNER JOIN contratos c  ON c.id = p.contrato_id AND c.deleted_at IS NULL
                INNER JOIN expositores e ON e.id = c.expositor_id
                LEFT  JOIN eventos ev   ON ev.id = c.event_id
                WHERE p.status_local IN ('pendente', 'vencido')
                  AND c.situacao NOT IN ('cancelado', 'banido', 'finalizado', 'pagamento_confirmado')
                  AND e.email IS NOT NULL AND e.email <> ''
                  AND (p.ultimo_lembrete_em IS NULL OR p.ultimo_lembrete_em <> ?)";

        $parcelas = $db->query($sql, [$hoje])->getResult();

        $resultado = ['verificadas' => count($parcelas), 'enviados' => 0, 'falhas' => 0];

        foreach ($parcelas as $parcela) {
            if (!$this->deveLembrar($parcela->data_vencimento, $hoje)) {
                continue;
            }

            $sucesso = $this->enviarLembrete($parcela);

            if ($sucesso) {
                $resultado['enviados']++;
                $this->parcelaModel->update($parcela->id, [
                    'ultimo_lembrete_em' => $hoje,
                    'qtd_lembretes'      => (int) ($this->parcelaModel->find($parcela->id)->qtd_lembretes ?? 0) + 1,
                ]);
            } else {
                $resultado['falhas']++;
            }
        }

        return $resultado;
    }

    /**
     * Decide se hoje é um dia de lembrete para a parcela.
     */
    private function deveLembrar(string $dataVencimento, string $hoje): bool
    {
        $dias = (int) floor((strtotime($dataVencimento) - strtotime($hoje)) / 86400);

        // dias > 0: ainda vai vencer; dias < 0: já venceu
        if ($dias >= 0) {
            return in_array($dias, self::DIAS_A_VENCER, true);
        }

        return in_array(abs($dias), self::DIAS_VENCIDA, true);
    }

    /**
     * Renderiza e envia o e-mail de lembrete. Retorna true em caso de sucesso.
     */
    private function enviarLembrete($parcela): bool
    {
        $nomeExpositor = $parcela->expositor_fantasia ?: $parcela->expositor_nome;
        $vencido = strtotime($parcela->data_vencimento) < strtotime(date('Y-m-d'));

        try {
            $mensagem = view('Contratos/email_lembrete_parcela', [
                'nome_expositor'  => $nomeExpositor,
                'contrato_codigo' => $parcela->contrato_codigo,
                'evento_nome'     => $parcela->evento_nome,
                'numero_parcela'  => $parcela->numero_parcela,
                'valor'           => $parcela->valor,
                'data_vencimento' => $parcela->data_vencimento,
                'invoice_url'     => $parcela->asaas_invoice_url,
                'vencido'         => $vencido,
            ]);

            $assunto = $vencido
                ? 'Parcela em atraso - Contrato ' . $parcela->contrato_codigo
                : 'Lembrete de pagamento - Contrato ' . $parcela->contrato_codigo;

            $this->resendService->enviarEmail($parcela->expositor_email, $assunto, $mensagem);

            return true;
        } catch (\Throwable $e) {
            log_message('error', 'LembreteParcelaService: falha ao enviar lembrete da parcela '
                . $parcela->id . ': ' . $e->getMessage());
            return false;
        }
    }
}
