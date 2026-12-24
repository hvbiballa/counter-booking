<?php
// Part of settings/index.php: the list of pickup and drop-off locations.
$row = post('action') === 'place_save' ? ['id' => (int) post('id'), 'name' => post('name'), 'address' => post('address'), 'maps_url' => post('maps_url')] : null; // keep what was typed
$placeForm = function (array $l) { $n = 'pl' . (int) $l['id']; ?>
    <form method="post" class="row g-2">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
        <div class="col-12"><label class="form-label small" for="<?= $n ?>_name">Name</label>
            <input class="form-control" id="<?= $n ?>_name" name="name" value="<?= e($l['name']) ?>" maxlength="100" placeholder="e.g. Main gate" required></div>
        <div class="col-12"><label class="form-label small" for="<?= $n ?>_address">Address <span class="optional">(optional)</span></label>
            <input class="form-control" id="<?= $n ?>_address" name="address" value="<?= e($l['address']) ?>" maxlength="255"></div>
        <div class="col-12"><label class="form-label small" for="<?= $n ?>_map">Map link <span class="optional">(optional)</span></label>
            <input class="form-control" type="url" id="<?= $n ?>_map" name="maps_url" value="<?= e($l['maps_url']) ?>" maxlength="500" placeholder="https://maps.app.goo.gl/…"></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-outline-primary" name="action" value="place_save"><?= $l['id'] ? 'Save' : 'Add location' ?></button>
            <?php if ($l['id']): ?><button class="btn btn-outline-danger" name="action" value="place_delete" formnovalidate>Delete</button><?php endif; ?></div>
    </form>
<?php }; ?>
<h2 class="section-title mt-4">Your locations</h2>
<?php foreach (locations() as $l): $open = $row && $row['id'] === (int) $l['id']; ?>
    <details class="card mb-2 fold" <?= $open ? 'open' : '' ?>><summary><?= e($l['name']) ?></summary><div class="fold-body"><?php $placeForm($open ? $row : $l); ?></div></details>
<?php endforeach; ?>
<div class="card mb-3 mt-3"><div class="card-body">
    <h3 class="h6">Add a location</h3>
    <?php $placeForm($row && !$row['id'] ? $row : ['id' => 0, 'name' => '', 'address' => '', 'maps_url' => '']); ?>
</div></div>
