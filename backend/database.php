<?php
date_default_timezone_set('America/Bogota');
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=UTF-8');

function respond($success, $tipo, $data, $error)
{
    echo json_encode([
        'success' => $success,
        'tipo' => $tipo,
        'data' => $data,
        'error' => $error
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function createTable($name, $definition, $columns = [], $rows = null)
{
    $existing = doQuery(
        'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
        [$name]
    );

    if (!$existing[0]) {
        throw new RuntimeException('No fue posible verificar la tabla ' . $name . '.');
    }

    $alreadyExists = count($existing[1]) > 0;
    $created = doQuery($definition);

    if (!$created[0]) {
        throw new RuntimeException('No fue posible crear la tabla ' . $name . '.');
    }

    if (!$alreadyExists && $rows !== null) {
        $rowPlaceholder = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';
        $placeholders = implode(', ', array_fill(0, count($rows), $rowPlaceholder));
        $values = [];

        foreach ($rows as $row) {
            $values = array_merge($values, $row);
        }

        $seeded = doQuery(
            'INSERT INTO ' . $name . ' (' . implode(', ', $columns) . ') VALUES ' . $placeholders,
            $values
        );

        if (!$seeded[0]) {
            throw new RuntimeException('No fue posible cargar los datos iniciales de ' . $name . '.');
        }
    }

    return !$alreadyExists;
}

$createdTables = [];

try {
    $tables = [
        [
            'aqlr_etiquetas',
            "CREATE TABLE IF NOT EXISTS aqlr_etiquetas (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(255) NOT NULL,
                alias VARCHAR(255) NOT NULL,
                description VARCHAR(1000) NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_etiquetas_nombre (nombre),
                UNIQUE KEY uq_etiquetas_alias (alias)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            ['nombre', 'alias', 'description'],
            array_map(function ($nombre) {
                return [$nombre, $nombre, null];
            }, [
                'Alquimia', 'Ángeles', 'Alta Magia', 'Astrología', 'Cábala',
                'Cartomancia', 'Chakras', 'Chamanismo', 'Chikung Taichi', 'Cristales',
                'Curación', 'Demonios', 'Egipcio', 'Eneagrama', 'Enteógenos',
                'Espiritismo', 'Geoética', 'Gestalt', 'Glamour', 'Grimorios',
                'Hechizos', 'Hécate', 'Herbolaria', 'Historificación', 'Iniciaciónes',
                'Iniciantes', 'Lectura Café', 'Magia del Caos', 'Manuales', 'Mascotas',
                'Medicina China', 'Meditación', 'Mitología', 'Monoteísmo', 'Numerología',
                'Oníricos', 'Ouija', 'Péndulo', 'Portales', 'Psicología',
                'Quiromancia', 'Rituales', 'Runas', 'Sendero Siniestro', 'Sexología',
                'Sinérgia', 'Sobrenatural', 'Tabaco', 'Talismanes', 'Tarot',
                'Vampirimso', 'Velomancia', 'Wicca', 'Yoga'
            ])
        ],
        [
            'aqlr_asistencias',
            "CREATE TABLE IF NOT EXISTS aqlr_asistencias (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(255) NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_asistencias_nombre (nombre)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            ['nombre'],
            [
                ['Estoy ahí'], ['En camino'], ['Yo iré'], ['Cancelado'],
                ['Me interesa'], ['Nada']
            ]
        ],
        [
            'aqlr_idiomas',
            "CREATE TABLE IF NOT EXISTS aqlr_idiomas (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(255) NOT NULL,
                alias VARCHAR(32) NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_idiomas_nombre (nombre),
                UNIQUE KEY uq_idiomas_alias (alias)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            ['nombre', 'alias'],
            [
                ['Español', 'ES'], ['Inglés', 'EN'], ['Francés', 'FR'],
                ['Portugués', 'PT'], ['Alemán', 'DE'], ['Italiano', 'IT']
            ]
        ],
        [
            'aqlr_paises',
            "CREATE TABLE IF NOT EXISTS aqlr_paises (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(255) NOT NULL,
                alias VARCHAR(32) NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_paises_nombre (nombre),
                UNIQUE KEY uq_paises_alias (alias)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            ['nombre', 'alias'],
            [['Colombia', 'CO']]
        ],
        [
            'aqlr_generos',
            "CREATE TABLE IF NOT EXISTS aqlr_generos (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(255) NOT NULL,
                alias VARCHAR(8) NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_generos_nombre (nombre),
                UNIQUE KEY uq_generos_alias (alias)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            ['nombre', 'alias'],
            [['Mujer', 'F'], ['Hombre', 'M'], ['Otro', 'T']]
        ],
        [
            'aqlr_estados',
            "CREATE TABLE IF NOT EXISTS aqlr_estados (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(255) NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_estados_nombre (nombre)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            ['nombre'],
            [
                ['Miembro'], ['Restringido'], ['Bloqueado'],
                ['Eliminado'], ['Administrador'], ['Master']
            ]
        ],
        [
            'aqlr_autors',
            "CREATE TABLE IF NOT EXISTS aqlr_autors (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(255) NOT NULL,
                nacimiento DATE NULL,
                genero_id INT UNSIGNED NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_autors_nombre (nombre),
                CONSTRAINT fk_autors_generos FOREIGN KEY (genero_id)
                    REFERENCES aqlr_generos (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ],
        [
            'aqlr_usuarios',
            "CREATE TABLE IF NOT EXISTS aqlr_usuarios (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(255) NOT NULL,
                alias VARCHAR(100) NOT NULL,
                nacimiento DATE NOT NULL,
                genero_id INT UNSIGNED NOT NULL,
                pais_id INT UNSIGNED NOT NULL,
                filename VARCHAR(255) NULL,
                zodiaco TINYINT UNSIGNED NOT NULL DEFAULT 0,
                description VARCHAR(1000) NULL,
                link VARCHAR(2048) NULL,
                telefono VARCHAR(40) NULL,
                is_visible TINYINT(1) NOT NULL DEFAULT 1,
                estado_id INT UNSIGNED NOT NULL,
                actividad TIMESTAMP NULL DEFAULT NULL,
                actualiza TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_usuarios_alias (alias),
                UNIQUE KEY uq_usuarios_filename (filename),
                KEY idx_usuarios_estado (estado_id),
                KEY idx_usuarios_actividad (actividad),
                CONSTRAINT fk_usuarios_generos FOREIGN KEY (genero_id)
                    REFERENCES aqlr_generos (id),
                CONSTRAINT fk_usuarios_paises FOREIGN KEY (pais_id)
                    REFERENCES aqlr_paises (id),
                CONSTRAINT fk_usuarios_estados FOREIGN KEY (estado_id)
                    REFERENCES aqlr_estados (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ],
        [
            'aqlr_sesions',
            "CREATE TABLE IF NOT EXISTS aqlr_sesions (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                usuario_id INT UNSIGNED NOT NULL,
                email VARCHAR(254) NOT NULL,
                password VARCHAR(255) NOT NULL,
                pass_recupera VARCHAR(255) NULL,
                token VARCHAR(128) NULL,
                fecha_token TIMESTAMP NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_sesions_usuario (usuario_id),
                UNIQUE KEY uq_sesions_email (email),
                CONSTRAINT fk_sesions_usuarios FOREIGN KEY (usuario_id)
                    REFERENCES aqlr_usuarios (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ],
        [
            'aqlr_libros',
            "CREATE TABLE IF NOT EXISTS aqlr_libros (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                filename VARCHAR(255) NOT NULL,
                usuario_id INT UNSIGNED NOT NULL,
                nombre VARCHAR(255) NOT NULL,
                autor_id INT UNSIGNED NULL,
                idioma_id INT UNSIGNED NULL,
                pais_id INT UNSIGNED NULL,
                publicado DATE NULL,
                description VARCHAR(2000) NULL,
                is_activo TINYINT(1) NOT NULL DEFAULT 1,
                vistas INT UNSIGNED NOT NULL DEFAULT 0,
                downloads INT UNSIGNED NOT NULL DEFAULT 0,
                calificacion FLOAT NOT NULL DEFAULT 0,
                actualiza TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_libros_filename (filename),
                UNIQUE KEY uq_libros_nombre (nombre),
                KEY idx_libros_activo_registro (is_activo, registro, id),
                CONSTRAINT fk_libros_usuarios FOREIGN KEY (usuario_id)
                    REFERENCES aqlr_usuarios (id),
                CONSTRAINT fk_libros_autors FOREIGN KEY (autor_id)
                    REFERENCES aqlr_autors (id),
                CONSTRAINT fk_libros_idiomas FOREIGN KEY (idioma_id)
                    REFERENCES aqlr_idiomas (id),
                CONSTRAINT fk_libros_paises FOREIGN KEY (pais_id)
                    REFERENCES aqlr_paises (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ],
        [
            'aqlr_eventos',
            "CREATE TABLE IF NOT EXISTS aqlr_eventos (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(255) NOT NULL,
                description VARCHAR(2000) NULL,
                cuando DATETIME NOT NULL,
                donde VARCHAR(255) NOT NULL DEFAULT '',
                usuario_id INT UNSIGNED NOT NULL,
                etiqueta_id INT UNSIGNED NULL,
                responsable_id INT UNSIGNED NOT NULL,
                libro_id INT UNSIGNED NULL,
                link VARCHAR(2048) NULL,
                costo INT UNSIGNED NOT NULL DEFAULT 0,
                filename VARCHAR(255) NULL,
                is_solofile TINYINT(1) NOT NULL DEFAULT 0,
                is_activo TINYINT(1) NOT NULL DEFAULT 1,
                aforo INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                UNIQUE KEY uq_eventos_filename (filename),
                KEY idx_eventos_activo_cuando (is_activo, cuando, id),
                CONSTRAINT fk_eventos_creador FOREIGN KEY (usuario_id)
                    REFERENCES aqlr_usuarios (id),
                CONSTRAINT fk_eventos_etiquetas FOREIGN KEY (etiqueta_id)
                    REFERENCES aqlr_etiquetas (id),
                CONSTRAINT fk_eventos_responsable FOREIGN KEY (responsable_id)
                    REFERENCES aqlr_usuarios (id),
                CONSTRAINT fk_eventos_libros FOREIGN KEY (libro_id)
                    REFERENCES aqlr_libros (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ],
        [
            'aqlr_solicitudes',
            "CREATE TABLE IF NOT EXISTS aqlr_solicitudes (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                usuario_id INT UNSIGNED NOT NULL,
                filename VARCHAR(255) NULL,
                comentario VARCHAR(2000) NULL,
                atendedor_id INT UNSIGNED NULL,
                registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_solicitudes_filename (filename),
                KEY idx_solicitudes_vigentes (atendedor_id, registro, id),
                CONSTRAINT fk_solicitudes_usuarios FOREIGN KEY (usuario_id)
                    REFERENCES aqlr_usuarios (id),
                CONSTRAINT fk_solicitudes_atendedores FOREIGN KEY (atendedor_id)
                    REFERENCES aqlr_usuarios (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ],
        [
            'aqlr_etiquetas_libros',
            "CREATE TABLE IF NOT EXISTS aqlr_etiquetas_libros (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                libro_id INT UNSIGNED NOT NULL,
                etiqueta_id INT UNSIGNED NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_etiquetas_libros (libro_id, etiqueta_id),
                KEY idx_etiquetas_libros_etiqueta (etiqueta_id),
                CONSTRAINT fk_etiquetas_libros_libros FOREIGN KEY (libro_id)
                    REFERENCES aqlr_libros (id),
                CONSTRAINT fk_etiquetas_libros_etiquetas FOREIGN KEY (etiqueta_id)
                    REFERENCES aqlr_etiquetas (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ],
        [
            'aqlr_usuarios_libros',
            "CREATE TABLE IF NOT EXISTS aqlr_usuarios_libros (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                libro_id INT UNSIGNED NOT NULL,
                usuario_id INT UNSIGNED NOT NULL,
                calificacion TINYINT UNSIGNED NOT NULL DEFAULT 0,
                comentario VARCHAR(2000) NULL,
                actualiza TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_usuarios_libros (libro_id, usuario_id),
                KEY idx_usuarios_libros_actualiza (actualiza),
                CONSTRAINT fk_usuarios_libros_libros FOREIGN KEY (libro_id)
                    REFERENCES aqlr_libros (id),
                CONSTRAINT fk_usuarios_libros_usuarios FOREIGN KEY (usuario_id)
                    REFERENCES aqlr_usuarios (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ],
        [
            'aqlr_usuarios_eventos',
            "CREATE TABLE IF NOT EXISTS aqlr_usuarios_eventos (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                evento_id INT UNSIGNED NOT NULL,
                usuario_id INT UNSIGNED NOT NULL,
                asistencia_id INT UNSIGNED NOT NULL DEFAULT 6,
                comentario VARCHAR(2000) NULL,
                actualiza TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_usuarios_eventos (evento_id, usuario_id),
                KEY idx_usuarios_eventos_actualiza (actualiza),
                CONSTRAINT fk_usuarios_eventos_eventos FOREIGN KEY (evento_id)
                    REFERENCES aqlr_eventos (id),
                CONSTRAINT fk_usuarios_eventos_usuarios FOREIGN KEY (usuario_id)
                    REFERENCES aqlr_usuarios (id),
                CONSTRAINT fk_usuarios_eventos_asistencias FOREIGN KEY (asistencia_id)
                    REFERENCES aqlr_asistencias (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ],
        [
            'aqlr_auditorias',
            "CREATE TABLE IF NOT EXISTS aqlr_auditorias (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                usuario_id INT UNSIGNED NOT NULL,
                accion VARCHAR(500) NOT NULL,
                registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_auditorias_registro (registro, id),
                KEY idx_auditorias_usuario (usuario_id),
                CONSTRAINT fk_auditorias_usuarios FOREIGN KEY (usuario_id)
                    REFERENCES aqlr_usuarios (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ]
    ];

    foreach ($tables as $table) {
        if (createTable($table[0], $table[1], isset($table[2]) ? $table[2] : [], isset($table[3]) ? $table[3] : null)) {
            $createdTables[] = $table[0];
        }
    }
} catch (RuntimeException $error) {
    error_log('Database initialization failed: ' . $error->getMessage());
    respond(false, 'database_error', null, 'No fue posible completar la creación de la base de datos.');
}

respond(true, 'database_initialized', ['tablas_creadas' => $createdTables], '');
?>