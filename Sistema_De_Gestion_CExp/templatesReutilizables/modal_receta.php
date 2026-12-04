<!-- Modal único reutilizable para detalle de consulta y receta -->
<div class="modal fade" id="modalReceta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <article class="modal-content border-0 shadow rounded-4">
            <header class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalRecetaTitulo"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </header>
            <div class="modal-body p-4">
                <p class="small text-muted mb-2 d-none" id="modalRecetaMeta"></p>
                <div class="row g-2 mb-3 small d-none" id="modalRecetaSignos">
                    <div class="col-3"><strong>Temperatura:</strong> <span id="recetaTemp"></span> °C</div>
                    <div class="col-3"><strong>SpO₂:</strong> <span id="recetaSpo2"></span>%</div>
                    <div class="col-3"><strong>Frec. Resp.:</strong> <span id="recetaFr"></span> rpm</div>
                    <div class="col-3"><strong>Pulso:</strong> <span id="recetaPulso"></span> lpm</div>
                </div>
                <p class="p-3 rounded-3 bg-light mb-3 small" id="modalRecetaDiagnostico"></p>
                <h6 class="fw-bold small mb-2">Medicamentos recetados</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Medicamento</th>
                                <th>Dosis</th>
                                <th>Frecuencia</th>
                                <th>Duración</th>
                            </tr>
                        </thead>
                        <tbody id="modalRecetaDetalles"></tbody>
                    </table>
                </div>
            </div>
        </article>
    </div>
</div>
