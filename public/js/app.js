// Interaksi antarmuka Sukamaju Digital: menu seluler, notifikasi, formulir dinamis, dan toggle kata sandi.
document.addEventListener('DOMContentLoaded', function () {
  // 1. Toggle menu sidebar pada tampilan seluler (mobile)
  const menuToggle = document.querySelector('.menu-toggle');
  const workspace = document.querySelector('.workspace');

  if (menuToggle && workspace) {
    menuToggle.addEventListener('click', function () {
      const isOpen = workspace.classList.toggle('is-menu-open');
      menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    workspace.addEventListener('click', function (event) {
      if (
        workspace.classList.contains('is-menu-open') &&
        !event.target.closest('.workspace-sidebar') &&
        !event.target.closest('.menu-toggle')
      ) {
        workspace.classList.remove('is-menu-open');
        menuToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // 2. Auto-sembunyikan alert/notifikasi setelah beberapa detik
  const alerts = document.querySelectorAll('.alert[role="status"]');
  alerts.forEach(function (alertEl) {
    setTimeout(function () {
      alertEl.style.transition = 'opacity 0.4s ease';
      alertEl.style.opacity = '0';
      setTimeout(function () {
        alertEl.remove();
      }, 420);
    }, 5000);
  });
});

// 3. Toggle tombol Lihat / Sembunyikan pada seluruh kolom input kata sandi
document.addEventListener('click', function (event) {
  const toggleBtn = event.target.closest('.password-toggle');
  if (!toggleBtn) return;

  const wrapper = toggleBtn.closest('.password-field-wrap');
  const input = wrapper ? wrapper.querySelector('input') : null;
  if (!input) return;

  const isVisible = input.type === 'text';
  input.type = isVisible ? 'password' : 'text';
  toggleBtn.textContent = isVisible ? 'Lihat' : 'Sembunyikan';
  toggleBtn.setAttribute('data-visible', isVisible ? '0' : '1');
  toggleBtn.setAttribute(
    'aria-label',
    isVisible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi'
  );
});