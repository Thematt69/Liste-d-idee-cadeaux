<div class="container lists-page">
    <div class="lists-heading">
        <div>
            <p class="lists-eyebrow">Vos idées, à partager</p>
            <h1 class="mb-2">Mes listes</h1>
            <p class="text-body-secondary mb-0">Retrouvez vos listes partagées et les listes publiques.</p>
        </div>
        <span class="lists-count"><?php echo count($listes); ?> liste<?php echo count($listes) > 1 ? 's' : ''; ?></span>
    </div>
    <div class="lists-actions">
        <a class="btn btn-primary" href="https://family.matthieudevilliers.fr/pages/modif-listes/?type=solo">
            <i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Créer une liste
        </a>
        <a class="btn btn-outline-primary" href="https://family.matthieudevilliers.fr/pages/modif-listes/?type=duo">
            <i class="bi bi-people me-2" aria-hidden="true"></i>Créer une liste en duo
        </a>
    </div>
    <?php if ($listes === array()) { ?>
        <section class="lists-empty" aria-labelledby="empty-lists-title">
            <i class="bi bi-gift fs-1" aria-hidden="true"></i>
            <h2 class="h4 mt-3" id="empty-lists-title">Aucune liste à afficher pour le moment</h2>
            <p class="text-body-secondary mb-0">Créez votre première liste pour rassembler vos idées cadeau.</p>
        </section>
    <?php } else { ?>
        <ul class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4 list-unstyled" aria-label="Listes accessibles">
            <?php foreach ($listes as $donnees) {
                require __DIR__ . '/../components/list-card.php';
            } ?>
        </ul>
    <?php } ?>
</div>
