<?php foreach (['success', 'error', 'info', 'warning'] as $type): ?>
    <?php foreach (Session::getFlash($type) as $msg): ?>
        <div class="alert alert--<?= $type ?>">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>

<?php foreach (Session::getFlash('errors') as $msgs): ?>
    <?php foreach ((array) $msgs as $msg): ?>
        <div class="alert alert--error">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>