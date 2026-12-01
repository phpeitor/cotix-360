<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once ROOT . '/controller/check_session.php';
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
    <link href="./assets/css/branding.css?v=1.10" rel="stylesheet" type="text/css" />
    <link href="./assets/css/cotizaciones.css?v=1.0" rel="stylesheet" type="text/css" />
    <link href="./assets/css/icons.min.css" rel="stylesheet" type="text/css" />
    <link href="./assets/css/receta_list.css?v=1.2" rel="stylesheet" type="text/css" />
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
                            <li class="breadcrumb-item"><a href="javascript: void(0);">Tables</a></li>
                            <li class="breadcrumb-item active">Recetas</li>
                        </ol>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-12">
                        <div class="card">
                            <div class="card-header border-bottom border-dashed d-flex justify-content-between align-items-center">
                                
                                <div class="mt-3 mt-sm-0">

                                    <form action="javascript:void(0);">
                                        <div class="row g-2 mb-0 align-items-center">
                                            
                                            <div class="col-sm-auto">
                                                <div class="input-group">
                                                    <input
                                                        type="text"
                                                        id="filterDate"
                                                        class="form-control"
                                                        data-provider="flatpickr"
                                                        data-date-format="d M Y"
                                                        data-range-date="true"
                                                    />
                                                    <span class="input-group-text bg-primary border-primary text-white">
                                                        <i class="ti ti-calendar fs-15"></i>
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="col-auto">
                                                <a href="#" id="btn_buscar" class="btn btn-sm rounded-pill btn-info"><i class="ti ti-search fs-22"></i> Buscar</a>
                                            </div>
                                        </div>
                                    </form>
                                </div>

                            </div>

                            <div class="card-body">
                                <div id="table-gridjs"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include ROOT . '/layout/footer.html'; ?>

        </div>
    </div>
    
    <!-- Info Header Modal -->
    <div id="info-header-modal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="info-header-modalLabel" aria-hidden="true">
        <div class="modal-dialog cotizacion-financiamiento-modal-dialog">
            <div class="modal-content">
                <div class="modal-header text-bg-info border-0">
                    <h4 class="modal-title" id="info-header-modalLabel">
                        Total 🇵🇪: <span id="modal-total-peru"></span>
                    </h4>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 align-items-center">

                        <!-- Tasa Anual -->
                        <div class="col-md-4">
                            <h6 class="text-muted fw-semibold mb-2 text-center">Tasa Anual</h6>
                            <div class="input-step border bg-body-secondary p-1 rounded-pill d-flex justify-content-center overflow-visible">
                                <button type="button" id="btn-anual-minus" class="minus bg-light text-dark border-0 rounded-circle fs-20 lh-1">-</button>
                                <input type="number" id="input-tasa-anual" class="text-dark text-center border-0 bg-body-secondary rounded tasa-anual-input" value="25" min="1" max="50" readonly />
                                <button type="button" id="btn-anual-plus" class="plus bg-light text-dark border-0 rounded-circle fs-20 lh-1">+</button>
                            </div>
                        </div>

                        <!-- Tasa Mensual -->
                        <div class="col-md-4">
                            <h6 class="text-muted fw-semibold mb-2 text-center">Tasa Mensual</h6>
                            <div class="d-flex gap-2 align-items-center justify-content-center">
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-success-subtle text-success rounded-circle fs-22">
                                        <iconify-icon icon="solar:banknote-2-bold-duotone"></iconify-icon>
                                    </span>
                                </div>
                                <h4 class="mb-0 fw-bold" id="display-tasa-mensual">-</h4>
                            </div>
                        </div>

                        <!-- Cuota -->
                        <div class="col-md-4">
                            <h6 class="text-muted fw-semibold mb-2 text-center">Cuota</h6>
                            <div class="d-flex gap-2 align-items-center justify-content-center">
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-warning-subtle text-warning rounded-circle fs-22">
                                        <iconify-icon icon="solar:wallet-money-bold-duotone"></iconify-icon>
                                    </span>
                                </div>
                                <h4 class="mb-0 fw-bold" id="display-cuota">-</h4>
                            </div>
                        </div>

                    </div>

                    <hr class="my-3" />

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle mb-0" id="tabla-financiamiento">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">Tiempo</th>
                                    <th class="text-end">Saldo</th>
                                    <th class="text-end">Amortización</th>
                                    <th class="text-end">Interés</th>
                                    <th class="text-end">Cuota</th>
                                </tr>
                            </thead>
                            <tbody id="financiamiento-body"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-info" id="btn-guardar-financiamiento">Guardar</button>
                </div>
            </div>
        </div>
    </div>
    <?php include ROOT . '/layout/theme.html'; ?>

    <div id="recetaVersionModal" class="modal fade" tabindex="-1" aria-labelledby="recetaVersionModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header text-bg-primary border-0">
                    <div>
                        <h5 class="modal-title" id="recetaVersionModalTitle"><i class="ti ti-copy me-2"></i>Duplicar receta</h5>
                        <small class="text-white-50">Elige si deseas una copia normal o una nueva versión correlativa.</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info d-none mb-3" id="recetaVersionLoading" role="status" aria-live="polite">
                        <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                        Cargando versiones de la receta…
                    </div>
                    <div class="d-grid gap-2 mb-3">
                        <label class="form-check border rounded-3 p-3 ps-5 mb-0">
                            <input class="form-check-input" type="radio" name="modoDuplicacionReceta" id="duplicacionNormal" value="normal" checked>
                            <span class="fw-semibold d-block">Duplicar normal</span>
                            <span class="text-muted small">Crea una copia independiente con los datos y productos como base.</span>
                        </label>
                        <label class="form-check border rounded-3 p-3 ps-5 mb-0">
                            <input class="form-check-input" type="radio" name="modoDuplicacionReceta" id="duplicacionVersion" value="version">
                            <span class="fw-semibold d-block">Crear versión correlativa</span>
                            <span class="text-muted small">Crea una revisión numerada dentro de la familia de recetas.</span>
                        </label>
                    </div>
                    <div class="d-none" id="recetaVersionOptions">
                        <div class="alert alert-info py-2 mb-3" id="recetaVersionNextInfo"></div>
                        <label class="form-label" for="recetaVersionSourceSelect">Versión que usarás como base</label>
                        <select class="form-select" id="recetaVersionSourceSelect"></select>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btnContinuarDuplicarReceta"><i class="ti ti-arrow-right me-1"></i>Continuar</button>
                </div>
            </div>
        </div>
    </div>

    <div id="success-alert-modal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-sm">
            <div class="modal-content modal-filled bg-success">
                <div class="modal-body p-4">
                    <div class="text-center">
                        <i class="ti ti-check h1"></i>
                        <h4 class="mt-2">CotixPDF!</h4>
                        <p class="mt-3">Congratulations! 🎉 Para continuar debe de ingresar un nombre a la receta.</p>
                        <input type="text" id="input-nombre-receta" class="form-control mt-2" placeholder="Nombre de la receta" maxlength="50" />
                        <div class="d-flex justify-content-center gap-2 mt-2">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn btn-secondary" id="btn-guardar-nombre-receta">Continuar</button>
                        </div>
                    </div>
                </div>
            </div><!-- /.modal-content -->
        </div><!-- /.modal-dialog -->
    </div><!-- /.modal -->

    <div id="oferta-pdf-modal" class="modal fade" tabindex="-1" aria-labelledby="ofertaPdfModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h4 class="modal-title mb-1" id="ofertaPdfModalLabel">Oferta comercial</h4>
                        <p class="text-muted mb-0">Selecciona los items y columnas que se imprimiran en la oferta.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="card border bg-light-subtle mb-3">
                        <div class="card-body py-3">
                            <div class="d-flex flex-wrap gap-3 align-items-center justify-content-between">
                                <span class="text-muted fs-13">Configura descripción y marca dentro de cada grupo.</span>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-light" id="btn-oferta-select-all">Seleccionar todo</button>
                                    <button type="button" class="btn btn-sm btn-light" id="btn-oferta-clear-all">Limpiar</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card border mb-3">
                        <div class="card-body py-3">
                            <h6 class="fw-semibold mb-2">Secciones adicionales de la oferta</h6>
                            <p class="text-muted small mb-2">Elige qué secciones incluir. La selección es independiente de los items seleccionados.</p>
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check"><input class="form-check-input oferta-seccion-check" type="checkbox" id="oferta-seccion-perneria" value="perneria_embalaje"><label class="form-check-label" for="oferta-seccion-perneria">Pernería, soportes, accesorios y embalaje</label></div>
                                <div class="form-check"><input class="form-check-input oferta-seccion-check" type="checkbox" id="oferta-seccion-servicios" value="servicios_ingenieria"><label class="form-check-label" for="oferta-seccion-servicios">Servicios de ingeniería y pruebas</label></div>
                                <div class="form-check"><input class="form-check-input oferta-seccion-check" type="checkbox" id="oferta-seccion-ingenieria" value="ingenieria_detalle"><label class="form-check-label" for="oferta-seccion-ingenieria">Ingeniería de detalle</label></div>
                                <div class="form-check"><input class="form-check-input oferta-seccion-check" type="checkbox" id="oferta-seccion-calidad" value="calidad"><label class="form-check-label" for="oferta-seccion-calidad">Calidad</label></div>
                            </div>
                        </div>
                    </div>
                    <div id="oferta-items-container"></div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <span class="text-muted me-auto" id="oferta-items-selected-count">0 items seleccionados</span>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-warning" id="btn-ofertar-receta">Ofertar</button>
                    <button type="button" class="btn btn-success" id="btn-generar-oferta-excel">Generar Excel</button>
                    <button type="button" class="btn btn-info" id="btn-generar-oferta-pdf">Generar PDF</button>
                </div>
            </div>
        </div>
    </div>

    <script src="./assets/js/vendor.min.js"></script>
    <script src="./assets/js/app.js"></script>
    <script src="./assets/js/gridjs.umd.js"></script>
    <script src="./assets/js/table-gridjs-receta.js?v=4.5"></script>
    <script src="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/alertify.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/blueimp-md5/2.19.0/js/md5.min.js"></script>
</body>


</html>
