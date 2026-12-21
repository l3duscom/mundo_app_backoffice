-- ============================================================
-- contrato_parcelas: colunas de controle de lembretes de cobrança
-- Equivalente à migration 2026-12-21-130000_AddLembreteToContratoParcelas.php
-- Importar diretamente no banco de produção.
-- ============================================================

ALTER TABLE `contrato_parcelas`
  ADD COLUMN `ultimo_lembrete_em` DATE NULL COMMENT 'Data do último lembrete de cobrança enviado' AFTER `synced_at`,
  ADD COLUMN `qtd_lembretes` INT(11) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Quantidade de lembretes já enviados' AFTER `ultimo_lembrete_em`;
