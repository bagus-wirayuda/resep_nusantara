<?php if (!empty($errors)): ?><div class="alert alert-danger" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
