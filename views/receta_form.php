<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once ROOT . '/controller/check_session.php';
$puedeGestionarDatosCliente = in_array((int)($_SESSION['session_cargo'] ?? 0), [1, 7, 8], true);
$puedeGestionarCategoriasReceta = in_array((int)($_SESSION['session_cargo'] ?? 0), [1, 8], true);
$ocultarPreciosReceta = in_array((int)($_SESSION['session_cargo'] ?? 0), [3, 4, 6, 7], true);
$esCargoVendedor = (int)($_SESSION['session_cargo'] ?? 0) === 7;
$esCargoCoordinador = (int)($_SESSION['session_cargo'] ?? 0) === 8;
$puedeEditarNombreReceta = (int)($_SESSION['session_cargo'] ?? 0) === 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Cotix360 | Admin Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="A fully featured admin theme which can be used to build CRM, CMS, etc." name="description" />
    <meta content="amvsoft.tech" name="author" />
    <link rel="shortcut icon" href="./assets/images/favicon.ico">
    <link rel="stylesheet" href="./assets/css/mermaid.min.css">
    <script src="./assets/js/config.js"></script>
    <link href="./assets/css/vendor.min.css" rel="stylesheet" type="text/css" />
    <link href="./assets/css/app.min.css" rel="stylesheet" type="text/css" id="app-style" />
    <link href="./assets/css/branding.css?v=1.9" rel="stylesheet" type="text/css" />
    <link href="./assets/css/icons.min.css" rel="stylesheet" type="text/css" />
    <link href="./assets/css/receta.css?v=1.6" rel="stylesheet" type="text/css" />
    <link href="./assets/css/receta_form.css?v=1.5" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/alertify.min.css"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/themes/default.min.css"/>
</head>

<body>
    <div class="wrapper">
            <?php include ROOT . '/layout/menu.php'; ?>
        <header class="app-topbar">
            <?php include ROOT . '/layout/navbar.php'; ?>
        </header>

        <div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content bg-transparent">
                    <div class="card mb-0 shadow-none">
                        <div class="px-3 py-2 d-flex flex-row align-items-center" id="top-search">
                            <i class="ti ti-search fs-22"></i>
                            <input type="search" class="form-control border-0" id="search-modal-input" placeholder="Search for actions, people,">
                            <button type="button" class="btn p-0" data-bs-dismiss="modal" aria-label="Close">[esc]</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-content">
            <div class="page-container">
                <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 text-uppercase fw-bold mb-0">Recetas</h4>
                    </div>

                    <div class="text-end">
                        <ol class="breadcrumb m-0 py-0">
                            <li class="breadcrumb-item"><a href="javascript: void(0);">Cotix 360</a></li>
                            <li class="breadcrumb-item"><a href="javascript: void(0);">Template</a></li>
                            <li class="breadcrumb-item active"> Recetas</li>
                        </ol>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-12">
                        <div class="card">
                            <div class="card-header receta-form-header border-bottom border-dashed d-flex justify-content-between align-items-center flex-wrap gap-3">
                                <div class="receta-title-wrap">
                                    <h4 class="header-title mb-0">Receta #<span id="receta_id"></span></h4>
                                    <div class="d-flex align-items-center gap-2 flex-wrap receta-name-row">
                                        <p class="text-muted fs-14 mb-0" id="receta_nombre_display"></p>
                                         <?php if ($puedeEditarNombreReceta): ?>
                                         <button type="button" class="btn btn-sm btn-outline-secondary" id="btnEditRecetaNombre" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="Editar nombre"><i class="ti ti-edit"></i></button>
                                         <?php endif; ?>
                                    </div>
                                         <input type="text" id="inputRecetaNombre" class="form-control form-control-sm d-none receta-nombre-input" placeholder="Nombre de la receta" <?= $puedeEditarNombreReceta ? '' : 'readonly' ?>>
                                         <div class="d-flex align-items-center gap-2 flex-wrap mt-1 receta-internal-name-row">
                                             <span class="text-muted fs-12">Nombre Interno:</span>
                                             <span class="text-dark fs-12" id="recetaNombreInternoDisplay">(Sin especificar)</span>
                                             <?php if ($puedeEditarNombreReceta): ?>
                                             <button type="button" class="btn btn-sm btn-outline-secondary btn-receta-internal-name" id="btnEditNombreInternoReceta" aria-label="Editar nombre interno" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="Editar nombre interno"><i class="ti ti-edit"></i></button>
                                             <?php endif; ?>
                                         </div>
                                         <input type="text" id="inputNombreInternoReceta" class="form-control form-control-sm d-none mt-1 receta-nombre-interno-input" maxlength="150" placeholder="Código o identificador interno del proyecto" <?= $puedeEditarNombreReceta ? '' : 'readonly' ?>>
                                         <span id="badgeAdicionalesPositivosImportados" class="badge bg-info-subtle text-info mt-1 d-none"><i class="ti ti-file-import me-1"></i>Incluye adicionales positivos importados de Compras; esos items no se reenvían a Ingeniería ni a una nueva compra.</span>
                                </div>

                                <div class="row g-3 receta-meta-row">
                                    <div class="col-lg-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar-lg bg-light d-flex align-items-center justify-content-center rounded">
                                                <iconify-icon icon="solar:shield-user-bold" class="fs-28 text-primary"></iconify-icon>
                                            </div>

                                            <div>
                                                <p class="text-dark fw-medium fs-12 mb-0"><span id="usuario"></span></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar-lg bg-light d-flex align-items-center justify-content-center rounded">
                                                <iconify-icon icon="solar:calendar-date-broken" class="fs-28 text-primary"></iconify-icon>
                                            </div>

                                            <div>
                                                <p class="text-dark fw-medium fs-12 mb-0"><span id="fecha"></span></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar-lg bg-light d-flex align-items-center justify-content-center rounded">
                                                <iconify-icon icon="solar:refresh-square-bold" class="fs-28 text-primary"></iconify-icon>
                                            </div>

                                            <div>
                                                <p class="text-dark fw-medium fs-12 mb-0">
                                                    <span id="estado"></span>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end receta-header-actions">
                                    <button type="button" class="btn btn-dark btn-icon" data-bs-toggle="modal" data-bs-target="#cliente-modal" data-bs-title="Cliente" data-bs-placement="bottom"><i class="ti ti-user-circle fs-18"></i></button>
                                    <?php if ($puedeGestionarCategoriasReceta): ?>
                                    <button type="button" class="btn btn-dark btn-icon" data-bs-toggle="modal" data-bs-target="#info-categoria-modal" data-bs-title="Márgen" data-bs-placement="bottom"><i class="ti ti-box fs-18"></i></button>
                                    <?php endif; ?>
                                    <?php if ($puedeGestionarDatosCliente): ?>
                                    <button type="button" class="btn btn-dark btn-icon" data-bs-toggle="modal" data-bs-target="#condiciones-modal" data-bs-title="Datos comerciales" data-bs-placement="bottom"><i class="ti ti-clipboard-text fs-18"></i></button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-dark btn-icon" data-bs-toggle="modal" data-bs-target="#info-header-modal" data-bs-title="Buscar items" data-bs-placement="bottom"><i class="ti ti-search fs-18"></i></button>
                                    <button type="button" class="btn btn-dark btn-icon" id="btnObservacion" data-bs-toggle="tooltip" data-bs-title="Observación" data-bs-placement="bottom"><i class="ti ti-message-circle fs-18"></i></button>
                                    <button type="button" class="btn btn-dark btn-icon js-navigate" data-href="receta_list.php" data-bs-title="Volver" data-bs-placement="bottom"><i class="ti ti-corner-up-left-double fs-18"></i> </button>
                                </div>
                            </div>
                            <form class="needs-validation form-receta" novalidate="" data-user-cargo="<?= (int)$_SESSION['session_cargo'] ?>">
                                <div class="card-body p-0">
                                    <div id="alertPrecioCambio" class="alert alert-warning m-2 d-none" role="alert"></div>
                                    <div class="bg-success bg-opacity-10 py-1 text-center">
                                        <p class="m-0"><b id="total_item">0</b> item(s) agregados</p>
                                    </div>
                                    <div class="border border-dashed p-2 rounded text-center isadmin">
                                        <div class="row">
                                            <div class="col-lg-3 col-6 border-end">
                                                <p class="text-muted fw-medium fs-14 mb-0"><span class="text-dark">SubTotal S/. </span> <span id="total_soles">0.00</span></p>
                                            </div>
                                            <div class="col-lg-3 col-6 border-end">
                                                <p class="text-muted fw-medium fs-14 mb-0"><span class="text-dark">SubTotal $ </span> <span id="total_dolares">0.00</span></p>
                                            </div>

                                            <div class="col-lg-3 col-6 border-end">
                                                <p class="tipo-cambio-highlight text-muted fw-medium fs-12 mb-1">
                                                    <span class="tipo-cambio-label">Tipo de Cambio SUNAT (Venta)</span>
                                                    <span id="tipo_cambio_sunat" class="external-event fc-event bg-warning-subtle text-warning-emphasis tipo-cambio-pulse">0.000</span>
                                                    <button type="button" class="btn btn-sm btn-outline-secondary ms-2" id="btnEditTipoCambio" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="Editar tipo de cambio"><i class="ti ti-edit"></i></button>
                                                    <input type="number" step="0.001" id="tipo_cambio_input" class="form-control form-control-sm d-none receta-tipo-cambio-input">
                                                </p>
                                            </div>
                                            
                                            <div class="col-lg-3 col-12">
                                                <p class="text-muted fw-medium fs-14 mb-0"><iconify-icon icon="solar:dollar-minimalistic-outline" class="text-success"></iconify-icon> <span class="text-dark">Total $</span> <span id="total_peru_dolares">0.00</span></p>
                                                <?php if ($puedeGestionarCategoriasReceta): ?>
                                                <p class="text-muted fw-medium fs-14 mb-0">Total + Margen $: <span id="totalFormulaDolaresResumen">0.00</span></p>
                                                <p class="text-muted fw-medium fs-14 mb-0">Margen $: <span id="totalMargenFormulaDolaresResumen">0.00</span></p>
                                                <p class="text-muted fw-medium fs-14 mb-0">Margen promedio: <span id="margenPromedioFormulaResumen">0.00%</span></p>
                                                <?php endif; ?>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="px-2 py-2 border-bottom">
                                        <div class="input-group input-group-sm" style="max-width: 420px;">
                                            <span class="input-group-text"><i class="ti ti-search"></i></span>
                                            <input type="search" class="form-control" id="recetaSubcat1Search" placeholder="Buscar por subcategoría 1..." aria-label="Buscar items por subcategoría 1">
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-custom table-centered table-sm table-nowrap table-hover mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Item</th>
                                                    <th>Detalle</th>
                                                    <th>Tipo</th>
                                                    <th class="text-center">Cant.</th>
                                                    <th class="text-end <?= $ocultarPreciosReceta ? 'd-none' : '' ?>">Precio</th>
                                                    <th class="text-end <?= $ocultarPreciosReceta ? 'd-none' : '' ?>">Total</th>
                                                    <th class="text-center">Acción</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                
                                            </tbody>
                                        </table>
                                    </div> 
                                </div> 
                            
                                <div class="card-footer border-0">
                                    <div class="align-items-center justify-content-between row text-center text-sm-start">
                                        <div class="col-sm d-flex flex-column flex-sm-row align-items-center justify-content-center justify-content-sm-start gap-2">
                                            <div class="text-muted" id="pagination_info">
                                                Showing <span class="fw-semibold" id="pagination_from">1</span> of <span class="fw-semibold" id="pagination_to">15</span> Results
                                            </div>
                                            <div class="d-flex align-items-center gap-1">
                                                <label for="pagination_page_size" class="text-muted mb-0">Mostrar</label>
                                                <select id="pagination_page_size" class="form-select form-select-sm w-auto" aria-label="Cantidad de ítems por página">
                                                    <option value="15" selected>15</option>
                                                    <option value="20">20</option>
                                                    <option value="30">30</option>
                                                    <option value="50">50</option>
                                                </select>
                                                <span class="text-muted">items</span>
                                            </div>
                                        </div>
                                        <div class="col-sm-auto mt-3 mt-sm-0" id="pagination_wrapper">
                                            <ul class="pagination pagination-boxed pagination-sm mb-0 justify-content-center" id="pagination_list">
                                                <li class="page-item disabled">
                                                    <a href="#" class="page-link"><i class="ti ti-chevron-left"></i></a>
                                                </li>
                                                <li class="page-item active">
                                                    <a href="#" class="page-link">1</a>
                                                </li>
                                                <li class="page-item">
                                                    <a href="#" class="page-link"><i class="ti ti-chevron-right"></i></a>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="col-sm-auto mt-3 mt-sm-0">
                                            <button type="button" class="btn btn-warning btn-icon me-1" id="btnReloadPrecios" data-bs-toggle="tooltip" data-bs-title="Sincronizar precios actualizados">
                                                <i class="ti ti-refresh"></i>
                                            </button>
                                            <button type="submit" class="btn btn-success btn-icon">
                                                <i class="ti ti-device-floppy"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                        <!-- Observación Modal -->
                                        <div id="observacionModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="observacionModalLabel" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="observacionModalLabel">Observación de la receta</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="mb-2">
                                                            <label class="form-label">Observación (máx. 300 caracteres)</label>
                                                            <textarea id="observacionText" class="form-control" rows="4" maxlength="300" placeholder="Escribe una observación..."></textarea>
                                                        </div>
                                                        <div class="text-muted fs-12">Máximo 300 caracteres.</div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
                                                        <button type="button" class="btn btn-primary" id="btnSaveObservacion">Guardar</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                            </form>
                        </div>
                    </div>
                </div>
            <!-- End page-container-->                                  
            </div>
            <?php include ROOT . '/layout/footer.html'; ?>
        </div>
    </div>

    <div id="info-header-modal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="info-header-modalLabel" aria-hidden="true">
        <div class="modal-dialog receta-modal-dialog-wide">
            <div class="modal-content">
                <div class="modal-header text-bg-info border-0">
                    <h4 class="modal-title" id="info-header-modalLabel">
                        Buscar item para agregar a la receta
                    </h4>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Base</label>
                            <select id="filterBase" class="form-select">
                                <option value="">-- Seleccione --</option>
                            </select>
                        </div>

                        <div class="col-md-3 mb-3">
                            <label class="form-label">Categoria</label>
                            <select id="categoria" class="form-select" disabled>
                                <option value="">-- Seleccione --</option>
                            </select>
                        </div>

                        <div class="col-md-3 mb-3">
                            <label class="form-label">Sub Categoria 1</label>
                            <select id="subCat1" class="form-select" disabled>
                                <option value="">-- Seleccione --</option>
                            </select>
                        </div>

                        <div class="col-md-3 mb-3">
                            <label class="form-label">Sub Categoria 2</label>
                            <select id="subCat2" class="form-select" disabled>
                                <option value="">-- Seleccione --</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <div id="productoFiltersWrap" class="row d-none">
                                <div class="col-md-6 mb-1">
                                    <select id="filterMarca" class="form-select" disabled data-choices data-search-enabled="true" data-search-placeholder-value="Buscar marca...">
                                        <option value="">-- Seleccione Marca --</option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-1">
                                    <select id="filterModelo" class="form-select" disabled data-choices data-search-enabled="true" data-search-placeholder-value="Buscar modelo...">
                                        <option value="">-- Seleccione Modelo --</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <div>
                                    <label class="form-label mb-0">Items disponibles</label>
                                    <span class="text-muted fs-12 d-block">Selecciona un item desde la tabla para agregarlo a la receta.</span>
                                </div>
                                <span class="badge bg-light text-dark" id="itemsResultCount">0 resultados</span>
                            </div>
                            <div class="table-responsive receta-items-table-wrap">
                                <table class="table table-sm table-hover align-middle mb-0 receta-items-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Item</th>
                                            <th class="text-center">Cant.</th>
                                            <th class="text-end <?= $ocultarPreciosReceta ? 'd-none' : '' ?>">Precio</th>
                                            <th class="text-center">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody id="recetaItemsTableBody">
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">Selecciona Base, Categoria y Sub Categorias para cargar los items.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div id="cliente-modal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="cliente-modalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header text-bg-primary border-0">
                    <h4 class="modal-title" id="cliente-modalLabel">Información del cliente</h4>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-lg-6">
                            <label class="form-label">RUC</label>
                            <input type="text" class="form-control" id="clienteRuc" maxlength="11" inputmode="numeric">
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label">Nombre (Razón Social de la Empresa)</label>
                            <input type="text" class="form-control" id="clienteRazonSocial">
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label">Nombre completo</label>
                            <input type="text" class="form-control" id="clienteNombreCompleto">
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label">Correo</label>
                            <input type="email" class="form-control" id="clienteCorreo">
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label">Celular</label>
                            <input type="text" class="form-control" id="clienteCelular" maxlength="9" minlength="9" pattern="[0-9]{9}" inputmode="numeric">
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label">Motivo</label>
                            <input type="text" class="form-control" id="clienteMotivo">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Dirección</label>
                            <textarea class="form-control" id="clienteDireccion" rows="3"></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-primary" id="btnGuardarCliente">Guardar cliente</button>
                </div>
            </div>
        </div>
    </div>

    <?php if ($puedeGestionarCategoriasReceta): ?>
    <div id="info-categoria-modal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="info-categoria-modalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header text-bg-warning border-0">
                    <h4 class="modal-title" id="info-categoria-modalLabel">
                        Márgenes por categoría
                    </h4>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div id="alertCategoriaReceta" class="alert alert-info d-none" role="alert"></div>

                    <div class="table-responsive receta-margenes-table-wrap">
                        <table class="table table-sm table-hover align-middle mb-0 receta-margenes-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Categoría</th>
                                    <th class="text-end">Cantidad</th>
                                    <th class="text-end">Subtotal</th>
                                    <th class="text-end">Margen %</th>
                                    <th class="text-end">Total Fórmula</th>
                                    <th class="text-end">Markup</th>
                                </tr>
                            </thead>
                            <tbody id="recetaCategoriaTableBody">
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Abre el modal para cargar las categorías.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <div class="me-auto d-flex align-items-center gap-4 flex-wrap">
                        <div class="small text-muted fw-semibold">Total + Margen $: <span id="totalFormulaDolares">0.00</span></div>
                        <div class="small text-muted fw-semibold">Margen $: <span id="totalMargenFormulaDolares">0.00</span></div>
                        <div class="small text-muted fw-semibold">Margen promedio: <span id="margenPromedioFormula">0.00%</span></div>
                    </div>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-warning" id="btnGuardarRecetaCategoria">Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <div id="categoria-detalle-modal" class="modal fade" tabindex="-1" aria-labelledby="categoria-detalle-modalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable receta-detalle-modal-dialog">
            <div class="modal-content">
                <div class="modal-header text-bg-info border-0">
                    <h4 class="modal-title" id="categoria-detalle-modalLabel">Detalle de categoría</h4>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive receta-categoria-detalle-wrap">
                        <table class="table table-sm table-hover align-middle mb-0 receta-categoria-detalle-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Nombre</th>
                                    <th>Descripción</th>
                                    <th>Marca</th>
                                    <th class="text-end">Cantidad</th>
                                    <th class="text-end">Precio</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody id="categoriaDetalleTableBody">
                                <tr><td colspan="6" class="text-center text-muted py-4">Selecciona una categoría.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($puedeGestionarDatosCliente): ?>
    <div id="condiciones-modal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="condiciones-modalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header text-bg-secondary border-0">
                    <h4 class="modal-title" id="condiciones-modalLabel">Datos comerciales</h4>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-lg-4">
                            <label class="form-label" for="vendedor">Vendedor</label>
                            <input type="text" class="form-control" id="vendedor" maxlength="150" placeholder="Nombre del vendedor" <?= $esCargoVendedor ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label" for="vendedorCorreo">Email vendedor</label>
                            <input type="email" class="form-control" id="vendedorCorreo" maxlength="150" placeholder="correo@empresa.com" <?= $esCargoVendedor ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label" for="vendedorTelefono">Teléfono vendedor</label>
                            <input type="text" class="form-control" id="vendedorTelefono" maxlength="50" placeholder="Ej. 987654321" <?= $esCargoVendedor ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label" for="tiempoEntrega">Tiempo de entrega</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="tiempoEntrega" min="1" max="999" step="1" placeholder="Ej. 15">
                                <select class="form-select receta-datos-comerciales-unidad" id="tiempoEntregaUnidad">
                                    <option value="dias">días</option>
                                    <option value="semanas">semanas</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label" for="cantidadItemsReceta">Cantidad Items</label>
                            <input type="number" class="form-control" id="cantidadItemsReceta" min="1" max="5000" step="1" placeholder="Ej. 10">
                        </div>
                        <div class="col-lg-12">
                            <label class="form-label" for="descripcionReceta">Descripción</label>
                            <textarea class="form-control" id="descripcionReceta" maxlength="500" rows="3" placeholder="Escriba la descripción de la receta"></textarea>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label" for="condicionesPago">Condiciones de pago</label>
                            <textarea class="form-control" id="condicionesPago" rows="3" maxlength="200" placeholder="Ej. 50% adelanto, 50% contra entrega" <?= $esCargoCoordinador ? 'readonly' : '' ?>></textarea>
                            <?php if ($esCargoCoordinador): ?><div class="form-text"><i class="ti ti-lock me-1"></i>Solo Administrador puede modificar las condiciones de pago.</div><?php endif; ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="observacionesComerciales">Observaciones</label>
                            <textarea class="form-control" id="observacionesComerciales" rows="3" maxlength="500" placeholder="Observaciones de la receta"></textarea>
                        </div>
                        <div class="col-12">
                            <div class="commercial-conditions-box">
                                <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2">
                                    <div class="commercial-conditions-title mb-0">Condiciones Económicas por Suspensión de Servicio:</div>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="condicionesEconomicasVisible" <?= $esCargoCoordinador ? 'disabled' : '' ?>>
                                        <label class="form-check-label" for="condicionesEconomicasVisible">Mostrar en oferta</label>
                                    </div>
                                </div>
                                <p class="commercial-conditions-text">
                                    En caso de que el servicio sea pausado o suspendido por un periodo superior a
                                    <span class="commercial-days-input">
                                        <input type="number" class="form-control form-control-sm" id="condicionesEconomicasDias" min="1" max="999" step="1" placeholder="10" <?= $esCargoCoordinador ? 'readonly' : '' ?>>
                                        <span>días</span>
                                    </span>, debido a causas no imputables a nuestra empresa, y en concordancia con los principios generales establecidos, la propuesta inicial comercial perderá su vigencia. La reanudación del servicio estará sujeta a una reformulación de la oferta comercial que reconozca los costos directos e indirectos derivados de la postergación, tales como la reposición, adquisición o sustitución de materiales y componentes afectados por deterioro o caducidad, así como los costos de renovación de acreditaciones, homologaciones e inducciones del personal y demás requisitos técnicos o administrativos exigidos para la operatividad del proyecto.
                                </p>
                                <?php if ($esCargoCoordinador): ?>
                                    <div class="small text-muted mt-2"><i class="ti ti-lock me-1"></i>Los días y la opción “Mostrar en oferta” solo pueden ser modificados por Administración.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-secondary" id="btnGuardarCondiciones">Guardar datos</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php include ROOT . '/layout/theme.html'; ?>

    <script src="./assets/js/vendor.min.js"></script>
    <script src="./assets/js/app.js?v=1.7"></script>
    <script src="./assets/js/formUtils.js?v=2.1"></script>
    <script src="./assets/js/receta_form.js?v=4.8"></script>
    <script src="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/alertify.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/blueimp-md5/2.19.0/js/md5.min.js"></script>
</body>
</html>

