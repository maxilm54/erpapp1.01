-- 053 (tenant): Roles y permisos dinamicos por empresa
-- Los roles de sistema (ADMIN, USUARIO, GERENTE_FINANCIERO, VISITOR) se
-- siembran desde PHP en Rol::asegurarSistema(), porque los permisos por
-- defecto viven en app/config/permisos.php.
-- ADMIN no guarda permisos: Access le da todos de forma implicita.

CREATE TABLE IF NOT EXISTS `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `clave` varchar(50) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `es_sistema` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_clave` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `roles_permisos` (
  `rol_id` int(11) NOT NULL,
  `permiso` varchar(120) NOT NULL,
  PRIMARY KEY (`rol_id`,`permiso`),
  CONSTRAINT `roles_permisos_rol_fk`
    FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
