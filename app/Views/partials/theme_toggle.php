<?php
/* Metode Modular View Partial yang dipanggil ulang via view('partials/theme_toggle') disertai operator null coalescing (??), sanitasi esc(), atribut aksesibilitas ARIA, dan kelas ko-tap-target >= 44px dari materi Teori P11 (Modularitas View MVC), Praktikum P9 (Touch Target RWD), dan Praktikum P10 (Bootstrap Utilities), berfungsi menyediakan tombol pengalih mode gelap dan mode terang putih-hijau di seluruh header aplikasi. */
$showLabelDesktopOnly = $showLabelDesktopOnly ?? false;
$extraBtnClass        = $extraBtnClass ?? '';
?>
<button
    type="button"
    class="ko-btn-theme ko-tap-target <?= esc($extraBtnClass) ?>"
    data-theme-toggle
    aria-pressed="false"
    aria-label="Ganti ke mode terang"
    title="Ganti ke Mode Terang"
>
    <i class="bi bi-sun-fill" data-theme-icon aria-hidden="true"></i>
    <span class="<?= $showLabelDesktopOnly ? 'd-none d-sm-inline' : '' ?>" data-theme-label>Terang</span>
</button>
