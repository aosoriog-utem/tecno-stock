</main>
<?php if (usuario_actual()): ?>
</div>

<div class="modal fade" id="modal-confirmar" tabindex="-1" aria-labelledby="modal-confirmar-titulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body">
                <div class="confirm-icon"><i class="bi bi-exclamation-lg"></i></div>
                <h2 class="h5 mb-2" id="modal-confirmar-titulo">¿Confirmar acción?</h2>
                <p class="text-secondary mb-0" id="modal-confirmar-texto"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="confirmar-ok">Confirmar</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/validaciones.js?v=2"></script>
</body>
</html>
