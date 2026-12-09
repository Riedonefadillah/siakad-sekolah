/**
 * SIAKAD Sekolah - Interaksi Frontend Vanilla JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
  // 1. Toggle tampilkan / sembunyikan password pada halaman login
  const toggleBtn = document.getElementById('togglePasswordBtn');
  const passwordInput = document.getElementById('password');
  const toggleIcon = document.getElementById('togglePasswordIcon');

  if (toggleBtn && passwordInput instanceof HTMLInputElement && toggleIcon) {
    toggleBtn.addEventListener('click', function () {
      const isHidden = passwordInput.type === 'password';
      passwordInput.type = isHidden ? 'text' : 'password';
      toggleIcon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
  }

  // 2. Pengisian cepat akun demo pada halaman login
  const quickFillButtons = document.querySelectorAll('.quick-fill-btn');
  const usernameInput = document.getElementById('username');

  quickFillButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const userVal = btn.getAttribute('data-user') || '';
      const passVal = btn.getAttribute('data-pass') || '';
      if (usernameInput instanceof HTMLInputElement && passwordInput instanceof HTMLInputElement) {
        usernameInput.value = userVal;
        passwordInput.value = passVal;
        usernameInput.focus();
      }
    });
  });

  // 3. Validasi form Bootstrap 5
  const forms = document.querySelectorAll('.needs-validation');
  forms.forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (form instanceof HTMLFormElement && !form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    });
  });

  // 4. Sidebar mobile drawer
  const sidebar = document.getElementById('appSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
  const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');

  function openSidebar() {
    if (sidebar && backdrop) {
      sidebar.classList.add('open');
      backdrop.classList.add('show');
    }
  }

  function closeSidebar() {
    if (sidebar && backdrop) {
      sidebar.classList.remove('open');
      backdrop.classList.remove('show');
    }
  }

  if (sidebarToggleBtn) {
    sidebarToggleBtn.addEventListener('click', openSidebar);
  }
  if (sidebarCloseBtn) {
    sidebarCloseBtn.addEventListener('click', closeSidebar);
  }
  if (backdrop) {
    backdrop.addEventListener('click', closeSidebar);
  }

  // 5. Konfirmasi hapus global menggunakan form modal
  const deleteModalEl = document.getElementById('confirmDeleteModal');
  const deleteMessageEl = document.getElementById('confirmDeleteMessage');
  const deleteIdInput = document.getElementById('confirmDeleteId');
  const deleteActionInput = document.getElementById('confirmDeleteAction');
  const deleteForm = document.getElementById('confirmDeleteForm');

  document.querySelectorAll('[data-delete-id]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetId = btn.getAttribute('data-delete-id') || '';
      const targetLabel = btn.getAttribute('data-delete-label') || 'data ini';
      const targetAction = btn.getAttribute('data-delete-action') || 'delete';
      const formActionUrl = btn.getAttribute('data-delete-url') || window.location.pathname;

      if (deleteMessageEl) {
        deleteMessageEl.textContent = 'Apakah Anda yakin ingin menghapus "' + targetLabel + '"? Tindakan ini tidak dapat dibatalkan.';
      }
      if (deleteIdInput instanceof HTMLInputElement) {
        deleteIdInput.value = targetId;
      }
      if (deleteActionInput instanceof HTMLInputElement) {
        deleteActionInput.value = targetAction;
      }
      if (deleteForm instanceof HTMLFormElement) {
        deleteForm.action = formActionUrl;
      }

      const bsModal = window['bootstrap'] && deleteModalEl ? window['bootstrap'].Modal.getOrCreateInstance(deleteModalEl) : null;
      if (bsModal) {
        bsModal.show();
      }
    });
  });

  // 6. Auto-dismiss flash alert
  const flashAlert = document.getElementById('flashAlert');
  if (flashAlert) {
    window.setTimeout(function () {
      flashAlert.style.transition = 'opacity 250ms ease';
      flashAlert.style.opacity = '0';
      window.setTimeout(function () {
        flashAlert.remove();
      }, 260);
    }, 5000);
  }
});
