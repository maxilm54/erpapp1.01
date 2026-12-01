-- 011 (master): Auditoria de seguridad
-- Registro centralizado de eventos de autenticacion, MFA, roles, usuarios,
-- tenants, migraciones y respaldos. No guarda passwords, tokens ni secretos.

CREATE TABLE IF NOT EXISTS `audit_log` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `evento` varchar(80) NOT NULL,
  `severidad` enum('info','warning','critical') NOT NULL DEFAULT 'info',
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `detalle` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_fecha` (`created_at`),
  KEY `idx_audit_evento` (`evento`, `created_at`),
  KEY `idx_audit_user` (`user_id`, `created_at`),
  KEY `idx_audit_tenant` (`tenant_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
