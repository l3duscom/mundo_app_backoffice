<?php echo $this->extend('Layout/principal'); ?>

<?php echo $this->section('titulo') ?> <?php echo $titulo; ?> <?php echo $this->endSection() ?>

<?php echo $this->section('estilos') ?>
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<?php echo $this->endSection() ?>

<?php echo $this->section('conteudo') ?>

<!--breadcrumb-->
<div class="page-breadcrumb d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3 text-muted">Expositores</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="<?php echo site_url('/'); ?>"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item active" aria-current="page">E-mails em massa</li>
            </ol>
        </nav>
    </div>
</div>
<!--end breadcrumb-->

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow radius-10">
            <div class="card-header">
                <h6 class="mb-0"><i class="bx bx-envelope me-2"></i>Novo envio em massa</h6>
            </div>
            <div class="card-body">
                <div id="response"></div>

                <form id="formEmailMassa">
                    <?php echo csrf_field(); ?>

                    <div class="row">
                        <div class="form-group col-md-6 mb-3">
                            <label class="form-label">Segmento <span class="text-danger">*</span></label>
                            <select name="segmento" id="segmento" class="form-select" required>
                                <option value="">Selecione</option>
                                <?php foreach ($segmentos as $chave => $info): ?>
                                    <option value="<?php echo esc($chave); ?>" data-exige-evento="<?php echo $info['exige_evento'] ? '1' : '0'; ?>">
                                        <?php echo esc($info['label']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group col-md-6 mb-3" id="wrapEvento" style="display:none;">
                            <label class="form-label">Evento <span class="text-danger">*</span></label>
                            <select name="event_id" id="event_id" class="form-select">
                                <option value="">Selecione o evento</option>
                                <?php foreach ($eventos as $ev): ?>
                                    <option value="<?php echo $ev->id; ?>"><?php echo esc($ev->nome); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="alert alert-info py-2" id="previewContagem" style="display:none;">
                        <i class="bx bx-group me-1"></i><span id="contagemTexto"></span>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label">Assunto <span class="text-danger">*</span></label>
                        <input type="text" name="assunto" id="assunto" class="form-control" maxlength="255" required>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label">Conteúdo <span class="text-danger">*</span></label>
                        <textarea name="corpo_html" id="corpo_html"></textarea>
                        <small class="text-muted">Você pode usar <code>{nome}</code> e <code>{nome_fantasia}</code> — serão substituídos pelo nome de cada expositor.</small>
                    </div>

                    <div class="alert alert-light border small">
                        <i class="bx bx-reply me-1"></i>As respostas deste envio irão para <strong>comercial@dreamfest.com.br</strong>.
                    </div>

                    <button type="submit" class="btn btn-primary" id="btnEnviar">
                        <i class="bx bx-send me-1"></i>Enviar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow radius-10">
            <div class="card-header"><h6 class="mb-0"><i class="bx bx-history me-2"></i>Últimas campanhas</h6></div>
            <div class="card-body">
                <?php if (empty($campanhas)): ?>
                    <p class="text-muted mb-0">Nenhuma campanha enviada ainda.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($campanhas as $c): ?>
                        <li class="mb-3 pb-2 border-bottom">
                            <div class="fw-bold"><?php echo esc($c->assunto); ?></div>
                            <small class="text-muted d-block">
                                <?php echo esc($c->segmento); ?>
                                <?php if (!empty($c->evento_nome)): ?> · <?php echo esc($c->evento_nome); ?><?php endif; ?>
                            </small>
                            <small>
                                <span class="badge bg-success"><?php echo (int) $c->enviados; ?> enviados</span>
                                <?php if ((int) $c->falhas > 0): ?>
                                    <span class="badge bg-danger"><?php echo (int) $c->falhas; ?> falhas</span>
                                <?php endif; ?>
                                <span class="text-muted"><?php echo date('d/m/Y H:i', strtotime($c->created_at)); ?></span>
                            </small>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php echo $this->endSection() ?>

<?php echo $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/lang/summernote-pt-BR.min.js"></script>
<script>
$(document).ready(function() {
    var csrfName = '<?php echo csrf_token(); ?>';
    var csrfToken = '<?php echo csrf_hash(); ?>';

    $('#corpo_html').summernote({
        lang: 'pt-BR',
        height: 280,
        placeholder: 'Escreva o conteúdo do e-mail...'
    });

    function exigeEvento() {
        var opt = $('#segmento').find('option:selected');
        return opt.data('exige-evento') == 1;
    }

    function atualizarContagem() {
        var segmento = $('#segmento').val();
        var eventId = $('#event_id').val();
        if (!segmento || (exigeEvento() && !eventId)) {
            $('#previewContagem').hide();
            return;
        }
        $.ajax({
            type: 'POST',
            url: '<?php echo site_url('emails-expositores/contar'); ?>',
            data: { segmento: segmento, event_id: eventId, [csrfName]: csrfToken },
            dataType: 'json',
            success: function(r) {
                if (r.token) csrfToken = r.token;
                $('#contagemTexto').text(r.total + ' destinatário(s) serão atingidos.');
                $('#previewContagem').show();
            }
        });
    }

    $('#segmento').on('change', function() {
        $('#wrapEvento').toggle(exigeEvento());
        if (!exigeEvento()) $('#event_id').val('');
        atualizarContagem();
    });

    $('#event_id').on('change', atualizarContagem);

    $('#formEmailMassa').on('submit', function(e) {
        e.preventDefault();

        if (exigeEvento() && !$('#event_id').val()) {
            $('#response').html('<div class="alert alert-danger">Selecione um evento para este segmento.</div>');
            return;
        }

        if (!confirm('Confirmar o envio deste e-mail em massa?')) return;

        var btn = $('#btnEnviar');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Enviando...');

        var dados = {
            assunto: $('#assunto').val(),
            corpo_html: $('#corpo_html').summernote('code'),
            segmento: $('#segmento').val(),
            event_id: $('#event_id').val(),
            [csrfName]: csrfToken
        };

        $.ajax({
            type: 'POST',
            url: '<?php echo site_url('emails-expositores/enviar'); ?>',
            data: dados,
            dataType: 'json',
            success: function(r) {
                if (r.token) csrfToken = r.token;
                btn.prop('disabled', false).html('<i class="bx bx-send me-1"></i>Enviar');

                if (r.erro) {
                    $('#response').html('<div class="alert alert-danger">' + r.erro + '</div>');
                } else {
                    $('#response').html('<div class="alert alert-success">' + r.sucesso + '</div>');
                    setTimeout(function() { location.reload(); }, 2500);
                }
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="bx bx-send me-1"></i>Enviar');
                $('#response').html('<div class="alert alert-danger">Erro ao processar o envio.</div>');
            }
        });
    });
});
</script>
<?php echo $this->endSection() ?>
