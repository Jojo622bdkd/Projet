<?php
$flashes = getFlashes();
if (!empty($flashes)):
?>
<div class="alerts-stack">
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" data-auto-dismiss="1" role="alert">
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="alert-close" aria-label="Close">&times;</button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
