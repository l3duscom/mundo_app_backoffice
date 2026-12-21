-- ============================================================
-- Tabela: contrato_documento_envios
-- Log de envios/reenvios de documentos de contrato ao expositor.
-- Equivalente à migration 2026-12-21-120000_CreateContratoDocumentoEnviosTable.php
-- Importar diretamente no banco de produção (não é necessário rodar php spark migrate).
-- ============================================================

CREATE TABLE IF NOT EXISTS `contrato_documento_envios` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `contrato_id` INT(11) UNSIGNED NOT NULL COMMENT 'ID do contrato',
  `documento_id` INT(11) UNSIGNED NOT NULL COMMENT 'ID do documento enviado',
  `destinatario` VARCHAR(255) NOT NULL COMMENT 'E-mail do destinatário',
  `tipo` ENUM('assinatura','reenvio','confirmacao') NOT NULL DEFAULT 'assinatura' COMMENT 'Tipo do envio',
  `status` ENUM('enviado','falhou') NOT NULL DEFAULT 'enviado' COMMENT 'Resultado do envio',
  `erro` TEXT NULL COMMENT 'Mensagem de erro, quando o envio falha',
  `enviado_por` INT(11) UNSIGNED NULL COMMENT 'ID do usuário que disparou (null = automático)',
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `contrato_id` (`contrato_id`),
  KEY `documento_id` (`documento_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
