// Shared UI interactions preserving Google Stitch design behavior

function togglePassword() {
  const input = document.getElementById('password');
  const icon = document.getElementById('eye-icon');
  if (!input || !icon) return;
  if (input.type === 'password') {
    input.type = 'text';
    icon.textContent = 'visibility_off';
  } else {
    input.type = 'password';
    icon.textContent = 'visibility';
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const flash = document.getElementById('flash-banner');
  if (flash && !flash.dataset.sticky) {
    setTimeout(() => {
      flash.classList.add('opacity-0', 'transition-opacity', 'duration-300');
      setTimeout(() => flash.remove(), 320);
    }, 5000);
  }
});
