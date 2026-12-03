<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}

require_once __DIR__ . '/../database/conexion.php';

class Receta {
    private PDO $conn;
    private string $nowLima;

    public function __construct() {
        $conexion = new Conexion();
        $this->conn = $conexion->conectar();
        $tz = new DateTimeZone('America/Lima');
        $this->nowLima = (new DateTimeImmutable('now', $tz))->format('Y-m-d H:i:s');
    }

    public function begin(): void
    {
        $this->conn->beginTransaction();
    }

    public function commit(): void
    {
        $this->conn->commit();
    }

    public function rollback(): void
    {
        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }
    }

    public function guardarCabecera(array $data): int
    {
        $this->asegurarColumnaAsignacionReceta();
        $this->asegurarColumnaNombreInternoReceta();
        $this->asegurarColumnaAdicionalesImportadosReceta();
        $this->asegurarColumnasVersionReceta();
        $sql = "INSERT INTO recetas (
                    usuario_id,
                    asignado_usuario_id,
                    nombre,
                    nombre_interno,
                    adicionales_positivos_importados,
                    id_receta_duplicada,
                    version_raiz_id,
                    version_numero,
                    estado,
                    created_at,
                    updated_at,
                    usuario_upd,
                    tipo_cambio
                ) VALUES (
                    :usuario_id,
                    :asignado_usuario_id,
                    :nombre,
                    :nombre_interno,
                    :adicionales_positivos_importados,
                    :id_receta_duplicada,
                    :version_raiz_id,
                    :version_numero,
                    :estado,
                    :created_at,
                    :updated_at,
                    :usuario_upd,
                    :tipo_cambio
                )";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':usuario_id', (int)($data['usuario_id'] ?? 0), PDO::PARAM_INT);
        $asignadoUsuarioId = (int)($data['asignado_usuario_id'] ?? 0);
        if ($asignadoUsuarioId > 0) {
            $stmt->bindValue(':asignado_usuario_id', $asignadoUsuarioId, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':asignado_usuario_id', null, PDO::PARAM_NULL);
        }
        $stmt->bindValue(':nombre', mb_strtoupper(trim((string)($data['nombre'] ?? '')), 'UTF-8'));
        $nombreInterno = trim((string)($data['nombre_interno'] ?? ''));
        $stmt->bindValue(':nombre_interno', $nombreInterno !== '' ? $nombreInterno : null, $nombreInterno !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':adicionales_positivos_importados', !empty($data['adicionales_positivos_importados']) ? 1 : 0, PDO::PARAM_INT);
        $recetaDuplicadaDe = (int)($data['id_receta_duplicada'] ?? 0);
        $versionRaizId = (int)($data['version_raiz_id'] ?? 0);
        $versionNumero = (int)($data['version_numero'] ?? 0);
        $stmt->bindValue(':id_receta_duplicada', $recetaDuplicadaDe > 0 ? $recetaDuplicadaDe : null, $recetaDuplicadaDe > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':version_raiz_id', $versionRaizId > 0 ? $versionRaizId : null, $versionRaizId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':version_numero', $versionNumero > 0 ? $versionNumero : null, $versionNumero > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':estado', (string)($data['estado'] ?? 'Enviada'), PDO::PARAM_STR);
        $stmt->bindValue(':created_at', $this->nowLima);
        $stmt->bindValue(':updated_at', $this->nowLima);

        if (array_key_exists('usuario_upd', $data) && $data['usuario_upd'] !== null) {
            $stmt->bindValue(':usuario_upd', (int)$data['usuario_upd'], PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':usuario_upd', null, PDO::PARAM_NULL);
        }

        $stmt->bindValue(':tipo_cambio', (float)($data['tipo_cambio'] ?? 0));

        $stmt->execute();

        return (int)$this->conn->lastInsertId();
    }

    public function guardarCliente(array $data): bool
    {
        $sql = "INSERT INTO receta_cliente (
                    id_receta,
                    razon_social_empresa,
                    direccion,
                    ruc,
                    nombre_completo,
                    correo,
                    celular,
                    motivo,
                    descripcion,
                    cantidad_items,
                    created_at,
                    updated_at
                ) VALUES (
                    :id_receta,
                    :razon_social_empresa,
                    :direccion,
                    :ruc,
                    :nombre_completo,
                    :correo,
                    :celular,
                    :motivo,
                    :descripcion,
                    :cantidad_items,
                    :created_at,
                    :updated_at
                ) ON DUPLICATE KEY UPDATE
                    razon_social_empresa = VALUES(razon_social_empresa),
                    direccion = VALUES(direccion),
                    ruc = VALUES(ruc),
                    nombre_completo = VALUES(nombre_completo),
                    correo = VALUES(correo),
                    celular = VALUES(celular),
                    motivo = VALUES(motivo),
                    descripcion = IF(:actualizar_datos_receta_desc = 1, VALUES(descripcion), descripcion),
                    cantidad_items = IF(:actualizar_datos_receta_cant = 1, VALUES(cantidad_items), cantidad_items),
                    updated_at = VALUES(updated_at)";

        $stmt = $this->conn->prepare($sql);
        $actualizarDatosReceta = array_key_exists('descripcion', $data) || array_key_exists('cantidad_items', $data);
        $stmt->bindValue(':id_receta', (int)($data['receta_id'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':razon_social_empresa', (string)($data['razon_social_empresa'] ?? ''));
        $stmt->bindValue(':direccion', (string)($data['direccion'] ?? ''));
        $stmt->bindValue(':ruc', (string)($data['ruc'] ?? ''));
        $stmt->bindValue(':nombre_completo', (string)($data['nombre_completo'] ?? ''));
        $stmt->bindValue(':correo', (string)($data['correo'] ?? ''));
        $stmt->bindValue(':celular', (string)($data['celular'] ?? ''));
        $stmt->bindValue(':motivo', (string)($data['motivo'] ?? ''));
        $stmt->bindValue(':descripcion', (string)($data['descripcion'] ?? ''));
        $stmt->bindValue(':cantidad_items', (int)($data['cantidad_items'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':actualizar_datos_receta_desc', $actualizarDatosReceta ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':actualizar_datos_receta_cant', $actualizarDatosReceta ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':created_at', $this->nowLima);
        $stmt->bindValue(':updated_at', $this->nowLima);

        return $stmt->execute();
    }

    public function guardarCondicionesComerciales(array $data): bool
    {
        $sql = "INSERT INTO receta_cliente (
                    id_receta,
                    razon_social_empresa,
                    direccion,
                    ruc,
                    nombre_completo,
                    correo,
                    celular,
                    motivo,
descripcion,
                    cantidad_items,
                    tiempo_entrega,
                    condiciones_pago,
                    vendedor,
                    vendedor_correo,
                    vendedor_telefono,
                    condiciones_economicas_dias,
                    condiciones_economicas_visible,
                    tiempo_entrega_unidad,
                    observaciones,
                    created_at,
                    updated_at
                ) VALUES (
                    :id_receta,
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    '',
                    :descripcion,
                    :cantidad_items,
                    :tiempo_entrega,
                    :condiciones_pago,
                    :vendedor,
                    :vendedor_correo,
                    :vendedor_telefono,
                    :condiciones_economicas_dias,
                    :condiciones_economicas_visible,
                    :tiempo_entrega_unidad,
                    :observaciones,
                    :created_at,
                    :updated_at
                ) ON DUPLICATE KEY UPDATE
                    tiempo_entrega = VALUES(tiempo_entrega),
                    condiciones_pago = VALUES(condiciones_pago),
                    vendedor = VALUES(vendedor),
                    vendedor_correo = VALUES(vendedor_correo),
                    vendedor_telefono = VALUES(vendedor_telefono),
                    descripcion = VALUES(descripcion),
                    cantidad_items = VALUES(cantidad_items),
                    condiciones_economicas_dias = VALUES(condiciones_economicas_dias),
                    condiciones_economicas_visible = VALUES(condiciones_economicas_visible),
                    tiempo_entrega_unidad = VALUES(tiempo_entrega_unidad),
                    observaciones = VALUES(observaciones),
                    updated_at = VALUES(updated_at)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_receta', (int)($data['receta_id'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':tiempo_entrega', (string)($data['tiempo_entrega'] ?? ''));
        $stmt->bindValue(':condiciones_pago', (string)($data['condiciones_pago'] ?? ''));
        $stmt->bindValue(':vendedor', (string)($data['vendedor'] ?? ''));
        $stmt->bindValue(':vendedor_correo', (string)($data['vendedor_correo'] ?? ''));
        $stmt->bindValue(':vendedor_telefono', (string)($data['vendedor_telefono'] ?? ''));
        $stmt->bindValue(':descripcion', (string)($data['descripcion'] ?? ''));
        $stmt->bindValue(':cantidad_items', (int)($data['cantidad_items'] ?? 0), PDO::PARAM_INT);
$stmt->bindValue(':condiciones_economicas_dias', (int)($data['condiciones_economicas_dias'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':condiciones_economicas_visible', (int)($data['condiciones_economicas_visible'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':tiempo_entrega_unidad', (string)($data['tiempo_entrega_unidad'] ?? 'dias'));
        $stmt->bindValue(':observaciones', (string)($data['observaciones'] ?? ''));
        $stmt->bindValue(':created_at', $this->nowLima);
        $stmt->bindValue(':updated_at', $this->nowLima);

        return $stmt->execute();
    }

    public function guardarDetalle(array $data): bool
    {
        $this->asegurarColumnasAdicionalesImportadosRecetaDetalle();
        $sql = "INSERT INTO receta_detalle (
                    receta_id,
                    item_id,
                    categoria,
                    sub_cat_1,
                    sub_cat_2,
                    marca,
                    modelo,
                    nombre,
                    descripcion,
                    uni_medida,
                    precio,
                    precio_manual,
                    moneda,
                    tipo,
                    created_at,
                    cantidad,
                    es_adicional_positivo_importado,
                    compra_detalle_origen_id,
                    receta_origen_id
                ) VALUES (
                    :receta_id,
                    :item_id,
                    :categoria,
                    :sub_cat_1,
                    :sub_cat_2,
                    :marca,
                    :modelo,
                    :nombre,
                    :descripcion,
                    :uni_medida,
                    :precio,
                    :precio_manual,
                    :moneda,
                    :tipo,
                    :created_at,
                    :cantidad,
                    :es_adicional_positivo_importado,
                    :compra_detalle_origen_id,
                    :receta_origen_id
                )";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', (int)($data['receta_id'] ?? 0), PDO::PARAM_INT);
        $itemId = (int)($data['item_id'] ?? 0);
        if ($itemId > 0) {
            $stmt->bindValue(':item_id', $itemId, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':item_id', null, PDO::PARAM_NULL);
        }
        $stmt->bindValue(':categoria', (string)($data['categoria'] ?? ''));
        $stmt->bindValue(':sub_cat_1', (string)($data['sub_cat_1'] ?? ''));
        $stmt->bindValue(':sub_cat_2', (string)($data['sub_cat_2'] ?? ''));
        $stmt->bindValue(':marca', (string)($data['marca'] ?? ''));
        $stmt->bindValue(':modelo', (string)($data['modelo'] ?? ''));
        $stmt->bindValue(':nombre', (string)($data['nombre'] ?? ''));
        $stmt->bindValue(':descripcion', (string)($data['descripcion'] ?? ''));
        $stmt->bindValue(':uni_medida', (string)($data['uni_medida'] ?? ''));
        $stmt->bindValue(':precio', (float)($data['precio'] ?? 0));
        $stmt->bindValue(':precio_manual', !empty($data['precio_manual']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':moneda', (string)($data['moneda'] ?? ''));
        $stmt->bindValue(':tipo', (string)($data['tipo'] ?? ''));
        $stmt->bindValue(':created_at', $this->nowLima);
        $stmt->bindValue(':cantidad', (int)($data['cantidad'] ?? 0), PDO::PARAM_INT);
        $importado = !empty($data['es_adicional_positivo_importado']);
        $stmt->bindValue(':es_adicional_positivo_importado', $importado ? 1 : 0, PDO::PARAM_INT);
        $compraDetalleOrigenId = (int)($data['compra_detalle_origen_id'] ?? 0);
        if ($importado && $compraDetalleOrigenId > 0) {
            $stmt->bindValue(':compra_detalle_origen_id', $compraDetalleOrigenId, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':compra_detalle_origen_id', null, PDO::PARAM_NULL);
        }
        $recetaOrigenId = (int)($data['receta_origen_id'] ?? 0);
        if ($importado && $recetaOrigenId > 0) {
            $stmt->bindValue(':receta_origen_id', $recetaOrigenId, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':receta_origen_id', null, PDO::PARAM_NULL);
        }

        return $stmt->execute();
    }

    public function table_receta(string $fec_ini, string $fec_fin, string $subCat1 = ''): array
    {
        $this->asegurarColumnaAsignacionReceta();
        $this->asegurarColumnaNombreInternoReceta();
        $this->asegurarColumnaAdicionalesImportadosReceta();
        $this->asegurarColumnasVersionReceta();
        $sessionCargo = $_SESSION['session_cargo'] ?? null;
        $sessionId = $_SESSION['session_id'] ?? null;
        $isAdmin = in_array((int)$sessionCargo, [1, 3, 8], true);
        $esIngenieria = (int)$sessionCargo === 6;

        $where = "c.created_at BETWEEN :fec_ini AND DATE_ADD(:fec_fin, INTERVAL 1 DAY)";

        if (!$isAdmin && $esIngenieria) {
            $where = "((c.usuario_id = :usuario_id AND c.created_at BETWEEN :fec_ini AND DATE_ADD(:fec_fin, INTERVAL 1 DAY))
                       OR c.asignado_usuario_id = :asignado_usuario_id)";
        }

        $subCat1 = trim($subCat1);
        if ($subCat1 !== '') {
            $where .= " AND EXISTS (
                SELECT 1
                FROM receta_detalle rfilter
                WHERE rfilter.receta_id = c.id
                  AND rfilter.sub_cat_1 = :sub_cat_1
            )";
        }

        if (!$isAdmin) {
            if ((int)$sessionId <= 0) {
                return [];
            }

            if (!$esIngenieria) {
                $where .= " AND c.usuario_id = :usuario_id";
            }
        }

        $versionLabelSql = $this->etiquetaVersionSql('c');
        $sql = "
            SELECT
                c.id,
                {$versionLabelSql} AS version_label,
                p.usuario,
                asignado.usuario AS usuario_asignado,
                c.nombre,
                c.nombre_interno,
                c.adicionales_positivos_importados,
                rc.ruc AS cliente_ruc,
                rc.razon_social_empresa AS cliente_razon_social_empresa,
                c.estado,
                c.created_at,
                c.updated_at,
                COALESCE(SUM(cd.cantidad), 0) AS total_items,
                GROUP_CONCAT(
                    CONCAT(cd.nombre, ' x ', COALESCE(cd.cantidad, 0))
                    ORDER BY cd.nombre
                    SEPARATOR ' | '
                ) AS items
            FROM recetas c
            LEFT JOIN receta_detalle cd ON cd.receta_id = c.id
            LEFT JOIN personal p ON p.IDPERSONAL = c.usuario_id
            LEFT JOIN personal asignado ON asignado.IDPERSONAL = c.asignado_usuario_id
            LEFT JOIN receta_cliente rc ON rc.id_receta = c.id
            WHERE $where
            GROUP BY
                c.id, c.id_receta_duplicada, c.version_raiz_id, c.version_numero,
                p.usuario, asignado.usuario,
                c.nombre, c.nombre_interno, c.adicionales_positivos_importados,
                rc.ruc, rc.razon_social_empresa, c.estado, c.created_at, c.updated_at
            ORDER BY c.id DESC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':fec_ini', $fec_ini);
        $stmt->bindValue(':fec_fin', $fec_fin);

        if (!$isAdmin) {
            $stmt->bindValue(':usuario_id', (int)$sessionId, PDO::PARAM_INT);
            if ($esIngenieria) {
                $stmt->bindValue(':asignado_usuario_id', (int)$sessionId, PDO::PARAM_INT);
            }
        }
        if ($subCat1 !== '') {
            $stmt->bindValue(':sub_cat_1', $subCat1);
        }
        
        //echo $sql;
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            return [];
        }

        return $rows;
    }

    public function subCategoriasFiltro(string $modulo): array
    {
        [$tablaDetalle, $tablaMaestra] = match ($modulo) {
            'receta' => ['receta_detalle', 'recetas'],
            'ingenieria' => ['detalle_ingenieria', 'recetas_ingenieria'],
            default => throw new InvalidArgumentException('Módulo no válido para cargar subcategorías')
        };

        $sql = "SELECT DISTINCT TRIM(d.sub_cat_1) AS sub_cat_1
                FROM $tablaDetalle d
                INNER JOIN $tablaMaestra m ON m.id = d.receta_id
                WHERE d.sub_cat_1 IS NOT NULL
                  AND TRIM(d.sub_cat_1) <> ''
                ORDER BY TRIM(d.sub_cat_1) ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return array_values(array_filter(array_map(
            static fn($row) => trim((string)($row['sub_cat_1'] ?? '')),
            $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []
        )));
    }

    public function tableIngenieria(string $fec_ini, string $fec_fin, string $subCat1 = ''): array
    {
        $subCat1 = trim($subCat1);
        $filtroSubCat1 = '';
        if ($subCat1 !== '') {
            $filtroSubCat1 = " AND EXISTS (
                SELECT 1
                FROM detalle_ingenieria ifilter
                WHERE ifilter.receta_id = c.id
                  AND ifilter.sub_cat_1 = :sub_cat_1
            )";
        }

        $sql = "
            SELECT
                c.id,
                c.id_receta_duplicada,
                p.usuario,
                p2.usuario AS usuario_aprobador,
                c.nombre,
                rc.ruc AS cliente_ruc,
                rc.razon_social_empresa AS cliente_razon_social_empresa,
                c.estado,
                c.created_at,
                c.updated_at,
                COALESCE(SUM(cd.cantidad), 0) AS total_items,
                GROUP_CONCAT(
                    CONCAT(cd.nombre, ' x ', COALESCE(cd.cantidad, 0))
                    ORDER BY cd.nombre
                    SEPARATOR ' | '
                ) AS items
            FROM recetas_ingenieria c
            LEFT JOIN detalle_ingenieria cd ON cd.receta_id = c.id
            LEFT JOIN personal p ON p.IDPERSONAL = c.usuario_id
            LEFT JOIN personal p2 ON p2.IDPERSONAL = c.usuario_upd
            LEFT JOIN receta_cliente rc ON rc.id_receta = c.id_receta_duplicada
            WHERE c.created_at BETWEEN :fec_ini AND DATE_ADD(:fec_fin, INTERVAL 1 DAY)
            $filtroSubCat1
            GROUP BY
                c.id,
                c.id_receta_duplicada,
                p.usuario,
                p2.usuario,
                c.nombre,
                rc.ruc,
                rc.razon_social_empresa,
                c.estado,
                c.created_at,
                c.updated_at
            ORDER BY c.id DESC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':fec_ini', $fec_ini);
        $stmt->bindValue(':fec_fin', $fec_fin);
        if ($subCat1 !== '') {
            $stmt->bindValue(':sub_cat_1', $subCat1);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function obtenerIngenieriaPorHash(string $hash): ?array
    {
        $sql = "SELECT c.*,
                       p.usuario,
                       p2.usuario AS usuario_aprobador,
                       rc.razon_social_empresa AS cliente_razon_social_empresa,
                       rc.direccion AS cliente_direccion,
                       rc.ruc AS cliente_ruc,
                        rc.nombre_completo AS cliente_nombre_completo,
                        rc.correo AS cliente_correo,
                        rc.celular AS cliente_celular,
                        rc.motivo AS cliente_motivo,
                        rc.descripcion AS cliente_descripcion,
                        rc.cantidad_items AS cliente_cantidad_items,
rc.tiempo_entrega AS cliente_tiempo_entrega,
                         rc.condiciones_pago AS cliente_condiciones_pago,
                          rc.vendedor AS cliente_vendedor,
                          rc.vendedor_correo AS cliente_vendedor_correo,
                          rc.vendedor_telefono AS cliente_vendedor_telefono,
                           rc.condiciones_economicas_dias AS cliente_condiciones_economicas_dias,
                           rc.condiciones_economicas_visible AS cliente_condiciones_economicas_visible,
                           rc.tiempo_entrega_unidad AS cliente_tiempo_entrega_unidad,
                           rc.observaciones AS cliente_observaciones
                FROM recetas_ingenieria c
                LEFT JOIN personal p ON p.IDPERSONAL = c.usuario_id
                LEFT JOIN personal p2 ON p2.IDPERSONAL = c.usuario_upd
                LEFT JOIN receta_cliente rc ON rc.id_receta = c.id_receta_duplicada
                WHERE MD5(c.id) = :hash
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':hash', $hash);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function obtenerDetalleIngenieriaPorHash(string $hash): array
    {
        $this->asegurarColumnasAdicionalesIngenieria();

        $sql = "SELECT d.*, o.icon AS sub_cat_1_icon
                FROM detalle_ingenieria d
                INNER JOIN recetas_ingenieria r ON r.id = d.receta_id
                LEFT JOIN vw_receta_items_orden o
                    ON o.tipo COLLATE utf8mb4_unicode_ci = d.tipo COLLATE utf8mb4_unicode_ci
                   AND o.sub_cat_1 COLLATE utf8mb4_unicode_ci = d.sub_cat_1 COLLATE utf8mb4_unicode_ci
                WHERE MD5(r.id) = :hash
                ORDER BY d.tipo ASC, COALESCE(o.orden, 9999) ASC, d.sub_cat_1 ASC, d.sub_cat_2 ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':hash', $hash);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function prepararTablasComprasIngenieria(): void
    {
        $this->asegurarEstadoValidadoIngenieria();
        $this->crearTablaCompras();
        $this->crearTablaHistorialIngenieria();
        $this->asegurarColumnasAdicionalesIngenieria();
        $this->asegurarColumnasAdicionalesCompras();
        $this->asegurarColumna('receta_compras', 'asignado_usuario_id', "ALTER TABLE receta_compras ADD COLUMN asignado_usuario_id INT NULL DEFAULT NULL AFTER usuario_id");
        $this->asegurarColumna('header_notifications', 'destinatario_id', "ALTER TABLE header_notifications ADD COLUMN destinatario_id INT NULL DEFAULT NULL AFTER usuario_id");
    }

    public function prevalidarIngenieria(int $ingenieriaId, int $usuarioId): void
    {
        $stmt = $this->conn->prepare("SELECT * FROM recetas_ingenieria WHERE id = :id FOR UPDATE");
        $stmt->bindValue(':id', $ingenieriaId, PDO::PARAM_INT);
        $stmt->execute();
        $ingenieria = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ingenieria) throw new RuntimeException('Ingeniería no encontrada');
        if (trim((string)($ingenieria['estado'] ?? '')) !== 'GANADO') {
            throw new RuntimeException('Solo se puede prevalidar una ingeniería en estado GANADO');
        }

        $stmtEstado = $this->conn->prepare("UPDATE recetas_ingenieria
                                            SET estado = 'GANADO - PREVALIDACION', updated_at = :updated_at, usuario_upd = :usuario_upd
                                            WHERE id = :id AND estado = 'GANADO'");
        $stmtEstado->bindValue(':updated_at', $this->nowLima);
        $stmtEstado->bindValue(':usuario_upd', $usuarioId, PDO::PARAM_INT);
        $stmtEstado->bindValue(':id', $ingenieriaId, PDO::PARAM_INT);
        $stmtEstado->execute();
        if ($stmtEstado->rowCount() !== 1) throw new RuntimeException('La ingeniería cambió de estado. Actualiza la página.');

        $this->registrarHistorialIngenieria(
            $ingenieriaId,
            'prevalidar_ingenieria',
            null,
            null,
            ['estado' => 'GANADO'],
            ['estado' => 'GANADO - PREVALIDACION'],
            $usuarioId
        );
        $supervisores = $this->usuariosActivosPorCargo([1, 3]);
        $this->notificarUsuariosIngenieria(
            $supervisores,
            'ingenieria_prevalidacion',
            'Ingeniería lista para validar',
            'La ingeniería #' . $ingenieriaId . ' fue prevalidada y requiere revisión.',
            ['ingenieria_id' => $ingenieriaId, 'ingenieria_hash' => md5((string)$ingenieriaId)]
        );
    }

    public function aprobarIngenieriaParaCompras(int $ingenieriaId, int $usuarioId, int $compradorId): int
    {
        $this->asegurarEstadoValidadoIngenieria();
        if (!$this->esUsuarioComprasActivo($compradorId)) {
            throw new RuntimeException('Selecciona un usuario activo del área de Compras');
        }

        $stmtHistorial = $this->conn->prepare("SELECT COUNT(*) FROM ingenieria_historial WHERE ingenieria_id = :ingenieria_id");
        $stmtHistorial->bindValue(':ingenieria_id', $ingenieriaId, PDO::PARAM_INT);
        $stmtHistorial->execute();

        if ((int)$stmtHistorial->fetchColumn() <= 0) {
            throw new RuntimeException('No se puede validar ingeniería porque no tiene historial registrado');
        }

        $stmtIngenieria = $this->conn->prepare("SELECT * FROM recetas_ingenieria WHERE id = :id FOR UPDATE");
        $stmtIngenieria->bindValue(':id', $ingenieriaId, PDO::PARAM_INT);
        $stmtIngenieria->execute();
        $ingenieria = $stmtIngenieria->fetch(PDO::FETCH_ASSOC);

        if (!$ingenieria) {
            throw new RuntimeException('Ingeniería no encontrada');
        }

        if (trim((string)($ingenieria['estado'] ?? '')) !== 'GANADO - PREVALIDACION') {
            throw new RuntimeException('La ingeniería debe estar prevalidada antes de enviarse a Compras');
        }
        if (!$this->ingenieriaTieneDetalleBase($ingenieriaId)) {
            throw new RuntimeException('La ingeniería debe conservar al menos un item normal antes de enviarse a Compras');
        }

        $stmtCompra = $this->conn->prepare("SELECT id FROM receta_compras WHERE ingenieria_id = :ingenieria_id LIMIT 1");
        $stmtCompra->bindValue(':ingenieria_id', $ingenieriaId, PDO::PARAM_INT);
        $stmtCompra->execute();
        $compraId = (int)($stmtCompra->fetchColumn() ?: 0);

        if ($compraId > 0) throw new RuntimeException('Esta ingeniería ya fue enviada a Compras');

        $stmtEstado = $this->conn->prepare("UPDATE recetas_ingenieria
                                            SET estado = 'PREVALIDACION - VALIDADO', updated_at = :updated_at, usuario_upd = :usuario_upd
                                            WHERE id = :id AND estado = 'GANADO - PREVALIDACION'");
        $stmtEstado->bindValue(':updated_at', $this->nowLima);
        $stmtEstado->bindValue(':usuario_upd', $usuarioId, PDO::PARAM_INT);
        $stmtEstado->bindValue(':id', $ingenieriaId, PDO::PARAM_INT);
        $stmtEstado->execute();
        if ($stmtEstado->rowCount() !== 1) throw new RuntimeException('La ingeniería cambió de estado. Actualiza la página.');

        $sqlCabecera = "INSERT INTO receta_compras (
                            ingenieria_id,
                            id_receta_duplicada,
                            usuario_id,
                            asignado_usuario_id,
                            estado,
                            created_at,
                            updated_at,
                            usuario_upd,
                            tipo_cambio,
                            nombre,
                            observacion
                        ) SELECT
                            id,
                            id_receta_duplicada,
                            usuario_id,
                            :asignado_usuario_id,
                            'Pendiente',
                            :created_at,
                            :updated_at,
                            :usuario_upd,
                            tipo_cambio,
                            nombre,
                            observacion
                        FROM recetas_ingenieria
                        WHERE id = :ingenieria_id";
        $stmtCabecera = $this->conn->prepare($sqlCabecera);
        $stmtCabecera->bindValue(':created_at', $this->nowLima);
        $stmtCabecera->bindValue(':updated_at', $this->nowLima);
        $stmtCabecera->bindValue(':usuario_upd', $usuarioId, PDO::PARAM_INT);
        $stmtCabecera->bindValue(':asignado_usuario_id', $compradorId, PDO::PARAM_INT);
        $stmtCabecera->bindValue(':ingenieria_id', $ingenieriaId, PDO::PARAM_INT);
        $stmtCabecera->execute();

        $compraId = (int)$this->conn->lastInsertId();
        if ($compraId <= 0) {
            throw new RuntimeException('No se pudo crear la receta de compras');
        }

        $sqlDetalle = "INSERT INTO detalle_compras (
                           compra_id,
                           ingenieria_detalle_id,
                           item_id,
                           categoria,
                           sub_cat_1,
                           sub_cat_2,
                           marca,
                           modelo,
                           nombre,
                           descripcion,
                           uni_medida,
                           precio,
                           moneda,
                           tipo,
                           created_at,
                           cantidad,
                           es_adicional,
                           adicional_signo
                       ) SELECT
                           :compra_id,
                           id,
                           item_id,
                           categoria,
                           sub_cat_1,
                           sub_cat_2,
                           marca,
                           modelo,
                           nombre,
                           descripcion,
                           uni_medida,
                           precio,
                           moneda,
                           tipo,
                           :created_at,
                           cantidad,
                           COALESCE(es_adicional, 0),
                           adicional_signo
                       FROM detalle_ingenieria
                       WHERE receta_id = :ingenieria_id";
        $stmtDetalle = $this->conn->prepare($sqlDetalle);
        $stmtDetalle->bindValue(':compra_id', $compraId, PDO::PARAM_INT);
        $stmtDetalle->bindValue(':created_at', $this->nowLima);
        $stmtDetalle->bindValue(':ingenieria_id', $ingenieriaId, PDO::PARAM_INT);
        $stmtDetalle->execute();

        $this->registrarHistorialIngenieria(
            $ingenieriaId,
            'validar_ingenieria',
            null,
            null,
            ['estado' => 'GANADO - PREVALIDACION'],
            ['estado' => 'PREVALIDACION - VALIDADO', 'compra_id' => $compraId, 'asignado_usuario_id' => $compradorId],
            $usuarioId
        );
        $stmtIngeniero = $this->conn->prepare("SELECT r.asignado_usuario_id, p.CARGO AS cargo_asignado
                                               FROM recetas_ingenieria i
                                               INNER JOIN recetas r ON r.id = i.id_receta_duplicada
                                               LEFT JOIN personal p ON p.IDPERSONAL = r.asignado_usuario_id
                                               WHERE i.id = :id LIMIT 1");
        $stmtIngeniero->bindValue(':id', $ingenieriaId, PDO::PARAM_INT);
        $stmtIngeniero->execute();
        $asignacionIngenieria = $stmtIngeniero->fetch(PDO::FETCH_ASSOC) ?: [];
        $ingenieroId = (int)($asignacionIngenieria['asignado_usuario_id'] ?? 0);
        $ingenieros = [(int)($ingenieria['usuario_upd'] ?? 0)];
        if ($ingenieroId > 0 && (int)($asignacionIngenieria['cargo_asignado'] ?? 0) === 6) {
            $ingenieros[] = $ingenieroId;
        } else {
            $ingenieros = array_merge($ingenieros, $this->usuariosActivosPorCargo([6]));
        }
        $this->notificarUsuariosIngenieria(
            $ingenieros,
            'ingenieria_validada',
            'Ingeniería validada',
            'La ingeniería #' . $ingenieriaId . ' fue validada y enviada a Compras.',
            ['ingenieria_id' => $ingenieriaId, 'ingenieria_hash' => md5((string)$ingenieriaId), 'compra_id' => $compraId, 'compra_hash' => md5((string)$compraId)]
        );
        $this->notificarUsuariosIngenieria(
            [$compradorId],
            'compra_asignada',
            'Nueva compra asignada',
            'La compra #' . $compraId . ' fue asignada para su gestión.',
            ['ingenieria_id' => $ingenieriaId, 'ingenieria_hash' => md5((string)$ingenieriaId), 'compra_id' => $compraId, 'compra_hash' => md5((string)$compraId)]
        );

        return $compraId;
    }

    public function actualizarNombreIngenieria(string $hash, string $nombre): bool
    {
        $sql = "UPDATE recetas_ingenieria
                SET nombre = :nombre, updated_at = :updated_at
                WHERE MD5(id) = :hash";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':nombre', $nombre);
        $stmt->bindValue(':updated_at', $this->nowLima);
        $stmt->bindValue(':hash', $hash);
        return $stmt->execute();
    }

    public function actualizarTipoCambioIngenieria(string $hash, float $tipoCambio): bool
    {
        $sql = "UPDATE recetas_ingenieria
                SET tipo_cambio = :tipo_cambio, updated_at = :updated_at
                WHERE MD5(id) = :hash";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':tipo_cambio', $tipoCambio);
        $stmt->bindValue(':updated_at', $this->nowLima);
        $stmt->bindValue(':hash', $hash);
        return $stmt->execute();
    }

    public function agregarDetalleIngenieriaDesdeItem(string $hash, int $itemId, int $cantidad = 1, bool $esAdicional = false, string $adicionalSigno = 'positivo'): bool
    {
        $this->asegurarColumnasAdicionalesIngenieria();

        $adicionalSigno = $adicionalSigno === 'negativo' ? 'negativo' : 'positivo';
        $sql = "INSERT INTO detalle_ingenieria (
                    receta_id,
                    item_id,
                    categoria,
                    sub_cat_1,
                    sub_cat_2,
                    marca,
                    modelo,
                    nombre,
                    descripcion,
                    uni_medida,
                    precio,
                    moneda,
                    tipo,
                    created_at,
                    cantidad,
                    es_adicional,
                    adicional_signo
                ) SELECT
                    r.id,
                    i.id,
                    i.categoria,
                    i.sub_cat_1,
                    i.sub_cat_2,
                    i.marca,
                    i.modelo,
                    i.nombre,
                    i.descripcion,
                    i.uni_medida,
                    i.precio,
                    i.moneda,
                    i.tipo,
                    :created_at,
                    :cantidad,
                    :es_adicional,
                    :adicional_signo
                FROM recetas_ingenieria r
                INNER JOIN receta_items i ON i.id = :item_id
                WHERE MD5(r.id) = :hash
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':created_at', $this->nowLima);
        $stmt->bindValue(':cantidad', min(5000, max(1, $cantidad)), PDO::PARAM_INT);
        $stmt->bindValue(':es_adicional', $esAdicional ? 1 : 0, PDO::PARAM_INT);
        if ($esAdicional) {
            $stmt->bindValue(':adicional_signo', $adicionalSigno);
        } else {
            $stmt->bindValue(':adicional_signo', null, PDO::PARAM_NULL);
        }
        $stmt->bindValue(':item_id', $itemId, PDO::PARAM_INT);
        $stmt->bindValue(':hash', $hash);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function obtenerPrecioItemReceta(int $itemId): float
    {
        $stmt = $this->conn->prepare("SELECT COALESCE(precio, 0) FROM receta_items WHERE id = :item_id LIMIT 1");
        $stmt->bindValue(':item_id', $itemId, PDO::PARAM_INT);
        $stmt->execute();
        return (float)($stmt->fetchColumn() ?: 0);
    }

    public function eliminarDetalleIngenieria(string $hash, int $detalleId): bool
    {
        $sql = "DELETE d
                FROM detalle_ingenieria d
                INNER JOIN recetas_ingenieria r ON r.id = d.receta_id
                WHERE MD5(r.id) = :hash
                  AND d.id = :detalle_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':hash', $hash);
        $stmt->bindValue(':detalle_id', $detalleId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function actualizarCantidadDetalleIngenieria(string $hash, int $detalleId, int $cantidad): bool
    {
        $sql = "UPDATE detalle_ingenieria d
                INNER JOIN recetas_ingenieria r ON r.id = d.receta_id
                SET d.cantidad = :cantidad
                WHERE MD5(r.id) = :hash
                  AND d.id = :detalle_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':cantidad', min(5000, max(1, $cantidad)), PDO::PARAM_INT);
        $stmt->bindValue(':hash', $hash);
        $stmt->bindValue(':detalle_id', $detalleId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function totalIngenieriaDolaresPorHash(string $hash): float
    {
        $this->asegurarColumnasAdicionalesIngenieria();

        $sql = "SELECT ROUND(COALESCE(SUM(
                    CASE
                        WHEN UPPER(COALESCE(d.moneda, '')) = 'DOLLAR' THEN COALESCE(d.precio, 0) * COALESCE(d.cantidad, 0)
                        ELSE (COALESCE(d.precio, 0) * COALESCE(d.cantidad, 0)) / NULLIF(COALESCE(r.tipo_cambio, 0), 0)
                    END
                ), 0), 2) AS total
                FROM detalle_ingenieria d
                INNER JOIN recetas_ingenieria r ON r.id = d.receta_id
                WHERE MD5(r.id) = :hash
                  AND COALESCE(d.es_adicional, 0) = 0";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':hash', $hash);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return (float)($row['total'] ?? 0);
    }

    public function totalRecetaOrigenDolares(int $recetaId): float
    {
        $sql = "SELECT ROUND(COALESCE(SUM(
                    CASE
                        WHEN UPPER(COALESCE(d.moneda, '')) = 'DOLLAR' THEN COALESCE(d.precio, 0) * COALESCE(d.cantidad, 0)
                        ELSE (COALESCE(d.precio, 0) * COALESCE(d.cantidad, 0)) / NULLIF(COALESCE(r.tipo_cambio, 0), 0)
                    END
                ), 0), 2) AS total
                FROM receta_detalle d
                INNER JOIN recetas r ON r.id = d.receta_id
                WHERE r.id = :receta_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return (float)($row['total'] ?? 0);
    }

    public function registrarHistorialIngenieria(int $ingenieriaId, string $accion, ?int $detalleId, ?int $itemId, array $antes, array $despues, int $usuarioId): bool
    {
        $tablaExiste = (int)$this->conn->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'ingenieria_historial'")->fetchColumn() > 0;
        if (!$tablaExiste) {
            $this->crearTablaHistorialIngenieria();
        }

        $sql = "INSERT INTO ingenieria_historial (
                    ingenieria_id,
                    detalle_id,
                    item_id,
                    accion,
                    antes_json,
                    despues_json,
                    usuario_id,
                    created_at
                ) VALUES (
                    :ingenieria_id,
                    :detalle_id,
                    :item_id,
                    :accion,
                    :antes_json,
                    :despues_json,
                    :usuario_id,
                    :created_at
                )";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':ingenieria_id', $ingenieriaId, PDO::PARAM_INT);
        if ($detalleId !== null) {
            $stmt->bindValue(':detalle_id', $detalleId, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':detalle_id', null, PDO::PARAM_NULL);
        }
        if ($itemId !== null) {
            $stmt->bindValue(':item_id', $itemId, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':item_id', null, PDO::PARAM_NULL);
        }
        $stmt->bindValue(':accion', $accion);
        $stmt->bindValue(':antes_json', json_encode($antes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $stmt->bindValue(':despues_json', json_encode($despues, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(':created_at', $this->nowLima);
        return $stmt->execute();
    }

    private function crearTablaHistorialIngenieria(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS ingenieria_historial (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    ingenieria_id BIGINT UNSIGNED NOT NULL,
                    detalle_id INT NULL DEFAULT NULL,
                    item_id INT NULL DEFAULT NULL,
                    accion VARCHAR(40) NOT NULL,
                    antes_json JSON NULL,
                    despues_json JSON NULL,
                    usuario_id INT NULL DEFAULT NULL,
                    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY idx_ingenieria_historial_ingenieria (ingenieria_id),
                    KEY idx_ingenieria_historial_accion (accion)
                )";
        $this->conn->exec($sql);
    }

    private function crearTablaCompras(): void
    {
        $sqlCabecera = "CREATE TABLE IF NOT EXISTS receta_compras (
                            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                            ingenieria_id BIGINT UNSIGNED NOT NULL,
                            id_receta_duplicada INT NULL DEFAULT NULL,
                            usuario_id BIGINT UNSIGNED NOT NULL,
                            asignado_usuario_id INT NULL DEFAULT NULL,
                            estado ENUM('Pendiente','Cerrado','Aprobada','Anulada') NULL DEFAULT 'Pendiente',
                            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            usuario_upd INT NULL DEFAULT NULL,
                            tipo_cambio DECIMAL(7,3) NULL DEFAULT NULL,
                            nombre VARCHAR(100) NULL DEFAULT NULL,
                            observacion VARCHAR(300) NOT NULL DEFAULT '',
                            PRIMARY KEY (id),
                            UNIQUE KEY uq_receta_compras_ingenieria (ingenieria_id),
                            KEY idx_receta_compras_origen (id_receta_duplicada),
                            KEY idx_receta_compras_asignado (asignado_usuario_id),
                            KEY idx_receta_compras_estado (estado)
                        )";
        $this->conn->exec($sqlCabecera);
        $this->asegurarColumna('receta_compras', 'asignado_usuario_id', "ALTER TABLE receta_compras ADD COLUMN asignado_usuario_id INT NULL DEFAULT NULL AFTER usuario_id");
        $stmtIndiceAsignacion = $this->conn->query("SHOW INDEX FROM receta_compras WHERE Key_name = 'idx_receta_compras_asignado'");
        if (!$stmtIndiceAsignacion->fetch(PDO::FETCH_ASSOC)) {
            $this->conn->exec("ALTER TABLE receta_compras ADD KEY idx_receta_compras_asignado (asignado_usuario_id)");
        }
        $this->asegurarEstadoCerradoCompras();

        $sqlDetalle = "CREATE TABLE IF NOT EXISTS detalle_compras (
                           id INT NOT NULL AUTO_INCREMENT,
                           compra_id BIGINT UNSIGNED NOT NULL,
                           ingenieria_detalle_id INT NULL DEFAULT NULL,
                           item_id INT NULL DEFAULT NULL,
                           categoria VARCHAR(255) NULL DEFAULT NULL,
                           sub_cat_1 VARCHAR(255) NULL DEFAULT NULL,
                           sub_cat_2 VARCHAR(255) NULL DEFAULT NULL,
                           marca VARCHAR(255) NULL DEFAULT NULL,
                           modelo VARCHAR(255) NULL DEFAULT NULL,
                           nombre VARCHAR(255) NULL DEFAULT NULL,
                           descripcion VARCHAR(500) NULL DEFAULT NULL,
                           uni_medida VARCHAR(50) NULL DEFAULT NULL,
                           precio DECIMAL(15,2) NULL DEFAULT NULL,
                           moneda VARCHAR(20) NULL DEFAULT NULL,
                           tipo VARCHAR(50) NULL DEFAULT NULL,
                           created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                            cantidad INT NULL DEFAULT NULL,
                            es_adicional TINYINT(1) NOT NULL DEFAULT 0,
                            adicional_signo ENUM('positivo','negativo') NULL DEFAULT NULL,
                            origen_abastecimiento ENUM('Stock','Compras') NULL DEFAULT NULL,
                            PRIMARY KEY (id),
                           KEY idx_detalle_compras_compra (compra_id),
                           KEY idx_detalle_compras_item (item_id)
                       )";
        $this->conn->exec($sqlDetalle);
    }

    private function asegurarColumnasAdicionalesIngenieria(): void
    {
        $this->asegurarColumna('detalle_ingenieria', 'es_adicional', "ALTER TABLE detalle_ingenieria ADD COLUMN es_adicional TINYINT(1) NOT NULL DEFAULT 0 AFTER cantidad");
        $this->asegurarColumna('detalle_ingenieria', 'adicional_signo', "ALTER TABLE detalle_ingenieria ADD COLUMN adicional_signo ENUM('positivo','negativo') NULL DEFAULT NULL AFTER es_adicional");
    }

    private function asegurarColumnasAdicionalesCompras(): void
    {
        $this->asegurarColumna('detalle_compras', 'es_adicional', "ALTER TABLE detalle_compras ADD COLUMN es_adicional TINYINT(1) NOT NULL DEFAULT 0 AFTER cantidad");
        $this->asegurarColumna('detalle_compras', 'adicional_signo', "ALTER TABLE detalle_compras ADD COLUMN adicional_signo ENUM('positivo','negativo') NULL DEFAULT NULL AFTER es_adicional");
        $this->asegurarColumna('detalle_compras', 'origen_abastecimiento', "ALTER TABLE detalle_compras ADD COLUMN origen_abastecimiento ENUM('Stock','Compras') NULL DEFAULT NULL AFTER adicional_signo");
    }

    private function asegurarEstadoValidadoIngenieria(): void
    {
        $stmt = $this->conn->query("SHOW COLUMNS FROM recetas_ingenieria LIKE 'estado'");
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $type = (string)($row['Type'] ?? '');
        if (strpos($type, "'GANADO - PREVALIDACION'") === false || strpos($type, "'PREVALIDACION - VALIDADO'") === false) {
            $this->conn->exec("ALTER TABLE recetas_ingenieria MODIFY estado ENUM('Borrador','Enviada','Aprobada','Validado','Rechazada','Anulada','GANADO','GANADO - PREVALIDACION','PREVALIDACION - VALIDADO') NULL DEFAULT 'GANADO'");
        }
    }

    private function asegurarEstadoCerradoCompras(): void
    {
        $stmt = $this->conn->query("SHOW COLUMNS FROM receta_compras LIKE 'estado'");
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $type = (string)($row['Type'] ?? '');
        if (
            strpos($type, "'Cerrado'") === false
            || strpos($type, "'Validado'") !== false
            || ($row['Default'] ?? null) !== 'Pendiente'
        ) {
            $this->conn->exec("ALTER TABLE receta_compras MODIFY estado ENUM('Pendiente','Validado','Cerrado','Aprobada','Anulada') NULL DEFAULT 'Pendiente'");
            $this->conn->exec("UPDATE receta_compras SET estado = 'Cerrado' WHERE estado = 'Validado'");
            $this->conn->exec("ALTER TABLE receta_compras MODIFY estado ENUM('Pendiente','Cerrado','Aprobada','Anulada') NULL DEFAULT 'Pendiente'");
        }
    }

    private function asegurarColumna(string $tabla, string $columna, string $alterSql): void
    {
        $stmt = $this->conn->prepare("SHOW COLUMNS FROM `$tabla` LIKE :columna");
        $stmt->bindValue(':columna', $columna);
        $stmt->execute();
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            $this->conn->exec($alterSql);
        }
    }

    private function asegurarColumnaAsignacionReceta(): void
    {
        $this->asegurarColumna(
            'recetas',
            'asignado_usuario_id',
            "ALTER TABLE recetas ADD COLUMN asignado_usuario_id INT NULL DEFAULT NULL AFTER usuario_id"
        );
    }

    public function prepararAsignacionReceta(): void
    {
        $this->asegurarColumnaAsignacionReceta();
        $this->asegurarColumnaNombreInternoReceta();
        $this->asegurarColumnaAdicionalesImportadosReceta();
        $this->asegurarColumnasAdicionalesImportadosRecetaDetalle();
        $this->asegurarColumnasVersionReceta();
        $this->asegurarColumna(
            'header_notifications',
            'destinatario_id',
            "ALTER TABLE header_notifications ADD COLUMN destinatario_id INT NULL DEFAULT NULL AFTER usuario_id"
        );
    }

    private function asegurarColumnaNombreInternoReceta(): void
    {
        $this->asegurarColumna(
            'recetas',
            'nombre_interno',
            "ALTER TABLE recetas ADD COLUMN nombre_interno VARCHAR(150) NULL DEFAULT NULL AFTER nombre"
        );
    }

    private function asegurarColumnaAdicionalesImportadosReceta(): void
    {
        $this->asegurarColumna(
            'recetas',
            'adicionales_positivos_importados',
            "ALTER TABLE recetas ADD COLUMN adicionales_positivos_importados TINYINT(1) NOT NULL DEFAULT 0 AFTER nombre_interno"
        );
    }

    private function asegurarColumnasVersionReceta(): void
    {
        $this->asegurarColumna(
            'recetas',
            'id_receta_duplicada',
            "ALTER TABLE recetas ADD COLUMN id_receta_duplicada INT NULL DEFAULT NULL AFTER usuario_id"
        );
        $this->asegurarColumna(
            'recetas',
            'version_raiz_id',
            "ALTER TABLE recetas ADD COLUMN version_raiz_id INT NULL DEFAULT NULL AFTER id_receta_duplicada"
        );
        $this->asegurarColumna(
            'recetas',
            'version_numero',
            "ALTER TABLE recetas ADD COLUMN version_numero INT NULL DEFAULT NULL AFTER version_raiz_id"
        );
    }

    private function etiquetaVersionSql(string $alias = 'c'): string
    {
        return "CASE
                    WHEN {$alias}.version_raiz_id IS NOT NULL AND {$alias}.version_numero IS NOT NULL
                        THEN CONCAT({$alias}.version_raiz_id, '.', {$alias}.version_numero)
                    WHEN {$alias}.id_receta_duplicada IS NOT NULL
                        THEN CONCAT({$alias}.id_receta_duplicada, '.', (
                            SELECT COUNT(*) FROM recetas sib
                            WHERE sib.id_receta_duplicada = {$alias}.id_receta_duplicada AND sib.id <= {$alias}.id
                        ))
                    ELSE CAST({$alias}.id AS CHAR)
                END";
    }

    public function raizVersionReceta(int $recetaId): int
    {
        $this->asegurarColumnasVersionReceta();
        $actual = $recetaId;
        $visitados = [];
        while ($actual > 0 && !isset($visitados[$actual])) {
            $visitados[$actual] = true;
            $stmt = $this->conn->prepare("SELECT id_receta_duplicada, version_raiz_id FROM recetas WHERE id = :id LIMIT 1");
            $stmt->bindValue(':id', $actual, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new RuntimeException('Receta de origen no encontrada');

            $raizGuardada = (int)($row['version_raiz_id'] ?? 0);
            if ($raizGuardada > 0) return $raizGuardada;

            $padre = (int)($row['id_receta_duplicada'] ?? 0);
            if ($padre <= 0) return $actual;
            $actual = $padre;
        }

        if ($actual > 0 && isset($visitados[$actual])) return $actual;
        throw new RuntimeException('No se pudo determinar la receta raíz de versiones');
    }

    public function contextoVersionParaDuplicar(int $recetaOrigenId, int $usuarioId, bool $esAdmin): array
    {
        $raizId = $this->raizVersionReceta($recetaOrigenId);
        $raizStmt = $this->conn->prepare("SELECT id, usuario_id, nombre FROM recetas WHERE id = :id LIMIT 1");
        $raizStmt->bindValue(':id', $raizId, PDO::PARAM_INT);
        $raizStmt->execute();
        $raiz = $raizStmt->fetch(PDO::FETCH_ASSOC);
        if (!$raiz) throw new RuntimeException('Receta raíz no encontrada');

        $rowsById = [$raizId => $raiz + [
            'id_receta_duplicada' => null,
            'version_raiz_id' => null,
            'version_numero' => null,
            'created_at' => '',
        ]];
        $frontier = [$raizId];
        while ($frontier) {
            $frontier = array_values(array_unique(array_filter(array_map('intval', $frontier), static fn($id) => $id > 0)));
            if (!$frontier) break;
            $placeholders = implode(',', array_fill(0, count($frontier), '?'));
            $stmt = $this->conn->prepare("SELECT id, usuario_id, nombre, created_at, id_receta_duplicada, version_raiz_id, version_numero
                                          FROM recetas
                                          WHERE id_receta_duplicada IN ($placeholders)
                                          ORDER BY id ASC");
            foreach ($frontier as $index => $parentId) {
                $stmt->bindValue($index + 1, $parentId, PDO::PARAM_INT);
            }
            $stmt->execute();
            $nextFrontier = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $child) {
                $childId = (int)$child['id'];
                if (isset($rowsById[$childId])) continue;
                $rowsById[$childId] = $child;
                $nextFrontier[] = $childId;
            }
            $frontier = $nextFrontier;
        }

        $explicitVersions = [];
        foreach ($rowsById as $id => $row) {
            if ((int)$id === $raizId) continue;
            $version = (int)($row['version_numero'] ?? 0);
            if ($version > 0) $explicitVersions[$id] = $version;
        }

        $usedNumbers = array_fill_keys(array_values($explicitVersions), true);
        $nextLegacyNumber = 1;
        $versiones = [[
            'id' => $raizId,
            'version_numero' => 0,
            'label' => 'Receta #' . $raizId . ' · Original',
            'nombre' => (string)($raiz['nombre'] ?? ''),
        ]];
        $children = array_values(array_filter($rowsById, static fn($row) => (int)($row['id'] ?? 0) !== $raizId));
        usort($children, static fn($a, $b) => (int)$a['id'] <=> (int)$b['id']);

        foreach ($children as &$child) {
            $childId = (int)$child['id'];
            $version = $explicitVersions[$childId] ?? 0;
            if ($version <= 0) {
                while (isset($usedNumbers[$nextLegacyNumber])) $nextLegacyNumber++;
                $version = $nextLegacyNumber++;
                $usedNumbers[$version] = true;
            }
            $child['version_resuelta'] = $version;
            $child['_label'] = 'Receta #' . $raizId . '.' . $version;
        }
        unset($child);

        foreach ($children as $child) {
            $version = (int)($child['version_resuelta'] ?? 0);
            if (!$esAdmin && (int)($child['usuario_id'] ?? 0) !== $usuarioId && (int)$child['id'] !== $recetaOrigenId) continue;
            $versiones[] = [
                'id' => (int)$child['id'],
                'version_numero' => $version,
                'label' => (string)$child['_label'],
                'nombre' => (string)($child['nombre'] ?? ''),
            ];
        }

        if (!$esAdmin) {
            $versiones = array_values(array_filter($versiones, static function ($version) use ($raizId, $recetaOrigenId, $usuarioId, $rowsById) {
                $id = (int)$version['id'];
                if ($id === $raizId && (int)($rowsById[$id]['usuario_id'] ?? 0) === $usuarioId) return true;
                if ($id === $recetaOrigenId) return true;
                return (int)($rowsById[$id]['usuario_id'] ?? 0) === $usuarioId;
            }));
        }

        $numeroSiguiente = $usedNumbers ? max(array_keys($usedNumbers)) + 1 : 1;
        return [
            'raiz_id' => $raizId,
            'siguiente_version' => $numeroSiguiente,
            'versiones' => $versiones,
        ];
    }

    public function siguienteNumeroVersionReceta(int $raizId): int
    {
        $this->asegurarColumnasVersionReceta();
        $lock = $this->conn->prepare("SELECT id FROM recetas WHERE id = :id FOR UPDATE");
        $lock->bindValue(':id', $raizId, PDO::PARAM_INT);
        $lock->execute();
        if (!$lock->fetchColumn()) throw new RuntimeException('Receta raíz no encontrada');

        $contexto = $this->contextoVersionParaDuplicar($raizId, 0, true);
        return (int)($contexto['siguiente_version'] ?? 1);
    }

    private function asegurarColumnasAdicionalesImportadosRecetaDetalle(): void
    {
        $this->asegurarColumna(
            'receta_detalle',
            'es_adicional_positivo_importado',
            "ALTER TABLE receta_detalle ADD COLUMN es_adicional_positivo_importado TINYINT(1) NOT NULL DEFAULT 0 AFTER cantidad"
        );
        $this->asegurarColumna(
            'receta_detalle',
            'compra_detalle_origen_id',
            "ALTER TABLE receta_detalle ADD COLUMN compra_detalle_origen_id INT NULL DEFAULT NULL AFTER es_adicional_positivo_importado"
        );
        $this->asegurarColumna(
            'receta_detalle',
            'receta_origen_id',
            "ALTER TABLE receta_detalle ADD COLUMN receta_origen_id INT NULL DEFAULT NULL AFTER compra_detalle_origen_id"
        );
    }

    public function recetaTieneAdicionalesPositivosImportados(int $recetaId): bool
    {
        $this->asegurarColumnaAdicionalesImportadosReceta();
        $stmt = $this->conn->prepare("SELECT COALESCE(adicionales_positivos_importados, 0) FROM recetas WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn() === 1;
    }

    public function actualizarFlagAdicionalesPositivosImportados(int $recetaId): bool
    {
        $this->asegurarColumnaAdicionalesImportadosReceta();
        $this->asegurarColumnasAdicionalesImportadosRecetaDetalle();
        $stmt = $this->conn->prepare("UPDATE recetas r
            SET r.adicionales_positivos_importados = EXISTS (
                SELECT 1 FROM receta_detalle d
                WHERE d.receta_id = r.id AND COALESCE(d.es_adicional_positivo_importado, 0) = 1
            )
            WHERE r.id = :id");
        $stmt->bindValue(':id', $recetaId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function recetaTieneDetalleParaIngenieria(int $recetaId): bool
    {
        $this->asegurarColumnasAdicionalesImportadosRecetaDetalle();
        $stmt = $this->conn->prepare("SELECT 1 FROM receta_detalle
            WHERE receta_id = :id AND COALESCE(es_adicional_positivo_importado, 0) = 0
            LIMIT 1");
        $stmt->bindValue(':id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();
        return (bool)$stmt->fetchColumn();
    }

    public function obtenerUsuariosAsignablesReceta(): array
    {
        $this->conn->exec("CREATE TABLE IF NOT EXISTS usuario_presencia (
            usuario_id INT NOT NULL,
            ultima_actividad DATETIME NOT NULL,
            PRIMARY KEY (usuario_id),
            KEY idx_usuario_presencia_actividad (ultima_actividad)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $onlineSince = (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))
            ->sub(new DateInterval('PT3M'))
            ->format('Y-m-d H:i:s');
        $sql = "SELECT p.IDPERSONAL AS id,
                       TRIM(CONCAT_WS(' ', NULLIF(TRIM(p.NOMBRES), ''), NULLIF(TRIM(p.APELLIDOS), ''))) AS nombre,
                       p.USUARIO AS usuario,
                       p.CARGO AS cargo,
                       CASE WHEN up.ultima_actividad >= :online_since THEN 1 ELSE 0 END AS online
                FROM personal p
                LEFT JOIN usuario_presencia up ON up.usuario_id = p.IDPERSONAL
                WHERE p.CARGO IN (3, 6) AND p.IDESTADO = 1
                ORDER BY p.NOMBRES, p.APELLIDOS";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':online_since', $onlineSince);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function obtenerUsuariosComprasActivos(): array
    {
        $stmt = $this->conn->prepare("SELECT IDPERSONAL AS id,
                                             TRIM(CONCAT_WS(' ', NULLIF(TRIM(NOMBRES), ''), NULLIF(TRIM(APELLIDOS), ''))) AS nombre,
                                             USUARIO AS usuario
                                      FROM personal
                                      WHERE CARGO = 5 AND IDESTADO = 1
                                      ORDER BY NOMBRES, APELLIDOS");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function esUsuarioComprasActivo(int $usuarioId): bool
    {
        if ($usuarioId <= 0) return false;
        $stmt = $this->conn->prepare("SELECT 1 FROM personal WHERE IDPERSONAL = :id AND CARGO = 5 AND IDESTADO = 1 LIMIT 1");
        $stmt->bindValue(':id', $usuarioId, PDO::PARAM_INT);
        $stmt->execute();
        return (bool)$stmt->fetchColumn();
    }

    public function usuarioPuedeEditarIngenieria(int $cargo, string $estado): bool
    {
        $estadoNormalizado = mb_strtolower(trim($estado), 'UTF-8');
        if ($estadoNormalizado === 'ganado') return in_array($cargo, [1, 3, 6, 8], true);
        if ($estadoNormalizado === 'ganado - prevalidacion') return in_array($cargo, [1, 3], true);
        return false;
    }

    public function ingenieriaTieneDetalleBase(int $ingenieriaId): bool
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM detalle_ingenieria WHERE receta_id = :id AND COALESCE(es_adicional, 0) = 0 LIMIT 1");
        $stmt->bindValue(':id', $ingenieriaId, PDO::PARAM_INT);
        $stmt->execute();
        return (bool)$stmt->fetchColumn();
    }

    private function usuariosActivosPorCargo(array $cargos): array
    {
        $cargos = array_values(array_unique(array_filter(array_map('intval', $cargos), static fn($cargo) => $cargo > 0)));
        if (!$cargos) return [];
        $placeholders = implode(',', array_fill(0, count($cargos), '?'));
        $stmt = $this->conn->prepare("SELECT IDPERSONAL FROM personal WHERE IDESTADO = 1 AND CARGO IN ($placeholders)");
        foreach ($cargos as $index => $cargo) {
            $stmt->bindValue($index + 1, $cargo, PDO::PARAM_INT);
        }
        $stmt->execute();
        return array_values(array_unique(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [])));
    }

    private function notificarUsuariosIngenieria(array $destinatarios, string $tipo, string $titulo, string $detalle, array $meta): void
    {
        $destinatarios = array_values(array_unique(array_filter(array_map('intval', $destinatarios), static fn($id) => $id > 0)));
        if (!$destinatarios) return;

        $this->asegurarColumna(
            'header_notifications',
            'destinatario_id',
            "ALTER TABLE header_notifications ADD COLUMN destinatario_id INT NULL DEFAULT NULL AFTER usuario_id"
        );
        $stmt = $this->conn->prepare("INSERT INTO header_notifications (
                                         tipo, usuario_id, destinatario_id, usuario, titulo, detalle, icon, tone, meta_json, estado, created_at
                                     ) VALUES (
                                         :tipo, :usuario_id, :destinatario_id, :usuario, :titulo, :detalle, :icon, :tone, :meta_json, 1, :created_at
                                     )");
        $actorId = (int)($_SESSION['session_id'] ?? 0);
        $actor = trim((string)($_SESSION['session_usuario'] ?? $_SESSION['session_nombre'] ?? 'Sistema'));
        foreach ($destinatarios as $destinatarioId) {
            if ($destinatarioId === $actorId) continue;
            $stmt->execute([
                ':tipo' => $tipo,
                ':usuario_id' => $actorId,
                ':destinatario_id' => $destinatarioId,
                ':usuario' => $actor !== '' ? $actor : 'Sistema',
                ':titulo' => $titulo,
                ':detalle' => $detalle,
                ':icon' => $tipo === 'compra_asignada' ? 'ti-truck-delivery' : 'ti-checklist',
                ':tone' => $tipo === 'ingenieria_prevalidacion' ? 'warning' : 'success',
                ':meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ':created_at' => $this->nowLima,
            ]);
        }
    }

    public function esUsuarioAsignableReceta(int $usuarioId): bool
    {
        if ($usuarioId <= 0) return false;
        $stmt = $this->conn->prepare("SELECT 1 FROM personal WHERE IDPERSONAL = :id AND CARGO IN (3, 6) AND IDESTADO = 1 LIMIT 1");
        $stmt->bindValue(':id', $usuarioId, PDO::PARAM_INT);
        $stmt->execute();
        return (bool)$stmt->fetchColumn();
    }

    public function notificarRecetaAsignada(int $recetaId, int $destinatarioId, string $usuarioActor, string $motivo): void
    {
        if ($recetaId <= 0 || $destinatarioId <= 0) return;

        $this->asegurarColumna(
            'header_notifications',
            'destinatario_id',
            "ALTER TABLE header_notifications ADD COLUMN destinatario_id INT NULL DEFAULT NULL AFTER usuario_id"
        );

        $sql = "INSERT INTO header_notifications (
                    tipo, usuario_id, destinatario_id, usuario, titulo, detalle, icon, tone, meta_json, estado, created_at
                ) VALUES (
                    'receta_asignada', :usuario_id, :destinatario_id, :usuario, :titulo, :detalle, 'ti-clipboard-check', 'primary', :meta_json, 1, :created_at
                )";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':usuario_id', (int)($_SESSION['session_id'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':destinatario_id', $destinatarioId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario', $usuarioActor !== '' ? $usuarioActor : 'Sistema');
        $stmt->bindValue(':titulo', 'Te asignaron una receta');
        $stmt->bindValue(':detalle', 'Receta #' . $recetaId . ($motivo !== '' ? ' · ' . $motivo : ''));
        $stmt->bindValue(':meta_json', json_encode(['receta_id' => $recetaId], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $stmt->bindValue(':created_at', $this->nowLima);
        $stmt->execute();
    }

    public function listarHistorialIngenieriaPorHash(string $hash, int $page = 1, int $perPage = 10): array
    {
        $this->crearTablaHistorialIngenieria();

        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $sqlTotal = "SELECT COUNT(*) AS total
                     FROM ingenieria_historial h
                     INNER JOIN recetas_ingenieria i ON i.id = h.ingenieria_id
                     WHERE MD5(i.id) = :hash";
        $stmtTotal = $this->conn->prepare($sqlTotal);
        $stmtTotal->bindValue(':hash', $hash);
        $stmtTotal->execute();
        $total = (int)(($stmtTotal->fetch(PDO::FETCH_ASSOC) ?: [])['total'] ?? 0);

        $sql = "SELECT h.id,
                       h.ingenieria_id,
                       h.detalle_id,
                       h.item_id,
                       h.accion,
                       h.antes_json,
                       h.despues_json,
                       h.usuario_id,
                       p.usuario,
                       h.created_at
                FROM ingenieria_historial h
                INNER JOIN recetas_ingenieria i ON i.id = h.ingenieria_id
                LEFT JOIN personal p ON p.IDPERSONAL = h.usuario_id
                WHERE MD5(i.id) = :hash
                ORDER BY h.id DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':hash', $hash);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public function firmaListaReceta(string $fec_ini, string $fec_fin): array
    {
        $this->asegurarColumnaAsignacionReceta();
        $sessionCargo = $_SESSION['session_cargo'] ?? null;
        $sessionId = $_SESSION['session_id'] ?? null;
        $isAdmin = in_array((int)$sessionCargo, [1, 3, 8], true);
        $esIngenieria = (int)$sessionCargo === 6;

        $where = "c.created_at BETWEEN :fec_ini AND DATE_ADD(:fec_fin, INTERVAL 1 DAY)";

        if (!$isAdmin && $esIngenieria) {
            $where = "((c.usuario_id = :usuario_id AND c.created_at BETWEEN :fec_ini AND DATE_ADD(:fec_fin, INTERVAL 1 DAY))
                       OR c.asignado_usuario_id = :asignado_usuario_id)";
        }

        if (!$isAdmin) {
            if ((int)$sessionId <= 0) {
                return [
                    'total_recetas' => 0,
                    'max_receta_id' => 0,
                    'total_detalle' => 0,
                ];
            }

            if (!$esIngenieria) {
                $where .= " AND c.usuario_id = :usuario_id";
            }
        }

        $sql = "SELECT
                    COUNT(*) AS total_recetas,
                    COALESCE(MAX(c.id), 0) AS max_receta_id,
                    COALESCE(SUM(COALESCE(d.total_detalle, 0)), 0) AS total_detalle
                FROM recetas c
                LEFT JOIN (
                    SELECT receta_id, COUNT(*) AS total_detalle
                    FROM receta_detalle
                    GROUP BY receta_id
                ) d ON d.receta_id = c.id
                WHERE $where";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':fec_ini', $fec_ini);
        $stmt->bindValue(':fec_fin', $fec_fin);

        if (!$isAdmin) {
            $stmt->bindValue(':usuario_id', (int)$sessionId, PDO::PARAM_INT);
            if ($esIngenieria) {
                $stmt->bindValue(':asignado_usuario_id', (int)$sessionId, PDO::PARAM_INT);
            }
        }

        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_recetas' => (int)($row['total_recetas'] ?? 0),
            'max_receta_id' => (int)($row['max_receta_id'] ?? 0),
            'total_detalle' => (int)($row['total_detalle'] ?? 0),
        ];
    }

    public function obtenerPorHash(string $hash): ?array {
        return $this->obtenerRecetaPorIdentificador($hash, null);
    }

    public function obtenerPorIdParaDuplicar(int $id): ?array
    {
        return $this->obtenerRecetaPorIdentificador(null, $id);
    }

    private function obtenerRecetaPorIdentificador(?string $hash, ?int $id): ?array
    {
        $this->asegurarColumnaAsignacionReceta();
        $this->asegurarColumnaNombreInternoReceta();
        $this->asegurarColumnaAdicionalesImportadosReceta();
        $this->asegurarColumnasVersionReceta();
        $versionLabelSql = $this->etiquetaVersionSql('c');
        $where = $id !== null ? 'c.id = :id' : 'MD5(c.id) = :hash';
        $sql = "SELECT c.*,
                       {$versionLabelSql} AS version_label,
                       p.usuario,
                       TRIM(CONCAT_WS(' ', NULLIF(TRIM(p.NOMBRES), ''), NULLIF(TRIM(p.APELLIDOS), ''))) AS usuario_registro_nombre,
                       p.EMAIL AS usuario_registro_email,
                       p.TLF AS usuario_registro_telefono,
                       p2.usuario AS usu_upd,
                       rc.razon_social_empresa AS cliente_razon_social_empresa,
                       rc.direccion AS cliente_direccion,
                       rc.ruc AS cliente_ruc,
                       rc.nombre_completo AS cliente_nombre_completo,
                       rc.correo AS cliente_correo,
                        rc.celular AS cliente_celular,
                        rc.motivo AS cliente_motivo,
                        rc.descripcion AS cliente_descripcion,
                        rc.cantidad_items AS cliente_cantidad_items,
rc.tiempo_entrega AS cliente_tiempo_entrega,
                       rc.condiciones_pago AS cliente_condiciones_pago,
                       rc.vendedor AS cliente_vendedor,
                       rc.vendedor_correo AS cliente_vendedor_correo,
                       rc.vendedor_telefono AS cliente_vendedor_telefono,
                        rc.condiciones_economicas_dias AS cliente_condiciones_economicas_dias,
                        rc.condiciones_economicas_visible AS cliente_condiciones_economicas_visible,
                        rc.tiempo_entrega_unidad AS cliente_tiempo_entrega_unidad,
                        rc.observaciones AS cliente_observaciones
                FROM recetas c
                LEFT JOIN personal p on p.IDPERSONAL=c.usuario_id
                LEFT JOIN personal p2 on p2.IDPERSONAL=c.usuario_upd
                LEFT JOIN receta_cliente rc ON rc.id_receta = c.id
                 WHERE {$where}
                 LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        if ($id !== null) {
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':hash', (string)$hash);
        }
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function obtenerPorId(int $id): ?array {
        $sql = "SELECT c.*,p.usuario, p2.usuario as usu_upd
                FROM recetas c
                LEFT JOIN personal p on p.IDPERSONAL=c.usuario_id
                LEFT JOIN personal p2 on p2.IDPERSONAL=c.usuario_upd
                WHERE c.id = :id
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function obtenerVendedorReceta(int $recetaId): ?array
    {
        $sql = "SELECT
                    rc.vendedor,
                    rc.vendedor_correo,
                    rc.vendedor_telefono,
                    TRIM(CONCAT_WS(' ', NULLIF(TRIM(p.NOMBRES), ''), NULLIF(TRIM(p.APELLIDOS), ''))) AS usuario_registro_nombre,
                    p.EMAIL AS usuario_registro_email,
                    p.TLF AS usuario_registro_telefono
                FROM recetas c
                LEFT JOIN personal p ON p.IDPERSONAL = c.usuario_id
                LEFT JOIN receta_cliente rc ON rc.id_receta = c.id
                WHERE c.id = :id
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function obtenerCamposComercialesProtegidos(int $recetaId): array
    {
        $stmt = $this->conn->prepare("SELECT condiciones_pago, condiciones_economicas_dias, condiciones_economicas_visible
                                      FROM receta_cliente WHERE id_receta = :id LIMIT 1");
        $stmt->bindValue(':id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function duplicarReceta(int $recetaId, int $usuarioId): int
    {
        $original = $this->obtenerPorId($recetaId);
        if (!$original) {
            throw new RuntimeException('Receta no encontrada');
        }

        $nombreOriginal = trim((string)($original['nombre'] ?? ''));
        $nombreCopia = $nombreOriginal !== '' ? 'COPIA - ' . $nombreOriginal : '';

        $sqlCabecera = "INSERT INTO recetas (
                            id_receta_duplicada,
                            usuario_id,
                            nombre,
                            observacion,
                            estado,
                            created_at,
                            updated_at,
                            usuario_upd,
                            tipo_cambio
                        ) SELECT
                            :receta_id_origen,
                            :usuario_id,
                            :nombre,
                            observacion,
                            'Enviada',
                            :created_at,
                            :updated_at,
                            :usuario_upd,
                            tipo_cambio
                        FROM recetas
                        WHERE id = :receta_id";

        $stmtCabecera = $this->conn->prepare($sqlCabecera);
        $stmtCabecera->bindValue(':receta_id_origen', $recetaId, PDO::PARAM_INT);
        $stmtCabecera->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmtCabecera->bindValue(':nombre', $nombreCopia);
        $stmtCabecera->bindValue(':created_at', $this->nowLima);
        $stmtCabecera->bindValue(':updated_at', $this->nowLima);
        $stmtCabecera->bindValue(':usuario_upd', $usuarioId, PDO::PARAM_INT);
        $stmtCabecera->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmtCabecera->execute();

        $nuevoId = (int)$this->conn->lastInsertId();
        if ($nuevoId <= 0) {
            throw new RuntimeException('No se pudo crear la copia de la receta');
        }

        $sqlDetalle = "INSERT INTO receta_detalle (
                            receta_id,
                            item_id,
                            categoria,
                            sub_cat_1,
                            sub_cat_2,
                            marca,
                            modelo,
                            nombre,
                            descripcion,
                            uni_medida,
                            precio,
                            precio_manual,
                            moneda,
                            tipo,
                            created_at,
                            cantidad
                        ) SELECT
                            :nuevo_id,
                            item_id,
                            categoria,
                            sub_cat_1,
                            sub_cat_2,
                            marca,
                            modelo,
                            nombre,
                            descripcion,
                            uni_medida,
                            precio,
                            precio_manual,
                            moneda,
                            tipo,
                            :created_at,
                            cantidad
                        FROM receta_detalle
                        WHERE receta_id = :receta_id";

        $stmtDetalle = $this->conn->prepare($sqlDetalle);
        $stmtDetalle->bindValue(':nuevo_id', $nuevoId, PDO::PARAM_INT);
        $stmtDetalle->bindValue(':created_at', $this->nowLima);
        $stmtDetalle->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmtDetalle->execute();

        $sqlCategorias = "INSERT INTO receta_categoria (
                              receta_id,
                              sub_cat_1,
                              subtotal,
                              cantidad,
                              margen,
                              moneda
                          ) SELECT
                              :nuevo_id,
                              sub_cat_1,
                              subtotal,
                              cantidad,
                              margen,
                              moneda
                          FROM receta_categoria
                          WHERE receta_id = :receta_id";

        $stmtCategorias = $this->conn->prepare($sqlCategorias);
        $stmtCategorias->bindValue(':nuevo_id', $nuevoId, PDO::PARAM_INT);
        $stmtCategorias->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmtCategorias->execute();

        $sqlCliente = "INSERT INTO receta_cliente (
                            id_receta,
                            razon_social_empresa,
                            direccion,
                            ruc,
                            nombre_completo,
                            correo,
                            celular,
                            motivo,
                            descripcion,
                            cantidad_items,
                            tiempo_entrega,
                            condiciones_pago,
                            vendedor,
                             vendedor_correo,
                             vendedor_telefono,
                             condiciones_economicas_dias,
                             condiciones_economicas_visible,
                             created_at,
                            updated_at
                       ) SELECT
                            :nuevo_id,
                            razon_social_empresa,
                            direccion,
                            ruc,
                            nombre_completo,
                            correo,
                            celular,
                            motivo,
                            descripcion,
                            cantidad_items,
                            tiempo_entrega,
                            condiciones_pago,
                            vendedor,
                             vendedor_correo,
                             vendedor_telefono,
                             condiciones_economicas_dias,
                             condiciones_economicas_visible,
                             :created_at,
                            :updated_at
                       FROM receta_cliente
                       WHERE id_receta = :receta_id";

        $stmtCliente = $this->conn->prepare($sqlCliente);
        $stmtCliente->bindValue(':nuevo_id', $nuevoId, PDO::PARAM_INT);
        $stmtCliente->bindValue(':created_at', $this->nowLima);
        $stmtCliente->bindValue(':updated_at', $this->nowLima);
        $stmtCliente->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmtCliente->execute();

        return $nuevoId;
    }

    public function obtenerDetallePorHash(string $hash): array {
        return $this->obtenerDetallePorIdentificador($hash, null);
    }

    public function obtenerDetallePorRecetaId(int $recetaId): array
    {
        return $this->obtenerDetallePorIdentificador(null, $recetaId);
    }

    private function obtenerDetallePorIdentificador(?string $hash, ?int $recetaId): array
    {
        $this->asegurarColumnasAdicionalesImportadosRecetaDetalle();
        $where = $recetaId !== null ? 'a.receta_id = :receta_id' : 'MD5(a.receta_id) = :hash';
        $sql = "SELECT a.*, b.orden, b.icon AS sub_cat_1_icon, r.updated_at AS precio_updated_at
                FROM receta_detalle a
                LEFT JOIN vw_receta_items_orden b on a.tipo=b.tipo and a.sub_cat_1=b.sub_cat_1
                LEFT JOIN receta_items r on r.id = a.item_id
                WHERE {$where}
                order by tipo asc, COALESCE(b.orden, 9999) asc, a.sub_cat_1 asc, sub_cat_2 asc";
        $stmt = $this->conn->prepare($sql);
        if ($recetaId !== null) {
            $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':hash', (string)$hash);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function actualizar_estado(int $id, string $estado, int $usuario_upd): bool {
        $sql = "UPDATE recetas 
                SET estado = :estado, updated_at = :updated_at, usuario_upd = :usuario_upd
                WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':estado', $estado);
        $stmt->bindValue(':usuario_upd', $usuario_upd);
        $stmt->bindValue(':updated_at', $this->nowLima);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function perteneceAlUsuario(int $recetaId, int $usuarioId): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT 1 FROM recetas WHERE id = :id AND usuario_id = :usuario_id LIMIT 1"
        );
        $stmt->bindValue(':id', $recetaId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->execute();
        return (bool)$stmt->fetchColumn();
    }

    public function crearRecetaIngenieriaDesdeReceta(int $recetaId, int $usuarioUpd): int
    {
        $this->asegurarColumnasAdicionalesImportadosRecetaDetalle();
        $stmtExistente = $this->conn->prepare("SELECT id FROM recetas_ingenieria WHERE id_receta_duplicada = :receta_id LIMIT 1");
        $stmtExistente->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmtExistente->execute();
        $existente = (int)($stmtExistente->fetchColumn() ?: 0);

        if ($existente > 0) {
            return $existente;
        }

        $sqlCabecera = "INSERT INTO recetas_ingenieria (
                            id_receta_duplicada,
                            usuario_id,
                            nombre,
                            observacion,
                            estado,
                            created_at,
                            updated_at,
                            usuario_upd,
                            tipo_cambio
                        ) SELECT
                            id,
                            usuario_id,
                            nombre,
                            observacion,
                            'GANADO',
                            :created_at,
                            :updated_at,
                            :usuario_upd,
                            tipo_cambio
                        FROM recetas
                        WHERE id = :receta_id";

        $stmtCabecera = $this->conn->prepare($sqlCabecera);
        $stmtCabecera->bindValue(':created_at', $this->nowLima);
        $stmtCabecera->bindValue(':updated_at', $this->nowLima);
        $stmtCabecera->bindValue(':usuario_upd', $usuarioUpd, PDO::PARAM_INT);
        $stmtCabecera->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmtCabecera->execute();

        $ingenieriaId = (int)$this->conn->lastInsertId();
        if ($ingenieriaId <= 0) {
            throw new RuntimeException('No se pudo crear la receta de ingeniería');
        }

        $sqlDetalle = "INSERT INTO detalle_ingenieria (
                           receta_id,
                           item_id,
                           categoria,
                           sub_cat_1,
                           sub_cat_2,
                           marca,
                           modelo,
                           nombre,
                           descripcion,
                           uni_medida,
                           precio,
                           moneda,
                           tipo,
                           created_at,
                           cantidad
                       ) SELECT
                           :ingenieria_id,
                           item_id,
                           categoria,
                           sub_cat_1,
                           sub_cat_2,
                           marca,
                           modelo,
                           nombre,
                           descripcion,
                           uni_medida,
                           precio,
                           moneda,
                           tipo,
                           :created_at,
                           cantidad
                        FROM receta_detalle
                        WHERE receta_id = :receta_id
                          AND COALESCE(es_adicional_positivo_importado, 0) = 0";

        $stmtDetalle = $this->conn->prepare($sqlDetalle);
        $stmtDetalle->bindValue(':ingenieria_id', $ingenieriaId, PDO::PARAM_INT);
        $stmtDetalle->bindValue(':created_at', $this->nowLima);
        $stmtDetalle->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
$stmtDetalle->execute();

        return $ingenieriaId;
    }

    public function crearTrackingDesdeReceta(int $recetaId): ?int
    {
        $existente = $this->conn->prepare(
            "SELECT id FROM trackings WHERE id_receta = :receta_id LIMIT 1"
        );
        $existente->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $existente->execute();
        if ($idExist = $existente->fetchColumn()) {
            return (int)$idExist;
        }

        $sql = "INSERT INTO trackings (
                    id_receta,
                    nombre,
                    razon_social_empresa,
                    ruc,
                    cod_tracking,
                    created_at
                )
                SELECT
                    r.id,
                    r.nombre,
                    rc.razon_social_empresa,
                    rc.ruc,
                    CONCAT('PEND-', UUID_SHORT()),
                    r.created_at
                FROM recetas r
                INNER JOIN receta_cliente rc ON rc.id_receta = r.id
                WHERE r.id = :receta_id";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() <= 0) {
            return null;
        }

        $id = (int)$this->conn->lastInsertId();
        if ($id <= 0) {
            return null;
        }

        $upd = $this->conn->prepare(
            "UPDATE trackings
             SET cod_tracking = CONCAT(
                 'MGI-',
                 UPPER(LEFT(TRIM(razon_social_empresa), 1)),
                 '-',
                 YEAR(created_at),
                 '-',
                 id
             )
             WHERE id = :id"
        );
        $upd->bindValue(':id', $id, PDO::PARAM_INT);
        $upd->execute();

        $codPublico = $this->generarCodigoPublicoTracking();
        $updPub = $this->conn->prepare(
            "UPDATE trackings SET cod_publico = :cod WHERE id = :id"
        );
        $updPub->bindValue(':cod', $codPublico);
        $updPub->bindValue(':id', $id, PDO::PARAM_INT);
        $updPub->execute();

        return $id;
    }

    private function generarCodigoPublicoTracking(): string
    {
        for ($intentos = 0; $intentos < 20; $intentos++) {
            $codigo = str_pad((string)random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);

            $stmt = $this->conn->prepare(
                "SELECT 1 FROM trackings WHERE cod_publico = :cod LIMIT 1"
            );
            $stmt->bindValue(':cod', $codigo);
            $stmt->execute();

            if (!$stmt->fetchColumn()) {
                return $codigo;
            }
        }

        throw new RuntimeException('No se pudo generar un código público único');
    }

    public function recetaTieneMargenes(int $recetaId): bool
    {
        $sql = "SELECT COUNT(*) AS total
                FROM receta_categoria
                WHERE receta_id = :receta_id
                  AND COALESCE(margen, 0) > 0";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return (int)($row['total'] ?? 0) > 0;
    }

    public function recetaTieneMargenesCompletos(int $recetaId): bool
    {
        $categorias = $this->obtenerCategoriasParaEdicion($recetaId);
        $rows = $categorias['rows'] ?? [];

        if (!is_array($rows) || count($rows) === 0) {
            return false;
        }

        foreach ($rows as $row) {
            if ((float)($row['margen'] ?? 0) <= 0) {
                return false;
            }
        }

        return true;
    }

    public function recetaTieneNombre(int $recetaId): bool
    {
        $sql = "SELECT COUNT(*) AS total
                FROM recetas
                WHERE id = :receta_id
                  AND nombre IS NOT NULL
                  AND TRIM(nombre) <> ''";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return (int)($row['total'] ?? 0) > 0;
    }

    public function recetaTieneClienteCompleto(int $recetaId): bool
    {
        $sql = "SELECT COUNT(*) AS total
                FROM receta_cliente
                WHERE id_receta = :receta_id
                  AND TRIM(COALESCE(razon_social_empresa, '')) <> ''
                  AND TRIM(COALESCE(direccion, '')) <> ''
                  AND TRIM(COALESCE(ruc, '')) <> ''
                  AND TRIM(COALESCE(nombre_completo, '')) <> ''
                  AND TRIM(COALESCE(correo, '')) <> ''
                  AND TRIM(COALESCE(celular, '')) <> ''
                  AND TRIM(COALESCE(motivo, '')) <> ''
                  AND TRIM(COALESCE(tiempo_entrega, '')) <> ''
                  AND TRIM(COALESCE(condiciones_pago, '')) <> ''
                  AND TRIM(COALESCE(vendedor, '')) <> ''
                  AND TRIM(COALESCE(vendedor_correo, '')) <> ''
                  AND TRIM(COALESCE(vendedor_telefono, '')) <> ''
                  AND COALESCE(condiciones_economicas_dias, 0) > 0";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return (int)($row['total'] ?? 0) > 0;
    }

    public function recetaTieneProductosPrecioCero(int $recetaId): bool
    {
        $sql = "SELECT COUNT(*) AS total
                FROM receta_detalle
                WHERE receta_id = :receta_id
                  AND COALESCE(precio, 0) = 0";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return (int)($row['total'] ?? 0) > 0;
    }

    public function actualizarCabeceraEdicion(int $id, float $tipoCambio, int $usuarioUpd): bool
    {
        $sql = "UPDATE recetas
                SET tipo_cambio = :tipo_cambio,
                    updated_at = :updated_at,
                    usuario_upd = :usuario_upd
                WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':tipo_cambio', $tipoCambio);
        $stmt->bindValue(':updated_at', $this->nowLima);
        $stmt->bindValue(':usuario_upd', $usuarioUpd, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function actualizarNombrePorHash(string $hash, string $nombre, ?int $usuarioUpd = null): bool
    {
        $sql = "UPDATE recetas
                SET nombre = UPPER(:nombre),
                    updated_at = :updated_at,
                    usuario_upd = :usuario_upd
                WHERE MD5(id) = :hash";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':nombre', trim($nombre));
        $stmt->bindValue(':updated_at', $this->nowLima);

        if ($usuarioUpd !== null && $usuarioUpd > 0) {
            $stmt->bindValue(':usuario_upd', $usuarioUpd, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':usuario_upd', null, PDO::PARAM_NULL);
        }

        $stmt->bindValue(':hash', $hash);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function actualizarNombreInternoPorHash(string $hash, string $nombreInterno, ?int $usuarioUpd = null): bool
    {
        $this->asegurarColumnaNombreInternoReceta();
        $sql = "UPDATE recetas
                SET nombre_interno = :nombre_interno,
                    updated_at = :updated_at,
                    usuario_upd = :usuario_upd
                WHERE MD5(id) = :hash";
        $stmt = $this->conn->prepare($sql);
        $nombreInterno = trim($nombreInterno);
        $stmt->bindValue(':nombre_interno', $nombreInterno !== '' ? $nombreInterno : null, $nombreInterno !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':updated_at', $this->nowLima);
        if ($usuarioUpd !== null && $usuarioUpd > 0) {
            $stmt->bindValue(':usuario_upd', $usuarioUpd, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':usuario_upd', null, PDO::PARAM_NULL);
        }
        $stmt->bindValue(':hash', $hash);
        $stmt->execute();

        if ($stmt->rowCount() > 0) return true;
        $exists = $this->conn->prepare("SELECT 1 FROM recetas WHERE MD5(id) = :hash LIMIT 1");
        $exists->bindValue(':hash', $hash);
        $exists->execute();
        return (bool)$exists->fetchColumn();
    }

    public function actualizarObservacionPorHash(string $hash, string $observacion, ?int $usuarioUpd = null): bool
    {
        $sql = "UPDATE recetas
                SET observacion = :observacion,
                    updated_at = :updated_at,
                    usuario_upd = :usuario_upd
                WHERE MD5(id) = :hash";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':observacion', trim((string)$observacion));
        $stmt->bindValue(':updated_at', $this->nowLima);

        if ($usuarioUpd !== null && $usuarioUpd > 0) {
            $stmt->bindValue(':usuario_upd', $usuarioUpd, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':usuario_upd', null, PDO::PARAM_NULL);
        }

        $stmt->bindValue(':hash', $hash);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function eliminarDetalle(int $recetaId): bool
    {
        $sql = "DELETE FROM receta_detalle WHERE receta_id = :receta_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function obtenerCambiosPrecio(int $recetaId): array
    {
        $sql = "SELECT
                    d.nombre,
                    d.categoria,
                    d.sub_cat_1,
                    d.sub_cat_2,
                    d.descripcion,
                    COALESCE(r_original.created_at, r1.created_at) AS fecha_anterior,
                    d.precio AS precio_receta,
                    d.moneda AS moneda_receta,
                    r.updated_at AS fecha_cambio,
                    r.precio AS precio_actual,
                    r.moneda AS moneda_actual
                FROM receta_detalle d
                INNER JOIN recetas r1 ON r1.id = d.receta_id
                LEFT JOIN recetas r_original ON r_original.id = r1.id_receta_duplicada
INNER JOIN receta_items r ON r.id = d.item_id
                WHERE d.receta_id = :receta_id
                  AND COALESCE(d.precio_manual, 0) = 0
                  AND (
                    ROUND(COALESCE(d.precio, 0), 4) <> ROUND(COALESCE(r.precio, 0), 4)
                    OR COALESCE(d.moneda, '') <> COALESCE(r.moneda, '')
                  )
                                ORDER BY d.nombre, d.categoria, d.sub_cat_1, d.sub_cat_2";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function obtenerDetallePorId(int $recetaId): array
    {
        $this->asegurarColumnasAdicionalesImportadosRecetaDetalle();
        $sql = "SELECT *
                FROM receta_detalle
                WHERE receta_id = :receta_id";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function obtenerCambiosPrecioFirma(int $recetaId): array
    {
        $sql = "SELECT
                    COUNT(*) AS total,
                    COALESCE(
                        SUM(
                            CAST(
                                CRC32(
                                    CONCAT_WS(
                                        '|',
                                        d.nombre,
                                        d.categoria,
                                        d.sub_cat_1,
                                        d.sub_cat_2,
                                        d.descripcion,
                                        ROUND(COALESCE(d.precio, 0), 4),
                                        COALESCE(d.moneda, ''),
                                        ROUND(COALESCE(r.precio, 0), 4),
                                        COALESCE(r.moneda, '')
                                    )
                                ) AS UNSIGNED
                            )
                        ),
                        0
                    ) AS checksum
FROM receta_detalle d
                                INNER JOIN receta_items r ON r.id = d.item_id
                WHERE d.receta_id = :receta_id
                  AND COALESCE(d.precio_manual, 0) = 0
                  AND (
                    ROUND(COALESCE(d.precio, 0), 4) <> ROUND(COALESCE(r.precio, 0), 4)
                    OR COALESCE(d.moneda, '') <> COALESCE(r.moneda, '')
                  )";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'count' => (int)($row['total'] ?? 0),
            'checksum' => (string)($row['checksum'] ?? '0'),
        ];
    }

    public function sincronizarPreciosDetalle(int $recetaId): int
    {
$sql = "UPDATE receta_detalle d
                                INNER JOIN receta_items r ON r.id = d.item_id
                SET d.precio = r.precio,
                    d.moneda = r.moneda,
                    d.precio_manual = 0
                WHERE d.receta_id = :receta_id
                  AND COALESCE(d.precio_manual, 0) = 0
                  AND (
                    ROUND(COALESCE(d.precio, 0), 4) <> ROUND(COALESCE(r.precio, 0), 4)
                    OR COALESCE(d.moneda, '') <> COALESCE(r.moneda, '')
                  )";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->rowCount();
    }

    public function obtenerCategoriasParaEdicion(int $recetaId): array
    {
        $sql = "SELECT
                    a.*, 
                    COALESCE(b.margen, 0) AS margen
                FROM (
                    /* =========================================================
                    1. SERVICIOS
                    Agrupa por categoria
                    Concatena sub_cat_1
                    ========================================================= */
                    SELECT
                        rd.tipo,
                        CONCAT(
                            rd.categoria,
                            ' (',
                            GROUP_CONCAT(
                                DISTINCT CONCAT(
                                    UPPER(LEFT(rd.sub_cat_1, 1)),
                                    LOWER(SUBSTRING(rd.sub_cat_1, 2))
                                )
                                ORDER BY rd.sub_cat_1
                                SEPARATOR ', '
                            ),
                            ')'
                        ) AS sub_cat_1,

                        SUM(COALESCE(rd.cantidad, 0)) AS cantidad,

                        ROUND(
                            SUM(
                                CASE 
                                    WHEN rd.moneda = 'SOL' THEN 
                                        (COALESCE(rd.precio, 0) * COALESCE(rd.cantidad, 0)) 
                                        / NULLIF(r.tipo_cambio, 0)

                                    WHEN rd.moneda = 'DOLLAR' THEN 
                                        COALESCE(rd.precio, 0) * COALESCE(rd.cantidad, 0)

                                    ELSE 0
                                END
                            ),
                            2
                        ) AS subtotal,

                        'DOLLAR' AS moneda,
                        MIN(COALESCE(o.orden, 9999)) AS orden_key,
                        rd.receta_id

                    FROM receta_detalle rd
                    INNER JOIN recetas r
                        ON r.id = rd.receta_id
                    LEFT JOIN vw_receta_items_orden o
                        ON o.tipo = rd.tipo
                       AND o.sub_cat_1 = rd.sub_cat_1

                    WHERE rd.receta_id = :receta_id
                    AND rd.tipo = 'SERVICIO'

                    GROUP BY 
                        rd.tipo,
                        rd.categoria,
                        rd.receta_id
                        
                    UNION ALL

                    /* =========================================================
                    2. PRODUCTOS
                    Agrupa por sub_cat_1
                    Concatena sub_cat_2
                    ========================================================= */
                    SELECT
                        rd.tipo,
                        CONCAT(
                            rd.sub_cat_1,
                            ' (',
                            GROUP_CONCAT(
                                DISTINCT rd.sub_cat_2
                                ORDER BY rd.sub_cat_2
                                SEPARATOR ', '
                            ),
                            ')'
                        ) AS sub_cat_1,

                        SUM(COALESCE(rd.cantidad, 0)) AS cantidad,

                        ROUND(
                            SUM(
                                CASE 
                                    WHEN rd.moneda = 'SOL' THEN 
                                        (COALESCE(rd.precio, 0) * COALESCE(rd.cantidad, 0)) 
                                        / NULLIF(r.tipo_cambio, 0)

                                    WHEN rd.moneda = 'DOLLAR' THEN 
                                        COALESCE(rd.precio, 0) * COALESCE(rd.cantidad, 0)

                                    ELSE 0
                                END
                            ),
                            2
                        ) AS subtotal,

                        'DOLLAR' AS moneda,
                        MIN(COALESCE(o.orden, 9999)) AS orden_key,
                        rd.receta_id

                    FROM receta_detalle rd
                    INNER JOIN recetas r
                        ON r.id = rd.receta_id
                    LEFT JOIN vw_receta_items_orden o
                        ON o.tipo = rd.tipo
                       AND o.sub_cat_1 = rd.sub_cat_1

                    WHERE rd.receta_id = :receta_id
                    AND rd.tipo = 'PRODUCTO'

                    GROUP BY 
                        rd.tipo,
                        rd.sub_cat_1,
                        rd.receta_id

                ) AS a
                LEFT JOIN receta_categoria b
                    ON a.receta_id = b.receta_id
                AND a.sub_cat_1 = b.sub_cat_1

                WHERE a.receta_id = :receta_id
                ORDER BY a.tipo, a.orden_key, a.sub_cat_1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'source' => 'detalle+margen',
            'rows' => $rows,
        ];
    }

    public function eliminarCategoriasReceta(int $recetaId): bool
    {
        $sql = "DELETE FROM receta_categoria WHERE receta_id = :receta_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', $recetaId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function guardarCategoriaReceta(array $data): bool
    {
        $sql = "INSERT INTO receta_categoria (
                    receta_id,
                    sub_cat_1,
                    subtotal,
                    cantidad,
                    margen,
                    moneda
                ) VALUES (
                    :receta_id,
                    :sub_cat_1,
                    :subtotal,
                    :cantidad,
                    :margen,
                    :moneda
                )";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':receta_id', (int)($data['receta_id'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':sub_cat_1', (string)($data['sub_cat_1'] ?? ''));
        $stmt->bindValue(':subtotal', (float)($data['subtotal'] ?? 0));
        $stmt->bindValue(':cantidad', (float)($data['cantidad'] ?? 0));
        $stmt->bindValue(':margen', (float)($data['margen'] ?? 0));
        $stmt->bindValue(':moneda', (string)($data['moneda'] ?? ''));

        return $stmt->execute();
    }
}
