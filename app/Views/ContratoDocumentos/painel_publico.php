<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($titulo) ?> - <?= esc($contrato->codigo ?? 'Contrato') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f5f5f5; padding: 20px 0; }
        .painel-wrap { max-width: 900px; margin: 0 auto; }
        .header-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; padding: 24px; border-radius: 10px;
        }
    </style>
</head>
<body>

<div class="container painel-wrap">

    <!-- Cabeçalho -->
    <div class="header-info mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <h4 class="mb-1"><i class="bi bi-person-badge me-2"></i><?= esc($expositor->nome_fantasia ?? $expositor->nome ?? 'Expositor') ?></h4>
                <p class="mb-0 opacity-75">
                    Contrato <?= esc($contrato->codigo ?? '#' . $contrato->id) ?>
                    <?php if (!empty($evento->nome)): ?> · <?= esc($evento->nome) ?><?php endif; ?>
                </p>
            </div>
            <div class="text-end">
                <span class="opacity-75 d-block small">Valor do contrato</span>
                <span class="fs-4 fw-bold"><?= $contrato->getValorFinalFormatado() ?></span>
            </div>
        </div>
    </div>

    <!-- CTA de assinatura, quando pendente -->
    <?php if ($documento->status === 'pendente_assinatura'): ?>
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <i class="bi bi-pen me-1"></i>
            <strong>Seu contrato está aguardando assinatura.</strong>
        </div>
        <a href="<?= site_url('contratodocumentos/assinar/' . $documento->hash_assinatura) ?>" class="btn btn-warning">
            Assinar contrato
        </a>
    </div>
    <?php elseif (in_array($documento->status, ['assinado', 'confirmado'])): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle me-1"></i>
        Contrato assinado em <?= $documento->getDataAssinaturaFormatada() ?>.
    </div>
    <?php endif; ?>

    <!-- Resumo financeiro -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body text-center">
                    <small class="text-muted d-block">Total</small>
                    <span class="fs-5 fw-bold"><?= $contrato->getValorFinalFormatado() ?></span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body text-center">
                    <small class="text-muted d-block">Pago</small>
                    <span class="fs-5 fw-bold text-success">R$ <?= number_format($totais['pago'] ?? 0, 2, ',', '.') ?></span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body text-center">
                    <small class="text-muted d-block">Em aberto</small>
                    <span class="fs-5 fw-bold text-danger">R$ <?= number_format($totais['pendente'] ?? 0, 2, ',', '.') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Itens -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white"><h6 class="mb-0"><i class="bi bi-list-ul me-2"></i>Itens do Contrato</h6></div>
        <div class="card-body">
            <?php if (empty($itens)): ?>
                <p class="text-muted mb-0">Nenhum item cadastrado.</p>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Descrição</th>
                            <th class="text-center">Qtd</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($itens as $item): ?>
                        <tr>
                            <td><?= esc($item->tipo_item) ?></td>
                            <td><?= esc($item->descricao ?? '-') ?> <?= esc($item->localizacao ?? '') ?></td>
                            <td class="text-center"><?= esc($item->quantidade) ?></td>
                            <td class="text-end"><?= $item->getValorTotalFormatado() ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Parcelas -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white"><h6 class="mb-0"><i class="bi bi-credit-card me-2"></i>Parcelas</h6></div>
        <div class="card-body">
            <?php if (empty($parcelas)): ?>
                <p class="text-muted mb-0">Ainda não há cobrança gerada para este contrato.</p>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="text-center">#</th>
                            <th class="text-end">Valor</th>
                            <th class="text-center">Vencimento</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($parcelas as $parcela): ?>
                        <tr>
                            <td class="text-center"><?= esc($parcela->numero_parcela) ?></td>
                            <td class="text-end"><?= $parcela->getValorFormatado() ?></td>
                            <td class="text-center"><?= $parcela->getVencimentoFormatado() ?></td>
                            <td class="text-center"><?= $parcela->getBadgeStatus() ?></td>
                            <td class="text-end">
                                <?php if ($parcela->isPaga()): ?>
                                    <?php if (!empty($parcela->comprovante_url)): ?>
                                    <a href="<?= esc($parcela->comprovante_url) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Comprovante</a>
                                    <?php else: ?>
                                    <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                <?php elseif (!empty($contrato->asaas_invoice_url)): ?>
                                    <a href="<?= esc($contrato->asaas_invoice_url) ?>" target="_blank" class="btn btn-sm btn-primary">Pagar</a>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <?php if (empty($parcelas) && !empty($contrato->asaas_invoice_url)): ?>
            <div class="text-center mt-3">
                <a href="<?= esc($contrato->asaas_invoice_url) ?>" target="_blank" class="btn btn-primary">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Acessar cobrança
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <p class="text-center text-muted small">
        Dúvidas? Fale com a gente em
        <a href="mailto:relacionamento@dreamfest.com.br">relacionamento@dreamfest.com.br</a>.
    </p>

</div>

</body>
</html>
