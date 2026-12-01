<aside class="workspace-sidebar" id="workspace-nav" aria-label="<?= $isAdmin?'Navigasi admin':'Navigasi akun' ?>">
    <nav aria-label="Menu <?= $isAdmin?'admin':'pengguna' ?>">
    <?php foreach ($menuGroups as [$link,$symbol,$label,$children]): $groupActive=$route===$link || array_key_exists($route,$children); $parentActive=$route===$link && !array_key_exists($link,$children); ?>
        <div class="sidebar-group <?= $groupActive?'is-current':'' ?>">
            <a class="sidebar-parent <?= $parentActive?'active':'' ?>" href="<?= e(url($link)) ?>" <?= $parentActive?'aria-current="page"':'' ?>><?= icon($symbol,20) ?><span><?= e($label) ?></span></a>
            <?php if ($children): ?><div class="sidebar-children"><?php foreach ($children as $childLink=>$childLabel): ?><a href="<?= e(url($childLink)) ?>" class="<?= $route===$childLink?'active':'' ?>" <?= $route===$childLink?'aria-current="page"':'' ?>><?= e($childLabel) ?></a><?php endforeach; ?></div><?php endif; ?>
        </div>
    <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom"><a class="<?= $route==='settings'?'active':'' ?>" href="<?= e(url('settings')) ?>" <?= $route==='settings'?'aria-current="page"':'' ?>><?= icon('settings',20) ?><span>Pengaturan</span></a></div>
</aside>
