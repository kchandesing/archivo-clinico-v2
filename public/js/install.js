document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('toggleMasterKeyBtn');
    const masterInput = document.getElementById('master_key');
    const eyeIcon = document.getElementById('eyeIcon');

    if (toggleBtn && masterInput && eyeIcon) {
        toggleBtn.addEventListener('click', function (e) {
            e.preventDefault();
            const isPassword = masterInput.type === 'password';
            masterInput.type = isPassword ? 'text' : 'password';
            eyeIcon.className = isPassword ? 'ti ti-eye-off' : 'ti ti-eye';
        });
    }

    const installerForm = document.getElementById('installerForm');
    const btnSubmit = document.getElementById('btnSubmit');

    if (installerForm && btnSubmit) {
        installerForm.addEventListener('submit', function () {
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Aprovisionando PostgreSQL...';
        });
    }
});
