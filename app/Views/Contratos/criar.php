<?php echo $this->extend('Layout/principal'); ?>


<?php echo $this->section('titulo') ?> <?php echo $titulo; ?> <?php echo $this->endSection() ?>


<?php echo $this->section('estilos') ?>

<link href="<?php echo site_url('recursos/theme/'); ?>plugins/select2/css/select2.min.css" rel="stylesheet" />
<link href="<?php echo site_url('recursos/theme/'); ?>plugins/select2/css/select2-bootstrap4.css" rel="stylesheet" />

<style>
    .select2-container--bootstrap4 .select2-selection--single {
        height: calc(1.5em + 0.75rem + 2px) !important;
    }
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
        line-height: calc(1.5em + 0.75rem) !important;
    }
</style>

<?php echo $this->endSection() ?>



<?php echo $this->section('conteudo') ?>

<!--breadcrumb-->
<div class="page-breadcrumb d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3 text-muted">
        <a href="<?php echo site_url('/contratos'); ?>">Contratos</a>
    </div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="<?php echo site_url('/'); ?>"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item"><a href="<?php echo site_url('/contratos'); ?>">Contratos</a></li>
                <li class="breadcrumb-item active" aria-current="page">Novo</li>
            </ol>
        </nav>
    </div>
    <div class="ms-auto">
        <div class="btn-group">
            <input id="btn-salvar" type="submit" value="Salvar" class="btn btn-primary" form="form">
            <a href="<?php echo site_url("contratos") ?>" class="btn btn-secondary">
                <i class="bx bx-arrow-back me-2"></i>Voltar
            </a>
        </div>
    </div>
</div>
<!--end breadcrumb-->

<div class="row">

    <div class="col-lg-10 mx-auto">

        <div class="card shadow radius-10">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <i class="bx bx-file fs-4 text-primary"></i>
                    </div>
                    <div>
                        <h5 class="card-title mb-0">Novo Contrato</h5>
                        <small class="text-muted">Preencha os dados do contrato</small>
                    </div>
                </div>
            </div>

            <div class="card-body">

                <!-- Exibirá os retornos do backend -->
                <div id="response"></div>

                <?php echo form_open('/', ['id' => 'form'], ['id' => "$contrato->id"]) ?>

                <?php echo $this->include('Contratos/_form'); ?>

                <hr class="my-4">

                <!-- Itens do Contrato -->
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="text-primary mb-0"><i class="bx bx-purchase-tag me-2"></i>Itens do Contrato</h6>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-item">
                        <i class="bx bx-plus me-1"></i>Adicionar item
                    </button>
                </div>
                <small class="text-muted d-block mb-2">Adicione ao menos um item. Os valores do contrato são calculados automaticamente a partir dos itens.</small>

                <div class="table-responsive">
                    <table class="table table-sm align-middle" id="tabela-itens">
                        <thead>
                            <tr>
                                <th style="min-width:160px;">Tipo <span class="text-danger">*</span></th>
                                <th>Descrição</th>
                                <th style="width:90px;">Metragem</th>
                                <th style="width:80px;">Qtd <span class="text-danger">*</span></th>
                                <th style="width:120px;">Valor Unit. <span class="text-danger">*</span></th>
                                <th style="width:120px;">Desconto</th>
                                <th style="width:40px;"></th>
                            </tr>
                        </thead>
                        <tbody id="itens-body"></tbody>
                    </table>
                </div>

                <div class="row justify-content-end mt-2">
                    <div class="col-md-4">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Total dos itens:</span>
                            <strong id="itens-total">R$ 0,00</strong>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Envio automático -->
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="enviar_contrato" name="enviar_contrato" value="1" checked>
                    <label class="form-check-label" for="enviar_contrato">
                        <strong>Enviar o contrato ao expositor para assinatura ao salvar</strong>
                        <small class="d-block text-muted">O expositor receberá, por e-mail, o link para assinar o contrato imediatamente.</small>
                    </label>
                </div>

                <?php echo form_close(); ?>

                <!-- Template de linha de item (clonado via JS) -->
                <template id="tpl-item">
                    <tr class="item-row">
                        <td>
                            <select class="form-select form-select-sm item-tipo" required>
                                <option value="">Selecione</option>
                                <?php foreach (\App\Models\ContratoItemModel::getTiposItem() as $tipo): ?>
                                    <option value="<?php echo esc($tipo); ?>"><?php echo esc($tipo); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="text" class="form-control form-control-sm item-descricao" placeholder="Ex: Stand área VIP"></td>
                        <td><input type="text" class="form-control form-control-sm item-metragem" placeholder="3x3m"></td>
                        <td><input type="number" class="form-control form-control-sm item-quantidade" value="1" min="1"></td>
                        <td><input type="text" class="form-control form-control-sm item-valor money-item" placeholder="0,00"></td>
                        <td><input type="text" class="form-control form-control-sm item-desconto money-item" placeholder="0,00"></td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger btn-remove-item" title="Remover"><i class="bx bx-trash"></i></button>
                        </td>
                    </tr>
                </template>

            </div>

        </div>

    </div>

</div>


<?php echo $this->endSection() ?>




<?php echo $this->section('scripts') ?>


<script src="<?php echo site_url('recursos/vendor/loadingoverlay/loadingoverlay.min.js') ?>"></script>
<script src="<?php echo site_url('recursos/vendor/mask/jquery.mask.min.js') ?>"></script>
<script src="<?php echo site_url('recursos/vendor/mask/app.js') ?>"></script>
<script src="<?php echo site_url('recursos/theme/'); ?>plugins/select2/js/select2.min.js"></script>
<script src="<?php echo site_url('recursos/theme/'); ?>plugins/select2/js/i18n/pt-BR.js"></script>


<script>
$(document).ready(function() {

    // Máscara para valores monetários
    $('.money').mask('#.##0,00', {reverse: true});

    // Select2 para Expositor
    $('select[name="expositor_id"]').select2({
        theme: 'bootstrap4',
        placeholder: 'Pesquise pelo nome ou documento...',
        allowClear: true,
        language: 'pt-BR',
        width: '100%'
    });

    // Select2 para Evento
    $('select[name="event_id"]').select2({
        theme: 'bootstrap4',
        placeholder: 'Pesquise pelo nome do evento...',
        allowClear: true,
        language: 'pt-BR',
        width: '100%'
    });

    // ===== Itens do contrato =====
    function parseMoney(v) {
        if (!v) return 0;
        v = v.toString().replace(/[R$\s.]/g, '').replace(',', '.');
        var n = parseFloat(v);
        return isNaN(n) ? 0 : n;
    }

    function formatMoney(n) {
        return 'R$ ' + (n || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    function recalcTotal() {
        var total = 0;
        $('#itens-body .item-row').each(function() {
            var qtd = parseInt($(this).find('.item-quantidade').val()) || 0;
            var unit = parseMoney($(this).find('.item-valor').val());
            var desc = parseMoney($(this).find('.item-desconto').val());
            total += (qtd * unit) - desc;
        });
        $('#itens-total').text(formatMoney(total));
    }

    function addItemRow() {
        var tpl = document.getElementById('tpl-item').content.cloneNode(true);
        $('#itens-body').append(tpl);
        var $row = $('#itens-body .item-row').last();
        $row.find('.money-item').mask('#.##0,00', {reverse: true});
        recalcTotal();
    }

    $('#btn-add-item').on('click', addItemRow);

    $('#itens-body').on('click', '.btn-remove-item', function() {
        $(this).closest('.item-row').remove();
        recalcTotal();
    });

    $('#itens-body').on('input change', '.item-quantidade, .item-valor, .item-desconto', recalcTotal);

    // Começa com uma linha
    addItemRow();

    // Coleta os itens válidos do formulário
    function coletarItens() {
        var itens = [];
        $('#itens-body .item-row').each(function() {
            var tipo = $(this).find('.item-tipo').val();
            var valor = $(this).find('.item-valor').val();
            if (!tipo && !valor) return; // linha vazia, ignora
            itens.push({
                tipo_item: tipo,
                descricao: $(this).find('.item-descricao').val(),
                metragem: $(this).find('.item-metragem').val(),
                quantidade: $(this).find('.item-quantidade').val() || 1,
                valor_unitario: valor,
                valor_desconto: parseMoney($(this).find('.item-desconto').val())
            });
        });
        return itens;
    }

    $("#form").on('submit', function(e) {

        e.preventDefault();

        var itens = coletarItens();

        if (itens.length === 0) {
            $("#response").html('<div class="alert alert-danger">Adicione ao menos um item ao contrato.</div>');
            $('html, body').animate({scrollTop: $("#response").offset().top - 100}, 300);
            return;
        }

        // Valida campos obrigatórios de cada item
        var itemInvalido = itens.some(function(it) {
            return !it.tipo_item || parseMoney(it.valor_unitario) <= 0;
        });
        if (itemInvalido) {
            $("#response").html('<div class="alert alert-danger">Cada item precisa de um tipo e um valor unitário maior que zero.</div>');
            $('html, body').animate({scrollTop: $("#response").offset().top - 100}, 300);
            return;
        }

        var formData = new FormData(this);
        itens.forEach(function(it, i) {
            Object.keys(it).forEach(function(campo) {
                formData.append('itens[' + i + '][' + campo + ']', it[campo]);
            });
        });

        $.ajax({

            type: 'POST',
            url: '<?php echo site_url('contratos/cadastrar'); ?>',
            data: formData,
            dataType: 'json',
            contentType: false,
            cache: false,
            processData: false,
            beforeSend: function() {

                $("#response").html('');
                $("#btn-salvar").val('Por favor aguarde...');

            },
            success: function(response) {

                $("#btn-salvar").val('Salvar');
                $("#btn-salvar").removeAttr("disabled");

                $('[name=csrf_ordem]').val(response.token);


                if (!response.erro) {

                    if (response.info) {

                        $("#response").html('<div class="alert alert-info">' + response.info + '</div>');

                    } else {

                        window.location.href = "<?php echo site_url("contratos/exibir/"); ?>" + response.id;

                    }

                }

                if (response.erro) {

                    $("#response").html('<div class="alert alert-danger">' + response.erro + '</div>');

                    if (response.erros_model) {

                        $.each(response.erros_model, function(key, value) {

                            $("#response").append(
                                '<ul class="list-unstyled"><li class="text-danger">' +
                                value + '</li></ul>');

                        });

                    }

                }

            },
            error: function() {

                alert('Não foi possível processar a solicitação. Por favor entre em contato com o suporte técnico.');
                $("#btn-salvar").val('Salvar');
                $("#btn-salvar").removeAttr("disabled");

            }

        });

    });


    $("#form").submit(function() {

        $(this).find(":submit").attr('disabled', 'disabled');

    });


});
</script>


<?php echo $this->endSection() ?>

