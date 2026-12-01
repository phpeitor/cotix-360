document.addEventListener("DOMContentLoaded", () => {
    function escHtml(s) { const d = document.createElement("div"); d.appendChild(document.createTextNode(String(s ?? ""))); return d.innerHTML; }

    const modal = document.getElementById("modalActividadesTracking");
    const body = document.getElementById("actividadesModalBody");
    if (!modal || !body) return;

    const btnGuardar = document.getElementById("btnGuardarActividades");
    const codEl = document.getElementById("actTrackingCod");
    const descEl = document.getElementById("actTrackingDescripcion");
    const numOcEl = document.getElementById("actTrackingNumOc");
    const nombreEl = document.getElementById("actTrackingNombre");
    const rucEl = document.getElementById("actTrackingRuc");
    const razonSocialEl = document.getElementById("actTrackingRazonSocial");
    const estadoEl = document.getElementById("actTrackingEstado");
    const countInfo = document.getElementById("actividades-count-info");
    const modalInstance = modal ? (bootstrap.Modal.getOrCreateInstance(modal)) : null;
    const iconBaseUrl = String(document.getElementById("table-gridjs")?.dataset.trackingIconUrl || "").trim().replace(/\/+$/, "");

    let trackingId = 0;

    document.addEventListener("click", (e) => {
        const btn = e.target.closest("[data-tracking-actividades]");
        if (!btn) return;

        trackingId = Number(btn.dataset.trackingId || 0);
        if (!trackingId) return;

        const cod = String(btn.dataset.trackingCod || "-");
        const estado = String(btn.dataset.trackingEstado || "abierto").trim();
        if (codEl) codEl.textContent = cod;
        actualizarEstado(estado);
        if (rucEl) rucEl.textContent = "-";
        if (razonSocialEl) razonSocialEl.textContent = "-";

        resetForm();
        cargarActividades(trackingId, estado);
        modalInstance?.show();
    });

    body.addEventListener("change", async (e) => {
        const check = e.target.closest("input.act-check");
        if (check) {
            const row = check.closest("tr");
            if (!row) return;
            const fecha = row.querySelector("input.act-fecha");
            const obs = row.querySelector("input.act-obs");
            [fecha, obs].forEach((input) => {
                if (input) input.disabled = !check.checked;
            });
            const color = row.querySelector("input.act-color");
            if (!check.checked) {
                if (fecha) fecha.value = "";
                if (obs) obs.value = "";
                if (color?.value.toLowerCase() === "#22c55e") color.value = "#facc15";
                if (color) color.disabled = false;
            }
            actualizarInfo();
        }

        const fechaInput = e.target.closest("input.act-fecha");
        if (fechaInput) {
            const row = fechaInput.closest("tr");
            const color = row?.querySelector("input.act-color");
            if (color && fechaInput.value) {
                color.value = "#22c55e";
                color.disabled = false;
            } else if (color) {
                if (color.value.toLowerCase() === "#22c55e") color.value = "#facc15";
                color.disabled = false;
            }
        }

        const colorInput = e.target.closest("input.act-color");
        if (colorInput) await guardarColorActividad(colorInput);
    });

    btnGuardar?.addEventListener("click", async () => {
        const registradas = recogerActividades();
        const fasesRegistradas = new Set(registradas.filter(a => a.completada).map((a) => a.fase));

        if (!fasesRegistradas.has("Inicio")) {
            alertify.warning("Debe registrar al menos una actividad de la fase Inicio");
            return;
        }

        btnGuardar.disabled = true;
        try {
            const fd = new FormData();
            fd.append("tracking_id", String(trackingId));
            fd.append("descripcion", String(descEl?.value || "").trim());
            fd.append("num_oc", String(numOcEl?.value || "").trim());
            fd.append("nombre", String(nombreEl?.value || "").trim());
            registradas.forEach((act, index) => {
                fd.append(`actividades[${index}][fase]`, act.fase);
                fd.append(`actividades[${index}][actividad]`, act.actividad);
                fd.append(`actividades[${index}][fecha]`, act.fecha);
                fd.append(`actividades[${index}][observacion]`, act.observacion);
                fd.append(`actividades[${index}][color]`, act.color);
                fd.append(`actividades[${index}][completada]`, act.completada ? "1" : "0");
                fd.append(`actividades[${index}][cambiada]`, act.cambiada ? "1" : "0");
            });

            const res = await fetch("controller/tracking/save_actividades_tracking.php", {
                method: "POST",
                body: fd,
            });

            const ct = res.headers.get("content-type") || "";
            const json = ct.includes("application/json")
                ? await res.json()
                : { success: false, message: await res.text() };

            if (json.success) {
                alertify.success("Actividades guardadas correctamente");
                modalInstance?.hide();
                document.getElementById("btn_buscar")?.click();
            } else {
                alertify.error("Alerta: " + String(json.message || "No se pudo guardar."));
            }
        } catch (err) {
            console.error(err);
            alertify.error("Fallo de red o excepción, revisa consola");
        } finally {
            btnGuardar.disabled = false;
        }
    });

    function resetForm() {
        if (descEl) { descEl.value = ""; descEl.disabled = false; }
        if (numOcEl) { numOcEl.value = ""; numOcEl.disabled = false; }
        if (nombreEl) { nombreEl.value = ""; nombreEl.disabled = false; }
        body.querySelectorAll("input.act-check").forEach((check) => {
            check.checked = false;
            check.disabled = false;
            const row = check.closest("tr");
            if (!row) return;
            const fecha = row.querySelector("input.act-fecha");
            const obs = row.querySelector("input.act-obs");
            if (fecha) { fecha.value = ""; fecha.disabled = true; }
            if (obs) { obs.value = ""; obs.disabled = true; }
            const colorInput = row.querySelector("input.act-color");
            if (colorInput) {
                colorInput.value = "#facc15";
                colorInput.dataset.savedColor = "#facc15";
                colorInput.disabled = false;
            }
        });
        actualizarInfo();
    }

    async function cargarActividades(id, estado) {
        try {
            const res = await fetch(`controller/tracking/table_actividades_tracking.php?tracking_id=${id}`);
            const json = await res.json();

            if (!json.success) {
                alertify.error("Alerta: " + String(json.message || "No se pudieron cargar las actividades."));
                return;
            }

            const registradas = json.actividades || [];
            const colores = new Map((json.colores || []).map(item => [`${item.fase}|${item.actividad}`, item]));
            const cerrado = String(json.tracking?.estado || estado).trim().toLowerCase() === "cerrado";
            if (descEl) descEl.value = json.descripcion || "";
            if (numOcEl) numOcEl.value = json.num_oc || "";
            if (nombreEl) nombreEl.value = json.tracking?.nombre || "";
            if (rucEl) rucEl.textContent = json.tracking?.ruc || "-";
            if (razonSocialEl) razonSocialEl.textContent = json.tracking?.razon_social_empresa || "-";
            if (json.tracking?.estado) actualizarEstado(json.tracking.estado);
            if (cerrado && descEl) descEl.disabled = true;
            else if (descEl) descEl.disabled = false;
            if (numOcEl) numOcEl.disabled = cerrado;
            if (nombreEl) nombreEl.disabled = cerrado;
            const popup = new Map(registradas.map((a) => [
                `${a.fase}|${a.actividad}`,
                a
            ]));

            body.querySelectorAll("input.act-check").forEach((check) => {
                const key = `${check.dataset.fase}|${check.dataset.actividad}`;
                const row = check.closest("tr");
                const colorInput = row?.querySelector("input.act-color");
                const colorInfo = colores.get(key);
                const saved = popup.get(key);
                if (colorInput) {
                    const color = colorInfo?.color || (saved?.fecha ? "#22c55e" : "#facc15");
                    colorInput.value = color;
                    colorInput.dataset.savedColor = color;
                    colorInput.disabled = cerrado;
                }
                const guardadoPor = row?.querySelector(".act-guardado-por");
                if (guardadoPor) guardadoPor.textContent = saved?.guardado_por || colorInfo?.actualizado_por || "-";
                if (!saved) return;

                if (!row) return;

                check.checked = true;
                const fecha = row.querySelector("input.act-fecha");
                const obs = row.querySelector("input.act-obs");
                if (fecha) { fecha.value = saved.fecha || ""; fecha.disabled = cerrado || false; }
                if (obs) { obs.value = saved.observacion || ""; obs.disabled = cerrado || false; }
                if (cerrado) check.disabled = true;
            });

            body.querySelectorAll("input.act-check").forEach((check) => {
                const row = check.closest("tr");
                if (row) row.dataset.originalState = JSON.stringify(estadoActividad(check));
            });

            if (cerrado) {
                body.querySelectorAll("input.act-check:not(:checked)").forEach((check) => {
                    check.disabled = true;
                });
                if (btnGuardar) btnGuardar.disabled = true;
            } else {
                if (btnGuardar) btnGuardar.disabled = false;
            }

            actualizarInfo();
        } catch (err) {
            console.error(err);
            alertify.error("Fallo de red al cargar actividades");
        }
    }

    function actualizarEstado(estado) {
        if (!estadoEl) return;
        const cerrado = String(estado).trim().toLowerCase() === "cerrado";
        estadoEl.textContent = cerrado ? "Cerrado" : "Abierto";
        estadoEl.classList.toggle("is-closed", cerrado);
        estadoEl.classList.toggle("is-open", !cerrado);
    }

    async function guardarColorActividad(colorInput) {
        const check = colorInput.closest("tr")?.querySelector("input.act-check");
        if (!check || !trackingId) return;

        const colorAnterior = colorInput.dataset.savedColor || "#facc15";
        const fd = new FormData();
        fd.append("tracking_id", String(trackingId));
        fd.append("fase", check.dataset.fase || "");
        fd.append("actividad", check.dataset.actividad || "");
        fd.append("color", colorInput.value);

        colorInput.disabled = true;
        try {
            const res = await fetch("controller/tracking/save_color_actividad.php", {
                method: "POST",
                body: fd
            });
            const json = await res.json();
            if (!res.ok || !json.success) throw new Error(json.message || "No se pudo guardar el color");
            colorInput.dataset.savedColor = json.color || colorInput.value;
            colorInput.value = colorInput.dataset.savedColor;
            colorInput.title = "Color guardado";
            const row = colorInput.closest("tr");
            const check = row?.querySelector("input.act-check");
            if (row && check) {
                let originalState = {};
                try { originalState = JSON.parse(row.dataset.originalState || "{}"); } catch (_) {}
                originalState.color = colorInput.dataset.savedColor.toLowerCase();
                row.dataset.originalState = JSON.stringify(originalState);
            }
            const guardadoPor = row?.querySelector(".act-guardado-por");
            if (guardadoPor && json.guardado_por) guardadoPor.textContent = json.guardado_por;
        } catch (error) {
            colorInput.value = colorAnterior;
            alertify.error(error.message || "Error al guardar el color");
        } finally {
            colorInput.disabled = String(estadoEl?.textContent || "").toLowerCase() === "cerrado";
        }
    }

    function estadoActividad(check) {
        const row = check.closest("tr");
        return {
            completada: Boolean(check.checked),
            fase: check.dataset.fase || "",
            actividad: check.dataset.actividad || "",
            fecha: row?.querySelector("input.act-fecha")?.value || "",
            observacion: row?.querySelector("input.act-obs")?.value.trim() || "",
            color: row?.querySelector("input.act-color")?.value.toLowerCase() || "#facc15"
        };
    }

    function recogerActividades() {
        const result = [];

        body.querySelectorAll("input.act-check").forEach((check) => {
            const row = check.closest("tr");
            if (!row) return;
            const currentState = estadoActividad(check);
            let originalState = {};
            try { originalState = JSON.parse(row.dataset.originalState || "{}"); } catch (_) {}
            currentState.cambiada = ["completada", "fecha", "observacion", "color"]
                .some(key => currentState[key] !== originalState[key]);
            result.push(currentState);
        });

        return result;
    }

    function actualizarInfo() {
        const count = body.querySelectorAll("input.act-check:checked").length;
        if (countInfo) countInfo.textContent = `${count} actividad(es) registrada(s)`;
        actualizarProgreso();
    }

    function actualizarProgreso() {
        let progresoProyecto = 0;
        body.querySelectorAll(".tab-pane").forEach((pane) => {
            let aporteProyectoFase = 0;
            const pesoTotalFase = Number(pane.dataset.pesoFase || 0);

            pane.querySelectorAll("input.act-check:checked").forEach((check) => {
                const pesoProyectoActividad = Number(check.dataset.pesoProyecto || 0);
                progresoProyecto += pesoProyectoActividad;
                aporteProyectoFase += pesoProyectoActividad;
            });

            const progresoFase = pesoTotalFase > 0
                ? Math.min(100, (aporteProyectoFase / pesoTotalFase) * 100)
                : 0;
            const aporteLabel = pane.querySelector(".tracking-phase-contribution");
            const progresoLabel = pane.querySelector(".tracking-phase-progress-label");
            const barraFase = pane.querySelector(".tracking-phase-progress-bar");
            const trackFase = pane.querySelector(".tracking-phase-progress-track");

            if (aporteLabel) {
                aporteLabel.textContent = `${aporteProyectoFase.toFixed(2)}% de ${pesoTotalFase.toFixed(2)}% del proyecto`;
            }
            if (progresoLabel) {
                progresoLabel.textContent = `${progresoFase.toFixed(2)}% de fase`;
            }
            if (barraFase) {
                barraFase.style.width = `${progresoFase}%`;
            }
            if (trackFase) {
                trackFase.setAttribute("aria-valuenow", progresoFase.toFixed(2));
            }
        });

        progresoProyecto = Math.min(100, Math.max(0, progresoProyecto));
        const porcentaje = progresoProyecto.toFixed(2);
        const labelProyecto = document.getElementById("trackingProjectProgressLabel");
        const barraProyecto = document.getElementById("trackingProjectProgressBar");
        if (labelProyecto) labelProyecto.textContent = `${porcentaje}%`;
        if (barraProyecto) {
            barraProyecto.style.width = `${porcentaje}%`;
            barraProyecto.setAttribute("aria-valuenow", porcentaje);
            barraProyecto.parentElement?.setAttribute("aria-valuenow", porcentaje);
        }
    }

    document.addEventListener("click", async (e) => {
        const btn = e.target.closest("[data-cerrar-tracking]");
        if (!btn) return;

        const idTracking = String(btn.dataset.trackingId || "").trim();
        const codTracking = String(btn.dataset.trackingCod || "").trim();

        if (!idTracking) return;

        alertify.confirm(
            "Cerrar tracking",
            `¿Está seguro de cerrar el tracking ${codTracking}?`,
            async () => {
                try {
                    const fd = new FormData();
                    fd.append("tracking_id", idTracking);

                    const res = await fetch("controller/tracking/cerrar_tracking.php", {
                        method: "POST",
                        body: fd,
                    });

                    const ct = res.headers.get("content-type") || "";
                    const json = ct.includes("application/json")
                        ? await res.json()
                        : { ok: false, message: await res.text() };

                    if (json.ok) {
                        alertify.success("Tracking cerrado correctamente");
                        document.getElementById("btn_buscar")?.click();
                    } else {
                        alertify.error("Alerta: " + String(json.message || "No se pudo cerrar."));
                    }
                } catch (err) {
                    console.error(err);
                    alertify.error("Fallo de red o excepción, revisa consola");
                }
            },
            () => {}
        ).set({ title: "Cerrar tracking" });
    });

    const PHASES = [
        { name: 'Inicio', image: 'inicio.png' },
        { name: 'Planificación', image: 'planificacion.png' },
        { name: 'Fabricación', image: 'fabricacion.png' },
        { name: 'Instalación / Entrega', image: 'instalacion-entrega.png' },
        { name: 'Cierre', image: 'cierre.png' }
    ];

    function normalizeFase(fase) {
        return String(fase || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z]/g, '');
    }

    function faseImage(image) {
        if (!iconBaseUrl || !image) return "";
        return `${iconBaseUrl}/${encodeURIComponent(image)}`;
    }

    function renderFaseMarker(phase) {
        const url = faseImage(phase?.image);
        return url
            ? `<img src="${escHtml(url)}" alt="" loading="lazy">`
            : '<i class="ti ti-check"></i>';
    }

    function formatTimelineDate(str) {
        if (!str) return '';
        const d = new Date(str.replace(' ', 'T'));
        if (isNaN(d)) return str;
        return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
    }

    function timelineDateMarkup(str) {
        const fecha = formatTimelineDate(str);
        return fecha ? `<span class="act-fecha">${escHtml(fecha)}</span>` : '';
    }

    function colorHex(color) {
        const value = String(color || "").trim();
        return /^#[0-9a-f]{6}$/i.test(value) ? value : "#facc15";
    }

    function pintarIndicadoresTimeline(container) {
        container.querySelectorAll(".timeline-color-indicator").forEach(dot => {
            dot.style.backgroundColor = colorHex(dot.dataset.color);
        });
    }

    function renderTimelineModal(actividades) {
        const container = document.getElementById("trackingTimelineContainer");
        if (!container) return;
        container.innerHTML = '';

        if (!actividades || !actividades.length) {
            container.innerHTML = '<div class="alert alert-info">No hay actividades registradas.</div>';
            return;
        }

        const appendTimelineItem = (html) => {
            container.insertAdjacentHTML("beforeend", html);
            const item = container.lastElementChild;
            const activitiesList = item?.querySelector(".fase-actividades");
            if (!item?.classList.contains("active") || !activitiesList) return;

            activitiesList.classList.add("is-dataflow");
            activitiesList.querySelectorAll("li").forEach((activity, index) => {
                activity.style.setProperty("--activity-delay", `${Math.min(index, 6) * 220}ms`);
            });
        };

        const groups = new Map();
        actividades.forEach(a => {
            const key = normalizeFase(a.fase);
            if (!groups.has(key)) groups.set(key, { fase: a.fase, items: [] });
            groups.get(key).items.push(a);
        });

        let lastIdx = -1;
        PHASES.forEach((p, i) => {
            if (groups.has(normalizeFase(p.name))) lastIdx = i;
        });

        PHASES.forEach((p, i) => {
            const key = normalizeFase(p.name);
            const group = groups.get(key);
            if (!group) return;

            const cls = i < lastIdx ? 'completed' : (i === lastIdx ? 'active' : '');
            const fechas = group.items.map(a => a.fecha).filter(Boolean);
            const rango = fechas.length === 1
                ? formatTimelineDate(fechas[0])
                : (fechas.length > 1
                    ? formatTimelineDate(fechas[0]) + ' - ' + formatTimelineDate(fechas[fechas.length - 1])
                    : '');

            const itemsHtml = group.items.map(a => {
                let obs = a.observacion ? '<span class="act-obs">' + escHtml(a.observacion) + '</span>' : '';
                return '<li><span class="timeline-color-indicator" data-color="' + colorHex(a.color) + '"></span><div><span class="act-title">' + escHtml(a.actividad) + '</span>' + obs + '</div>' + timelineDateMarkup(a.fecha) + '</li>';
            }).join('');

            const html = `
                <div class="timeline-item ${cls}">
                    <div class="timeline-marker">${renderFaseMarker(p)}</div>
                    <div class="timeline-content">
                        ${rango ? `<span class="date">${escHtml(rango)}</span>` : ''}
                        <h3 class="title">${escHtml(group.fase)}</h3>
                        <ul class="fase-actividades">${itemsHtml}</ul>
                    </div>
                </div>`;

            appendTimelineItem(html);
        });

        groups.forEach(group => {
            const key = normalizeFase(group.fase);
            if (PHASES.some(p => normalizeFase(p.name) === key)) return;

            const itemsHtml = group.items.map(a => {
                return '<li><span class="timeline-color-indicator" data-color="' + colorHex(a.color) + '"></span><div><span class="act-title">' + escHtml(a.actividad) + '</span></div>' + timelineDateMarkup(a.fecha) + '</li>';
            }).join('');

            const html = `
                <div class="timeline-item completed">
                    <div class="timeline-marker"><i class="ti ti-check"></i></div>
                    <div class="timeline-content">
                        <span class="date">${escHtml(group.fase)}</span>
                        <h3 class="title">${escHtml(group.fase)}</h3>
                        <ul class="fase-actividades">${itemsHtml}</ul>
                    </div>
                </div>`;

            appendTimelineItem(html);
        });

        pintarIndicadoresTimeline(container);
    }

    const timelineModalEl = document.getElementById("modalTimelineTracking");
    const timelineModal = timelineModalEl ? bootstrap.Modal.getOrCreateInstance(timelineModalEl) : null;

    document.addEventListener("click", async (e) => {
        const btn = e.target.closest("[data-tracking-timeline]");
        if (!btn) return;

        const idTracking = String(btn.dataset.trackingId || "").trim();
        const codPublicoCompleto = String(btn.dataset.trackingCodPublico || btn.dataset.trackingCod || "").trim();
        if (!idTracking) return;

        const codEl = document.getElementById("timelineTrackingCod");
        if (codEl) codEl.textContent = codPublicoCompleto;

        const container = document.getElementById("trackingTimelineContainer");
        if (container) {
            container.innerHTML = '<div class="text-center py-3"><div class="spinner-border text-primary" role="status"></div></div>';
        }

        timelineModal?.show();

        try {
            const res = await fetch("controller/tracking/table_actividades_tracking.php?tracking_id=" + idTracking);
            const json = await res.json();
            if (json.success) {
                const colors = new Map((json.colores || []).map(item => [`${item.fase}|${item.actividad}`, item.color]));
                const activities = (json.actividades || []).map(item => ({
                    ...item,
                    color: colors.get(`${item.fase}|${item.actividad}`) || "#facc15"
                }));
                renderTimelineModal(activities);
            } else {
                if (container) container.innerHTML = '<div class="alert alert-danger">' + escHtml(json.message || 'Error al cargar') + '</div>';
            }
        } catch (err) {
            console.error(err);
            if (container) container.innerHTML = '<div class="alert alert-danger">Fallo de red al cargar timeline.</div>';
        }
    });
});
