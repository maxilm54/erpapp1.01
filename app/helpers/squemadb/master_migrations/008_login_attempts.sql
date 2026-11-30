-- 008 (master): Intentos de login para rate limiting
-- La tabla vive en la master porque el login se valida contra users master.
-- No se usa para auditoria de seguridad completa: solo para frenar fuerza
-- bruta por email + IP en una ventana de 15 minutos.

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `exitoso` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_login_email_ip_fecha` (`email`, `ip`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
