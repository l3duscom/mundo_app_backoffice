<?php
$valorFmt = 'R$ ' . number_format((float) $valor, 2, ',', '.');
$vencFmt  = date('d/m/Y', strtotime($data_vencimento));
$cor      = $vencido ? '#dc3545' : '#0d6efd';
?>
<div style="font-family: Arial, Helvetica, sans-serif; max-width: 600px; margin: 0 auto; color: #333;">
    <h2 style="color: <?= $cor ?>;">
        <?= $vencido ? 'Parcela em atraso' : 'Lembrete de pagamento' ?>
    </h2>

    <p>Olá, <strong><?= esc($nome_expositor) ?></strong>!</p>

    <?php if ($vencido): ?>
        <p>Identificamos que a parcela abaixo do seu contrato está <strong>em atraso</strong>.
        Pedimos a gentileza de regularizar o pagamento o quanto antes.</p>
    <?php else: ?>
        <p>Este é um lembrete amigável sobre a parcela abaixo do seu contrato, que está
        <strong>próxima do vencimento</strong>.</p>
    <?php endif; ?>

    <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Contrato</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #eee;"><?= esc($contrato_codigo) ?></td>
        </tr>
        <?php if (!empty($evento_nome)): ?>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Evento</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #eee;"><?= esc($evento_nome) ?></td>
        </tr>
        <?php endif; ?>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Parcela</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #eee;"><?= esc($numero_parcela) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Valor</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #eee;"><?= $valorFmt ?></td>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #eee;"><strong>Vencimento</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #eee; color: <?= $cor ?>;"><?= $vencFmt ?></td>
        </tr>
    </table>

    <?php if (!empty($invoice_url)): ?>
    <p style="text-align: center; margin: 30px 0;">
        <a href="<?= esc($invoice_url) ?>" style="background-color: <?= $cor ?>; color: #fff; padding: 12px 28px; text-decoration: none; border-radius: 6px; display: inline-block;">
            Pagar agora
        </a>
    </p>
    <?php endif; ?>

    <p style="font-size: 12px; color: #6b7280;">
        Se o pagamento já foi efetuado, desconsidere este e-mail.<br>
        Em caso de dúvidas, fale com a gente em
        <a href="mailto:relacionamento@dreamfest.com.br">relacionamento@dreamfest.com.br</a>.
    </p>
</div>
