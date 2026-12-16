<?php
/**
 * Metode Custom Pager Template CI4 memakai struktur kontrol alternatif foreach()/if/endif dan escaping atribut HTML esc(..., 'attr') pada komponen ul.pagination dari materi Teori P1 (Syntax Alternatif View), Teori P10 (Pagination SQL & Anti-XSS), dan Praktikum P10 (Komponen Pagination Bootstrap 5), berfungsi merender navigasi halaman Buku Kas sambil mempertahankan parameter filter GET.
 */
$pager->setSurroundCount(2);
?>
<nav aria-label="Navigasi Halaman Buku Kas">
    <ul class="pagination pagination-sm ko-pagination mb-0">
        <?php if ($pager->hasPrevious()) : ?>
            <li class="page-item">
                <a class="page-link" href="<?= esc($pager->getFirst(), 'attr') ?>" aria-label="Pertama">&laquo;</a>
            </li>
            <li class="page-item">
                <a class="page-link" href="<?= esc($pager->getPrevious(), 'attr') ?>" aria-label="Sebelumnya">&lsaquo;</a>
            </li>
        <?php endif ?>

        <?php foreach ($pager->links() as $link) : ?>
            <li class="page-item <?= $link['active'] ? 'active' : '' ?>">
                <a class="page-link" href="<?= esc($link['uri'], 'attr') ?>">
                    <?= esc((string) $link['title']) ?>
                </a>
            </li>
        <?php endforeach ?>

        <?php if ($pager->hasNext()) : ?>
            <li class="page-item">
                <a class="page-link" href="<?= esc($pager->getNext(), 'attr') ?>" aria-label="Berikutnya">&rsaquo;</a>
            </li>
            <li class="page-item">
                <a class="page-link" href="<?= esc($pager->getLast(), 'attr') ?>" aria-label="Terakhir">&raquo;</a>
            </li>
        <?php endif ?>
    </ul>
</nav>
