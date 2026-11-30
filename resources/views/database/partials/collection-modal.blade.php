{{-- resources/views/database/partials/collection-modal.blade.php --}}
<div class="modal fade" id="modalPart" tabindex="-1" aria-labelledby="modalTitle" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="partForm">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="POST">
            <input type="hidden" name="type" id="partType">
            <input type="hidden" id="editingItemId" value="">

            <div class="modal-content" style="background-color: var(--sbbl-blue-2, #1b2845); color: #fff; border: 3px solid #000; box-shadow: 8px 8px 0 #000; border-radius: 0 16px 0 16px;">
                <div class="modal-header bg-black" style="border-bottom: 3px solid var(--sbbl-gold, #ffd700);">
                    <h5 class="modal-title font-Oswald text-warning fs-3" id="modalTitle">AÑADIR PIEZA</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <div id="modalPartAlert" class="alert alert-danger d-none py-2 small fw-bold"></div>

                    <div class="mb-3">
                        <label for="partSelect" class="form-label text-info small text-uppercase fw-bold">Pieza *</label>
                        <select class="form-control select2-search" id="partSelect" name="part_id" style="width: 100%" required></select>
                    </div>

                    <div class="row g-3">
                        <div class="col-6">
                            <label for="weight" class="form-label text-info small text-uppercase fw-bold">Peso (g)</label>
                            <input type="number" class="form-control bg-black text-white border-secondary" name="weight" id="weight" step="0.01" min="0" max="200" placeholder="Ej: 35.42">
                        </div>
                        <div class="col-6">
                            <label for="quantity" class="form-label text-info small text-uppercase fw-bold">Cantidad *</label>
                            <input type="number" class="form-control bg-black text-white border-secondary" name="quantity" id="quantity" value="1" min="1" max="999" required>
                        </div>
                    </div>

                    <div class="mt-3 mb-3">
                        <label for="color" class="form-label text-info small text-uppercase fw-bold">Color / Acabado</label>
                        <input type="text" class="form-control bg-black text-white border-secondary" name="color" id="color" list="sbblColorPresets" placeholder="Ej: Stock, Rojo, Metal Coat, Dorado...">
                        <datalist id="sbblColorPresets">
                            <option value="Stock">
                            <option value="Rojo">
                            <option value="Azul">
                            <option value="Negro">
                            <option value="Blanco">
                            <option value="Dorado">
                            <option value="Verde">
                            <option value="Morado">
                            <option value="Metal Coat">
                            <option value="Clear">
                        </datalist>
                    </div>

                    <div class="mb-1">
                        <label for="comment" class="form-label text-info small text-uppercase fw-bold">Notas / Estado</label>
                        <textarea class="form-control bg-black text-white border-secondary" name="comment" id="comment" rows="2" maxlength="255" placeholder="Ej: Principal de torneo, desgastado, nuevo..."></textarea>
                    </div>
                </div>

                <div class="modal-footer bg-black justify-content-between" style="border-top: 2px solid #222;">
                    <button type="button" class="btn btn-outline-light btn-sm font-Oswald px-3" data-bs-dismiss="modal">CERRAR</button>
                    <div class="d-flex gap-2">
                        <button type="button" id="btnSaveAndContinue" class="btn btn-outline-info btn-sm font-Oswald px-3">
                            <i class="fas fa-forward me-1"></i> GUARDAR Y AÑADIR OTRA
                        </button>
                        <button type="submit" id="btnSavePart" class="btn btn-warning text-dark fw-bold font-Oswald px-4">
                            <i class="fas fa-save me-1"></i> GUARDAR
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
