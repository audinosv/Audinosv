<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="confirmModalLabel">Confirmar Acción</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="confirmModalBody">
        <!-- El mensaje de confirmación se insertará aquí -->
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <a href="#" id="confirmButton" class="btn btn-danger">Confirmar</a>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var confirmModal = document.getElementById('confirmModal');
    confirmModal.addEventListener('show.bs.modal', function (event) {
        // Botón que disparó el modal
        var button = event.relatedTarget;
        // Extraer información de los atributos data-
        var message = button.getAttribute('data-bs-message');
        var confirmUrl = button.getAttribute('data-bs-confirm-url');

        // Actualizar el contenido del modal
        var modalBody = confirmModal.querySelector('#confirmModalBody');
        var confirmButton = confirmModal.querySelector('#confirmButton');

        modalBody.textContent = message;
        confirmButton.href = confirmUrl;
    });
});
</script>