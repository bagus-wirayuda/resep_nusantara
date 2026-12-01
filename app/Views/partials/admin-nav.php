<?php
$menuGroups=[
    ['admin','grid','Dashboard',[]],
    ['admin/recipes','book','Kelola resep',['admin/recipes'=>'Daftar resep','admin/submissions'=>'Validasi resep','admin/product-submissions'=>'Validasi produk','admin/products'=>'Produk bumbu']],
    ['admin/finance','chart','Keuangan',['admin/donations'=>'Donasi']],
    ['admin/orders','bag','Pesanan',[]],
    ['admin/users','users','Pengguna',[]],
];
require ROOT.'/app/Views/partials/workspace-nav.php';
?>

