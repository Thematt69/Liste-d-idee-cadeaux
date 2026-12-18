<li class="col">
    <article class="card list-summary h-100">
        <div class="card-body">
            <span class="list-summary-icon" aria-hidden="true"><i class="bi bi-gift"></i></span>
            <h2 class="h5 list-summary-title">
                <a href="https://family.matthieudevilliers.fr/pages/idees/?liste=<?php echo safe_output($donnees['lien_partage']); ?>"
                   class="stretched-link list-card-link"
                   aria-describedby="list-owners-<?php echo safe_output($donnees['id']); ?>"><?php echo safe_output($donnees['nom']); ?></a>
            </h2>
            <p class="text-body-secondary mb-0" id="list-owners-<?php echo safe_output($donnees['id']); ?>">
                <?php $proprietaire = $donnees['proprietaires'];
                require __DIR__ . '/list-owners.php'; ?>
            </p>
        </div>
    </article>
</li>
