<?php http_response_code(500); ?>
<div class="error-container">
    <div class="error__code">500</div>
    <h1 class="error__title">Erreur Serveur</h1>
    <p class="error__message">
        Oups ! Nos bibliothécaires robots ont rencontré un problème technique imprévu. Nous travaillons à le résoudre.
    </p>
    <div class="error__actions">
        <a href="<?= APP_URL ?>/" class="btn btn--primary">Retour à l'accueil</a>
        <button onclick="location.reload()" class="btn btn--outline">Réessayer</button>
    </div>
</div>