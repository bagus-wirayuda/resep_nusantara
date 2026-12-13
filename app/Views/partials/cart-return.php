<input type="hidden" name="return_route" value="<?= e(current_route()) ?>">
<?php foreach (['id','slug','q','page'] as $param): ?>
    <input type="hidden" name="return_<?= $param ?>" value="<?= e(get($param)) ?>">
<?php endforeach; ?>
