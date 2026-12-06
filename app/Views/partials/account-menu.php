<details class="account-menu" data-account-menu>
    <summary class="header-profile" aria-label="Menu akun <?= e($user['username']) ?>">
        <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['username'],0,1))) ?></span>
        <span class="profile-name"><strong><?= e($user['username']) ?></strong><small><?= e(role_label($role)) ?></small></span>
        <span class="account-chevron"><?= icon('chevron',16) ?></span>
    </summary>
    <div class="account-menu-panel">
        <a href="<?= e(url('account')) ?>"><?= icon('user') ?>Profil saya</a>
        <form method="post" action="<?= e(url('logout')) ?>">
            <?= csrf() ?>
            <button type="submit"><?= icon('logout') ?>Keluar</button>
        </form>
    </div>
</details>
