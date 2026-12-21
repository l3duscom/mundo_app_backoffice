-- ============================================================
-- Tabela: email_massa_campanhas
-- Registro das campanhas de e-mail em massa enviadas a expositores.
-- Equivalente à migration 2026-12-21-140000_CreateEmailMassaCampanhasTable.php
-- Importar diretamente no banco de produção.
-- ============================================================

CREATE TABLE IF NOT EXISTS `email_massa_campanhas` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `assunto` VARCHAR(255) NOT NULL COMMENT 'Assunto do e-mail enviado',
  `segmento` VARCHAR(50) NOT NULL COMMENT 'Segmento de destinatários',
  `event_id` INT(11) UNSIGNED NULL COMMENT 'Evento usado no filtro (quando aplicável)',
  `total_destinatarios` INT(11) UNSIGNED NOT NULL DEFAULT 0,
  `enviados` INT(11) UNSIGNED NOT NULL DEFAULT 0,
  `falhas` INT(11) UNSIGNED NOT NULL DEFAULT 0,
  `reply_to` VARCHAR(255) NULL COMMENT 'Endereço de resposta usado no envio',
  `enviado_por` INT(11) UNSIGNED NULL COMMENT 'ID do usuário que disparou a campanha',
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `event_id` (`event_id`),
  KEY `segmento` (`segmento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
