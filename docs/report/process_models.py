"""Functional control-flow models, traced to the application's current routes.

These are functional abstractions, not line-by-line PHP control-flow graphs.
The same node and edge records drive each flowchart, flowgraph and matrix.
"""
from dataclasses import dataclass, field

@dataclass
class Flow:
    title: str
    routes: list
    sources: list
    explanation: str
    role: str = ''
    nodes: dict = field(default_factory=dict)
    edges: list = field(default_factory=list)

    def __post_init__(self):
        self.node('start','Mulai','terminal')
        if self.role:
            self.node('access','Akses admin\nvalid?' if self.role=='admin' else 'Sesi anggota\nvalid?','decision')
            self.node('denied','Ke login atau\nakses ditolak','io')
            self.edge('start','access'); self.edge('access','denied','Tidak')

    def node(self,key,label,kind='process'):
        assert key not in self.nodes, key
        self.nodes[key]={'number':len(self.nodes)+1,'label':label,'kind':kind}
        return key

    def edge(self,a,b,label=''):
        assert not any(e['a']==a and e['b']==b for e in self.edges), (a,b)
        self.edges.append({'a':a,'b':b,'label':label})

    def chain(self,*keys):
        for a,b in zip(keys,keys[1:]): self.edge(a,b)

    def head(self,key): self.edge('access' if self.role else 'start',key,'Ya' if self.role else '')

    def done(self,*keys):
        self.node('end','Selesai','terminal')
        for key in keys: self.edge(key,'end')
        if self.role:self.edge('denied','end')
        return self

    def batch(self,items):
        for item in items:self.node(*item)

MODELS=[]
def add(flow): MODELS.append(flow); return flow

def form(title,routes,sources,explanation,save,result,role='anggota',input_label='Isi formulir',valid_label='Data formulir\nvalid?'):
    p=Flow(title,routes,sources,explanation,role)
    p.batch([('form',input_label,'io'),('valid',valid_label,'decision'),('error','Tampilkan kesalahan\nperbaiki data','io'),('save',save),('result',result,'io')])
    p.head('form');p.edge('form','valid');p.edge('valid','error','Tidak');p.edge('error','form');p.edge('valid','save','Ya');p.chain('save','result')
    return add(p.done('result'))

def listing(title,routes,sources,explanation,load,show,role='anggota',criteria=None):
    p=Flow(title,routes,sources,explanation,role)
    if criteria:p.node('criteria',criteria,'io')
    p.batch([('load',load),('found','Ada data?','decision'),('show',show,'io'),('empty','Tampilkan keadaan\nbelum ada data','io')])
    p.head('criteria' if criteria else 'load')
    if criteria:p.edge('criteria','load')
    p.edge('load','found');p.edge('found','show','Ya');p.edge('found','empty','Tidak')
    return add(p.done('show','empty'))

def build_models():
    MODELS.clear()
    # 01 Registration
    p=Flow('Registrasi akun',['register'],['AuthController::register'],'Pengunjung mengisi identitas dan kata sandi. Data yang valid dan belum digunakan disimpan dengan hash kata sandi, kemudian pengguna diarahkan ke halaman masuk.')
    p.batch([('form','Isi username email\ndan kata sandi','io'),('valid','Data dan konfirmasi\nvalid?','decision'),('error','Tampilkan kesalahan','io'),('unique','Identitas belum\ndigunakan?','decision'),('duplicate','Username atau email\nsudah dipakai','io'),('save','Hash kata sandi\nsimpan akun anggota'),('login','Tampilkan halaman masuk','io')])
    p.head('form');p.edge('form','valid');p.edge('valid','error','Tidak');p.edge('error','form');p.edge('valid','unique','Ya');p.edge('unique','duplicate','Tidak');p.edge('duplicate','form');p.edge('unique','save','Ya');p.chain('save','login');add(p.done('login'))
    # 02 Login
    p=Flow('Login akun',['login'],['AuthController::loginForm'],'Sistem membatasi percobaan masuk dan memverifikasi hash kata sandi. Login berhasil membentuk sesi baru; admin menuju dashboard admin, sedangkan anggota menuju tujuan yang diizinkan atau dashboard anggota.')
    p.batch([('form','Isi username atau email\ndan kata sandi','io'),('limit','Percobaan masih\ndi bawah batas?','decision'),('blocked','Tolak sementara\nselama 15 menit','io'),('verify','Cari akun dan\nverifikasi kata sandi'),('valid','Kredensial cocok?','decision'),('error','Catat kegagalan\ntampilkan pesan','io'),('session','Buat sesi baru\nhapus catatan gagal'),('role','Peran admin?','decision'),('admin','Buka dashboard admin','io'),('member','Buka tujuan anggota\nyang diizinkan','io')])
    p.head('form');p.edge('form','limit');p.edge('limit','blocked','Tidak');p.edge('limit','verify','Ya');p.edge('verify','valid');p.edge('valid','error','Tidak');p.edge('error','form');p.edge('valid','session','Ya');p.edge('session','role');p.edge('role','admin','Ya');p.edge('role','member','Tidak');add(p.done('blocked','admin','member'))
    # 03 Forgot password
    p=Flow('Permintaan pemulihan akun',['forgot-password'],['AuthController::forgot'],'Permintaan dibatasi untuk mencegah percobaan berulang. Token pemulihan berumur 30 menit disiapkan ketika email terdaftar dan pengiriman email tersedia; pesan hasil tidak mengungkap keberadaan akun.')
    p.batch([('form','Masukkan email','io'),('limit','Percobaan masih\ndi bawah batas?','decision'),('blocked','Tolak sementara','io'),('search','Catat permintaan\ncari akun berdasarkan email'),('available','Akun dan konfigurasi\nemail tersedia?','decision'),('token','Buat hash token\nberlaku 30 menit'),('send','Kirim tautan bila\nalamat aplikasi valid'),('message','Tampilkan pesan pemulihan\natau hubungi pengelola','io')])
    p.head('form');p.edge('form','limit');p.edge('limit','blocked','Tidak');p.edge('limit','search','Ya');p.edge('search','available');p.edge('available','token','Ya');p.chain('token','send','message');p.edge('available','message','Tidak');add(p.done('blocked','message'))
    # 04 Reset password
    p=Flow('Reset kata sandi',['reset-password'],['AuthController::reset'],'Token harus valid, belum kedaluwarsa, dan belum digunakan. Kata sandi baru disimpan dalam transaksi; token dihapus dan versi autentikasi dinaikkan agar sesi lama tidak berlaku.')
    p.batch([('token','Baca token tautan'),('validtoken','Token valid dan\nbelum kedaluwarsa?','decision'),('invalid','Tampilkan tautan\ntidak berlaku','io'),('form','Isi kata sandi baru\ndan konfirmasi','io'),('valid','Kata sandi baru\nvalid dan cocok?','decision'),('error','Tampilkan kesalahan','io'),('lock','Kunci dan periksa ulang\ntoken dalam transaksi'),('unused','Token masih\ndapat digunakan?','decision'),('expired','Tolak token terpakai','io'),('save','Simpan hash baru\nnaikkan auth_version\nhapus token'),('login','Akhiri sesi akun\nbuka halaman masuk','io')])
    p.head('token');p.edge('token','validtoken');p.edge('validtoken','invalid','Tidak');p.edge('validtoken','form','Ya');p.edge('form','valid');p.edge('valid','error','Tidak');p.edge('error','form');p.edge('valid','lock','Ya');p.edge('lock','unused');p.edge('unused','expired','Tidak');p.edge('unused','save','Ya');p.chain('save','login');add(p.done('invalid','expired','login'))
    # 05 Logout
    p=Flow('Logout akun',['logout'],['AuthController::logout'],'Permintaan keluar yang lolos pemeriksaan CSRF mengosongkan sesi dan mengganti identitas sesi. Pengguna kembali ke halaman publik.')
    p.batch([('request','Kirim permintaan keluar','io'),('csrf','Token CSRF valid?','decision'),('denied','Tolak permintaan','io'),('clear','Kosongkan sesi\nganti identitas sesi'),('home','Tampilkan katalog publik','io')])
    p.head('request');p.edge('request','csrf');p.edge('csrf','denied','Tidak');p.edge('csrf','clear','Ya');p.edge('clear','home');add(p.done('denied','home'))
    # 06 Member dashboard
    p=Flow('Dashboard anggota',['dashboard'],['AccountController::dashboard'],'Anggota melihat jumlah resep, favorit, pengajuan Pending, dan lima resep terbaru miliknya. Akun admin yang membuka rute ini dialihkan ke dashboard admin.','anggota')
    p.batch([('role','Peran admin?','decision'),('admin','Buka dashboard admin','io'),('stats','Hitung resep favorit\ndan resep Pending'),('recent','Ambil lima resep\nterbaru milik anggota'),('show','Tampilkan dashboard anggota','io')])
    p.head('role');p.edge('role','admin','Ya');p.edge('role','stats','Tidak');p.chain('stats','recent','show');add(p.done('admin','show'))
    # 07 Profile
    form('Pembaruan profil',['account','settings'],['AccountController::index'],'Nama pengguna, email, dan bio diperiksa sebelum disimpan. Username atau email yang telah digunakan akun lain ditolak.','Simpan username\nemail dan bio','Tampilkan profil\nyang diperbarui',input_label='Isi username email\ndan bio',valid_label='Format panjang dan\nkeunikan valid?')
    # 08 Password settings
    form('Perubahan kata sandi',['account','settings'],['AccountController::index'],'Pengguna harus memasukkan kata sandi lama yang benar serta kata sandi baru yang valid. Versi autentikasi dinaikkan; sesi perangkat saat ini diperbarui dan sesi lama perangkat lain menjadi tidak berlaku.','Simpan hash baru\nnaikkan auth_version\nperbarui sesi aktif','Tampilkan hasil perubahan',input_label='Isi kata sandi lama\nbaru dan konfirmasi',valid_label='Password lama dan\ndata baru valid?')
    # 09 Notifications
    p=Flow('Pengelolaan notifikasi',['notifications'],['AccountController::notifications'],'Sistem menampilkan paling banyak 100 notifikasi akun aktif. Aksi tandai dibaca hanya memperbarui notifikasi milik akun tersebut.','anggota')
    p.batch([('load','Ambil notifikasi\nmilik akun aktif'),('show','Tampilkan notifikasi','io'),('mark','Tandai semua\ndibaca?','decision'),('update','Ubah is_read menjadi 1\nuntuk akun aktif'),('refresh','Muat ulang notifikasi','io')])
    p.head('load');p.chain('load','show','mark');p.edge('mark','update','Ya');p.edge('update','refresh');p.done('mark','refresh');next(e for e in p.edges if e['a']=='mark' and e['b']=='end')['label']='Tidak';add(p)
    # 10 Premium demo
    p=Flow('Aktivasi akses video premium demo',['premium'],['AccountController::premium'],'Aktivasi mengubah penanda premium akun untuk akses video demo. Proses ini tidak memungut uang dan tidak membuat langganan berbayar.','anggota')
    p.batch([('show','Tampilkan status\ndan tombol aktivasi','io'),('activate','Aktifkan demo?','decision'),('update','Simpan is_premium = 1'),('profile','Kembali ke profil','io')])
    p.head('show');p.edge('show','activate');p.edge('activate','update','Ya');p.edge('update','profile');p.done('activate','profile');next(e for e in p.edges if e['a']=='activate' and e['b']=='end')['label']='Tidak';add(p)
    # 11 Recipe search and detail
    p=Flow('Penelusuran dan detail resep',['home','recipe'],['RecipeController::index','RecipeController::show'],'Katalog menerapkan pencarian, kategori, daerah, durasi, dan pengurutan. Detail resep menampilkan bahan, langkah, interaksi, dan produk terkait; resep belum terbit hanya dapat dilihat pemilik atau admin.')
    p.batch([('input','Isi pencarian dan filter','io'),('query','Ambil resep Approved\ndengan paginasi'),('list','Tampilkan katalog\natau hasil kosong','io'),('choose','Resep dipilih?','decision'),('access','Resep ada dan\nboleh dilihat?','decision'),('deny','Tampilkan halaman\ntidak ditemukan','io'),('load','Ambil detail komentar\npenilaian dan produk terkait'),('show','Tampilkan detail resep','io')])
    p.head('input');p.chain('input','query','list','choose');p.edge('choose','access','Ya');p.edge('access','deny','Tidak');p.edge('access','load','Ya');p.edge('load','show');p.done('choose','deny','show');next(e for e in p.edges if e['a']=='choose' and e['b']=='end')['label']='Tidak';add(p)
    # 12 Recipe CRUD, matching the reference's one-form action menu.
    p=Flow('Pengelolaan resep',['my-recipes','recipe/create','recipe/edit','recipe/delete'],['RecipeController::mine','RecipeController::form','RecipeController::delete'],'Menu resep menangani tambah, ubah, dan hapus data yang berhak diakses. Simpan anggota menghasilkan Pending, sedangkan simpan admin menghasilkan Approved. Kesalahan formulir kembali ke pengisian; setelah aksi, daftar dimuat ulang.','anggota')
    p.batch([('list','Tampilkan daftar resep\ndan pilihan aksi','io'),('savechoice','Tambah atau\nubah resep?','decision'),('form','Isi resep dan gambar','io'),('valid','Data gambar dan\nhak akses valid?','decision'),('error','Tampilkan kesalahan','io'),('save','Simpan resep\nPending atau Approved'),('deletechoice','Hapus resep?','decision'),('owned','Resep ada dan\nberhak dihapus?','decision'),('deniedrecipe','Tolak akses resep','io'),('delete','Hapus resep')])
    p.head('list');p.edge('list','savechoice');p.edge('savechoice','form','Ya');p.chain('form','valid');p.edge('valid','error','Tidak');p.edge('error','form');p.edge('valid','save','Ya');p.edge('save','list');p.edge('savechoice','deletechoice','Tidak');p.edge('deletechoice','owned','Ya');p.edge('owned','delete','Ya');p.edge('owned','deniedrecipe','Tidak');p.edge('delete','list');p.done('deletechoice','deniedrecipe');next(e for e in p.edges if e['a']=='deletechoice' and e['b']=='end')['label']='Tidak';add(p)
    # 13 Favorites
    p=Flow('Pengelolaan favorit',['favorites','favorite'],['RecipeController::favorites','RecipeController::favorite'],'Favorit menyimpan pasangan anggota dan resep terbit tanpa duplikasi. Aksi hapus menghilangkan simpanan; hasil kembali ke katalog, detail, atau daftar favorit sesuai asal permintaan.','anggota')
    p.batch([('list','Tampilkan resep tersimpan','io'),('action','Ada aksi simpan\natau hapus?','decision'),('published','Resep terbit\nditemukan?','decision'),('invalid','Tampilkan tidak ditemukan','io'),('remove','Aksi hapus?','decision'),('delete','Hapus pasangan favorit'),('insert','Simpan favorit\nabaikan duplikasi'),('result','Perbarui status simpanan\nbuka halaman asal','io')])
    p.head('list');p.edge('list','action');p.edge('action','published','Ya');p.edge('published','invalid','Tidak');p.edge('published','remove','Ya');p.edge('remove','delete','Ya');p.edge('remove','insert','Tidak');p.chain('delete','result');p.edge('insert','result');p.done('action','invalid','result');next(e for e in p.edges if e['a']=='action' and e['b']=='end')['label']='Tidak';add(p)
    # 14 Comments
    p=Flow('Komentar dan balasan resep',['comment'],['RecipeController::comment'],'Komentar hanya diproses untuk resep terbit. Balasan harus mengacu pada komentar resep yang sama; penghapusan hanya diizinkan kepada pemilik komentar atau admin. Penyimpanan komentar mengirim notifikasi kepada penerima yang relevan.','anggota')
    p.batch([('published','Resep terbit\nditemukan?','decision'),('invalid','Tolak permintaan','io'),('deletechoice','Aksi hapus?','decision'),('owned','Komentar ada dan\nberhak dihapus?','decision'),('delete','Lepaskan relasi balasan\nhapus komentar'),('form','Isi komentar atau balasan','io'),('valid','Teks dan induk\nbalasan valid?','decision'),('error','Tampilkan kesalahan','io'),('save','Simpan komentar\ncatat notifikasi'),('show','Muat ulang detail resep','io')])
    p.head('published');p.edge('published','invalid','Tidak');p.edge('published','deletechoice','Ya');p.edge('deletechoice','owned','Ya');p.edge('owned','delete','Ya');p.edge('owned','invalid','Tidak');p.edge('delete','show');p.edge('deletechoice','form','Tidak');p.edge('form','valid');p.edge('valid','error','Tidak');p.edge('error','form');p.edge('valid','save','Ya');p.edge('save','show');add(p.done('invalid','show'))
    # 15 Rating
    form('Penilaian resep',['rate'],['RecipeController::rate'],'Anggota memberi nilai 1 sampai 5 pada resep Approved. Pasangan pengguna dan resep hanya memiliki satu nilai; penilaian berikutnya memperbarui nilai sebelumnya.','Simpan atau perbarui\nnilai anggota pada resep','Tampilkan detail\ndengan penilaian terbaru',input_label='Pilih resep terbit\ndan nilai 1 sampai 5',valid_label='Resep dan\nnilai valid?')
    # 16 Shop catalog
    listing('Penelusuran katalog bumbu',['shop'],['ShopController::index'],'Toko menampilkan produk aktif dengan pencarian nama atau kategori dan paginasi 24 produk. Produk yang tersedia stoknya didahulukan.','Cari produk aktif\nhitung halaman hasil','Tampilkan katalog bumbu',role='',criteria='Isi kata pencarian\ndan pilih halaman')
    # 17 Session cart
    p=Flow('Pengelolaan keranjang',['cart'],['ShopController::cart','Shop::cart'],'Keranjang tersedia untuk pengunjung dan anggota serta disimpan dalam sesi. Tambah atau ubah jumlah dibatasi 1 sampai 99 dan stok tersedia; harga serta subtotal dibaca kembali dari database.')
    p.batch([('show','Tampilkan isi keranjang','io'),('action','Ada perubahan?','decision'),('product','Produk aktif\nditemukan?','decision'),('invalid','Tampilkan tidak ditemukan','io'),('remove','Aksi hapus?','decision'),('delete','Hapus item dari sesi'),('quantity','Hitung jumlah tambah\natau jumlah pengganti'),('valid','Jumlah dalam\nbatas dan stok?','decision'),('error','Tampilkan stok tidak cukup','io'),('save','Simpan jumlah dalam sesi'),('refresh','Hitung harga dan subtotal\nmuat ulang keranjang','io')])
    p.head('show');p.edge('show','action');p.edge('action','product','Ya');p.edge('product','invalid','Tidak');p.edge('product','remove','Ya');p.edge('remove','delete','Ya');p.edge('delete','refresh');p.edge('remove','quantity','Tidak');p.edge('quantity','valid');p.edge('valid','error','Tidak');p.edge('error','refresh');p.edge('valid','save','Ya');p.edge('save','refresh');p.done('action','invalid','refresh');next(e for e in p.edges if e['a']=='action' and e['b']=='end')['label']='Tidak';add(p)
    # 18 Checkout and the product iteration.
    p=Flow('Checkout belanja',['checkout'],['ShopController::checkout','Shop::checkout'],'Checkout memeriksa kunci permintaan dan alamat, lalu mengunci akun serta produk dalam transaksi. Permintaan berulang mengembalikan pesanan lama. Semua item harus lolos pemeriksaan stok sebelum pesanan, rincian item, dan mutasi persediaan disimpan bersama.','anggota')
    p.batch([('form','Isi penerima telepon\ndan alamat','io'),('valid','Kunci permintaan dan\nalamat valid?','decision'),('error','Tampilkan kesalahan\natau rollback transaksi','io'),('lock','Mulai transaksi\nkunci akun'),('existing','Permintaan sudah\nmemiliki pesanan?','decision'),('old','Ambil ID pesanan lama'),('cart','Keranjang berisi\nproduk aktif?','decision'),('empty','Rollback\nkembali ke toko','io'),('next','Masih ada item\nuntuk diperiksa?','decision'),('product','Kunci produk berikutnya'),('stock','Produk aktif dan\nstok mencukupi?','decision'),('calculate','Tambahkan item valid\nhitung harga dan total'),('save','Simpan order dan item\nreservasi stok serta mutasi\ncommit transaksi'),('clear','Kosongkan keranjang\nperbarui kunci permintaan'),('show','Tampilkan detail pesanan','io')])
    p.head('form');p.edge('form','valid');p.edge('valid','error','Tidak');p.edge('error','form');p.edge('valid','lock','Ya');p.edge('lock','existing');p.edge('existing','old','Ya');p.edge('old','clear');p.edge('existing','cart','Tidak');p.edge('cart','empty','Tidak');p.edge('cart','next','Ya');p.edge('next','product','Ya');p.edge('product','stock');p.edge('stock','error','Tidak');p.edge('stock','calculate','Ya');p.edge('calculate','next');p.edge('next','save','Tidak');p.chain('save','clear','show');add(p.done('empty','show'))
    # 19 Personal order actions
    p=Flow('Pesanan saya dan pembayaran belanja',['orders','order'],['ShopController::orders','ShopController::order','Shop::cancel'],'Pembeli hanya mengakses pesanannya sendiri. Pembayaran simulasi mengubah Pending menjadi Paid. Pembatalan hanya berlaku sebelum pembayaran dan mengembalikan stok satu kali dalam transaksi.','anggota')
    p.batch([('list','Tampilkan daftar\ndan pilih pesanan','io'),('exists','Pesanan milik\nanggota ditemukan?','decision'),('invalid','Tolak akses pesanan','io'),('detail','Tampilkan detail dan aksi','io'),('pay','Aksi bayar?','decision'),('pendingpay','Belum dibayar dan\nstatus Pending?','decision'),('paid','Simpan Paid\ncatat waktu pembayaran'),('cancel','Aksi batalkan?','decision'),('pendingcancel','Belum dibayar dan\nstatus Pending?','decision'),('restore','Kunci pesanan\nkembalikan stok\nsimpan Cancelled'),('error','Tampilkan status\natau aksi tidak diizinkan','io'),('refresh','Muat ulang detail pesanan','io')])
    p.head('list');p.edge('list','exists');p.edge('exists','invalid','Tidak');p.edge('exists','detail','Ya');p.edge('detail','pay');p.edge('pay','pendingpay','Ya');p.edge('pendingpay','paid','Ya');p.edge('pendingpay','error','Tidak');p.edge('paid','refresh');p.edge('pay','cancel','Tidak');p.edge('cancel','pendingcancel','Ya');p.edge('pendingcancel','restore','Ya');p.edge('pendingcancel','error','Tidak');p.edge('restore','refresh');p.edge('error','refresh');p.done('invalid','cancel','refresh');next(e for e in p.edges if e['a']=='cancel' and e['b']=='end')['label']='Tidak';add(p)
    # 20 Seller product submission
    p=Flow('Produk saya dan pengajuan produk',['product/submit'],['ShopController::submit'],'Anggota melihat produk serta riwayat pengajuannya. Produk baru harus terkait resep Approved milik pengaju; data yang valid disimpan sebagai pengajuan Pending untuk ditinjau admin.','anggota')
    p.batch([('list','Ambil resep terbit sendiri\nproduk dan pengajuan sendiri'),('show','Tampilkan Produk saya','io'),('submit','Kirim pengajuan?','decision'),('form','Isi resep produk harga\nstok dan gambar','io'),('valid','Resep milik sendiri\ndan data valid?','decision'),('error','Tampilkan kesalahan','io'),('save','Simpan pengajuan Pending'),('result','Tampilkan status pengajuan','io')])
    p.head('list');p.chain('list','show','submit');p.edge('submit','form','Ya');p.edge('form','valid');p.edge('valid','error','Tidak');p.edge('error','form');p.edge('valid','save','Ya');p.edge('save','result');p.done('submit','result');next(e for e in p.edges if e['a']=='submit' and e['b']=='end')['label']='Tidak';add(p)
    # 21 Incoming seller orders
    p=Flow('Pemantauan pesanan masuk penjual',['seller/orders'],['ShopController::incoming'],'Pesanan masuk difilter pada tingkat item berdasarkan penjual saat checkout, lalu dikelompokkan dan dihitung total milik penjual. Alamat hanya ditampilkan untuk pesanan Paid yang tidak dibatalkan.','anggota')
    p.batch([('load','Ambil item milik penjual\nberdasarkan seller_user_id'),('group','Kelompokkan per pesanan\nhitung total item sendiri'),('found','Ada pesanan masuk?','decision'),('empty','Tampilkan belum\nada pesanan','io'),('show','Tampilkan item sendiri\ndan status pesanan','io'),('paid','Paid dan tidak\ndibatalkan?','decision'),('address','Sediakan alamat penerima','io'),('hide','Sembunyikan alamat','io')])
    p.head('load');p.chain('load','group','found');p.edge('found','empty','Tidak');p.edge('found','show','Ya');p.edge('show','paid');p.edge('paid','address','Ya');p.edge('paid','hide','Tidak');add(p.done('empty','address','hide'))
    # 22 Donation draft and confirmation
    p=Flow('Pengajuan donasi resep',['donate'],['DonationController::form'],'Donasi dimulai dari resep terbit, nominal, dan pesan. Ringkasan disimpan dalam sesi dengan kunci permintaan; setelah konfirmasi, sistem membuat donasi Pending atau memakai transaksi lama dengan kunci yang sama. Donasi baru dialokasikan untuk panti.','anggota')
    p.batch([('recipe','Resep terbit\nditemukan?','decision'),('invalid','Tolak permintaan','io'),('form','Isi nominal dan pesan','io'),('valid','Nominal dan\npesan valid?','decision'),('error','Tampilkan kesalahan','io'),('draft','Simpan draft dan kunci\ntampilkan ringkasan','io'),('confirm','Konfirmasi donasi?','decision'),('check','Draft dan kunci\nmasih sesuai?','decision'),('existing','Transaksi dengan\nkunci sama ada?','decision'),('old','Ambil transaksi lama'),('save','Simpan donasi Pending\nhapus draft dari sesi'),('payment','Buka konfirmasi pembayaran','io')])
    p.head('recipe');p.edge('recipe','invalid','Tidak');p.edge('recipe','form','Ya');p.edge('form','valid');p.edge('valid','error','Tidak');p.edge('error','form');p.edge('valid','draft','Ya');p.edge('draft','confirm');p.edge('confirm','check','Ya');p.edge('check','error','Tidak');p.edge('check','existing','Ya');p.edge('existing','old','Ya');p.edge('existing','save','Tidak');p.edge('old','payment');p.edge('save','payment');p.done('invalid','confirm','payment');next(e for e in p.edges if e['a']=='confirm' and e['b']=='end')['label']='Tidak';add(p)
    # 23 Donation payment
    p=Flow('Pembayaran atau pembatalan donasi',['donation/payment'],['DonationController::payment'],'Pemilik transaksi dapat membayar atau membatalkan donasi yang masih Pending. Pembayaran menghasilkan Berhasil Simulasi, sedangkan pembatalan menghasilkan Cancelled; hasil diarahkan ke bukti donasi.','anggota')
    p.batch([('exists','Donasi milik akun\nditemukan?','decision'),('invalid','Tampilkan tidak ditemukan','io'),('pending','Status Pending?','decision'),('show','Tampilkan pembayaran simulasi','io'),('pay','Konfirmasi bayar?','decision'),('paid','Simpan Berhasil Simulasi\ndan waktu pembayaran'),('cancel','Batalkan donasi?','decision'),('cancelled','Simpan Cancelled'),('receipt','Tampilkan bukti donasi','io')])
    p.head('exists');p.edge('exists','invalid','Tidak');p.edge('exists','pending','Ya');p.edge('pending','receipt','Tidak');p.edge('pending','show','Ya');p.edge('show','pay');p.edge('pay','paid','Ya');p.edge('paid','receipt');p.edge('pay','cancel','Tidak');p.edge('cancel','cancelled','Ya');p.edge('cancelled','receipt');p.done('invalid','cancel','receipt');next(e for e in p.edges if e['a']=='cancel' and e['b']=='end')['label']='Tidak';add(p)
    # 24 Donation history and receipt
    p=Flow('Riwayat dan bukti donasi',['donation/history','donation/receipt'],['DonationController::history','DonationController::receipt'],'Riwayat dan bukti hanya menampilkan donasi milik akun aktif. Bukti memuat identitas transaksi, nominal, serta status sebenarnya, termasuk Pending atau Cancelled.','anggota')
    p.batch([('history','Ambil riwayat\ndonasi akun aktif'),('list','Tampilkan riwayat donasi','io'),('choose','Buka bukti donasi?','decision'),('authorized','Transaksi milik akun\nditemukan?','decision'),('invalid','Tampilkan tidak ditemukan','io'),('receipt','Tampilkan bukti dan status','io')])
    p.head('history');p.chain('history','list','choose');p.edge('choose','authorized','Ya');p.edge('authorized','invalid','Tidak');p.edge('authorized','receipt','Ya');p.done('choose','invalid','receipt');next(e for e in p.edges if e['a']=='choose' and e['b']=='end')['label']='Tidak';add(p)
    # 25 Compatibility route: creator support.
    listing('Riwayat dukungan kreator resep',['donation/incoming'],['DonationController::incoming'],'Proses membaca donasi berhasil yang memiliki alokasi creator_amount untuk pemilik resep. Data dukungan lama dapat ditampilkan; donasi baru pada alur saat ini dialokasikan seluruhnya untuk panti.','Ambil donasi berhasil\ndengan creator_amount positif\nhitung total kreator','Tampilkan dukungan kreator')
    # 26 Admin dashboard
    p=Flow('Dashboard admin',['admin'],['AdminController::index'],'Dashboard admin merangkum resep terbit, pengajuan Pending, pengguna, dan pesanan aktif. Sistem melengkapinya dengan enam resep terbaru serta lima pesanan terbaru.','admin')
    p.batch([('stats','Hitung statistik\nresep pengguna dan pesanan'),('recent','Ambil resep\ndan pesanan terbaru'),('show','Tampilkan dashboard admin','io')])
    p.head('stats');p.chain('stats','recent','show');add(p.done('show'))
    # 27 Admin recipe review
    p=Flow('Validasi resep oleh admin',['admin/recipes','admin/submissions','admin/moderate'],['AdminController::recipes','AdminController::moderate'],'Admin menelusuri resep dan meninjau pengajuan Pending. Persetujuan menerbitkan resep dan mencatat poin sekali; penolakan memerlukan alasan. Status tinjauan dan notifikasi disimpan dalam transaksi.','admin')
    p.batch([('list','Tampilkan daftar resep\ndengan filter status','io'),('review','Tinjau pengajuan?','decision'),('valid','Aksi dan alasan\nvalid?','decision'),('error','Tampilkan kesalahan\natau sudah ditinjau','io'),('lock','Kunci resep Pending'),('pending','Resep masih\nPending?','decision'),('approve','Setujui resep?','decision'),('approved','Simpan Approved\ncatat poin sekali'),('rejected','Simpan Rejected\ndan alasan'),('notify','Catat tinjauan dan notifikasi\ncommit transaksi')])
    p.head('list');p.edge('list','review');p.edge('review','valid','Ya');p.edge('valid','error','Tidak');p.edge('error','list');p.edge('valid','lock','Ya');p.edge('lock','pending');p.edge('pending','error','Tidak');p.edge('pending','approve','Ya');p.edge('approve','approved','Ya');p.edge('approve','rejected','Tidak');p.edge('approved','notify');p.edge('rejected','notify');p.edge('notify','list');p.done('review');next(e for e in p.edges if e['a']=='review' and e['b']=='end')['label']='Tidak';add(p)
    # 28 Admin products
    p=Flow('Pengelolaan produk bumbu oleh admin',['admin/products'],['AdminController::products'],'Admin dapat menambah produk, memperbarui metadata serta tautan resep, dan mengaktifkan atau menonaktifkan produk. Stok awal dicatat saat produk baru; perubahan stok berikutnya dilakukan melalui restok di keuangan.','admin')
    p.batch([('list','Tampilkan daftar\ndan formulir produk','io'),('savechoice','Simpan produk?','decision'),('form','Isi data produk\ndan resep terkait','io'),('valid','Data dan resep\nterkait valid?','decision'),('error','Tampilkan kesalahan','io'),('new','Produk baru?','decision'),('insert','Simpan produk baru\ndan mutasi stok awal'),('update','Perbarui metadata produk\ntanpa mengganti stok'),('link','Perbarui tautan resep\ncommit transaksi'),('toggle','Ubah status aktif?','decision'),('status','Balikkan status aktif')])
    p.head('list');p.edge('list','savechoice');p.edge('savechoice','form','Ya');p.edge('form','valid');p.edge('valid','error','Tidak');p.edge('error','form');p.edge('valid','new','Ya');p.edge('new','insert','Ya');p.edge('new','update','Tidak');p.edge('insert','link');p.edge('update','link');p.edge('link','list');p.edge('savechoice','toggle','Tidak');p.edge('toggle','status','Ya');p.edge('status','list');p.done('toggle');next(e for e in p.edges if e['a']=='toggle' and e['b']=='end')['label']='Tidak';add(p)
    # 29 Product moderation
    p=Flow('Validasi pengajuan produk',['admin/product-submissions'],['AdminController::productSubmissions'],'Admin hanya meninjau pengajuan produk Pending. Persetujuan membuat produk, tautan resep, dan mutasi stok awal; penolakan menyimpan alasan. Pengaju menerima notifikasi hasil.','admin')
    p.batch([('list','Tampilkan pengajuan Pending','io'),('review','Tinjau produk?','decision'),('valid','Aksi dan alasan\nvalid?','decision'),('error','Tampilkan kesalahan\natau sudah ditinjau','io'),('lock','Kunci pengajuan Pending'),('pending','Masih Pending?','decision'),('approve','Setujui produk?','decision'),('create','Buat produk tautan resep\ndan mutasi stok awal'),('reject','Siapkan status Rejected\ndan alasan'),('save','Simpan hasil dan notifikasi\ncommit transaksi')])
    p.head('list');p.edge('list','review');p.edge('review','valid','Ya');p.edge('valid','error','Tidak');p.edge('error','list');p.edge('valid','lock','Ya');p.edge('lock','pending');p.edge('pending','error','Tidak');p.edge('pending','approve','Ya');p.edge('approve','create','Ya');p.edge('approve','reject','Tidak');p.edge('create','save');p.edge('reject','save');p.edge('save','list');p.done('review');next(e for e in p.edges if e['a']=='review' and e['b']=='end')['label']='Tidak';add(p)
    # 30 Admin fulfillment
    p=Flow('Pengelolaan pesanan oleh admin',['admin/orders'],['AdminController::orders','Shop::cancel'],'Admin melihat seluruh pesanan dan rinciannya. Pemenuhan pesanan Paid berjalan berurutan ke Processing, Shipped, lalu Completed. Pembatalan hanya berlaku pada pesanan Pending yang belum dibayar.','admin')
    p.batch([('list','Tampilkan daftar filter\ndan detail pesanan','io'),('change','Ubah status?','decision'),('cancel','Pilih Cancelled?','decision'),('pending','Status dan bayar\nmasih Pending?','decision'),('restore','Kunci dan batalkan\nkembalikan stok sekali'),('allowed','Sudah Paid dan\ntransisi berurutan?','decision'),('update','Simpan status berikutnya\ncatat notifikasi'),('error','Tolak perubahan status','io')])
    p.head('list');p.edge('list','change');p.edge('change','cancel','Ya');p.edge('cancel','pending','Ya');p.edge('pending','restore','Ya');p.edge('pending','error','Tidak');p.edge('restore','list');p.edge('cancel','allowed','Tidak');p.edge('allowed','update','Ya');p.edge('allowed','error','Tidak');p.edge('update','list');p.edge('error','list');p.done('change');next(e for e in p.edges if e['a']=='change' and e['b']=='end')['label']='Tidak';add(p)
    # 31 Admin users is read-only in the implementation.
    listing('Penelusuran pengguna oleh admin',['admin/users'],['AdminController::users'],'Admin menelusuri username atau email dan melihat peran serta status premium. Implementasi saat ini menyediakan daftar pengguna tanpa aksi membuat, menghapus, atau mengubah peran.','Cari username atau email\nambil maksimal 200 pengguna','Tampilkan daftar pengguna',role='admin',criteria='Isi kata pencarian pengguna')
    # 32 Expenses and restocking
    p=Flow('Keuangan pengeluaran dan restok',['admin/finance'],['AdminController::finance'],'Admin melihat pemasukan dari pesanan Paid, pengeluaran, dan mutasi stok. Pengeluaran umum hanya mencatat kas; restok mengunci produk aktif lalu menyimpan pengeluaran, penambahan stok, dan mutasi purchase dalam satu transaksi.','admin')
    p.batch([('list','Tampilkan rekap kas\npengeluaran dan stok','io'),('record','Catat pengeluaran?','decision'),('form','Isi tanggal kategori nominal\nproduk dan jumlah opsional','io'),('valid','Formulir dan pasangan\nproduk jumlah valid?','decision'),('error','Tampilkan kesalahan','io'),('restock','Ada produk\nuntuk restok?','decision'),('product','Kunci produk aktif\nperiksa batas stok'),('allowed','Produk dan\nbatas stok valid?','decision'),('purchase','Catat pengeluaran\ntambah stok dan mutasi'),('general','Catat pengeluaran umum'),('commit','Commit transaksi')])
    p.head('list');p.edge('list','record');p.edge('record','form','Ya');p.edge('form','valid');p.edge('valid','error','Tidak');p.edge('error','form');p.edge('valid','restock','Ya');p.edge('restock','product','Ya');p.edge('product','allowed');p.edge('allowed','error','Tidak');p.edge('allowed','purchase','Ya');p.edge('restock','general','Tidak');p.edge('purchase','commit');p.edge('general','commit');p.edge('commit','list');p.done('record');next(e for e in p.edges if e['a']=='record' and e['b']=='end')['label']='Tidak';add(p)
    # 33 Admin donation report
    listing('Rekap donasi oleh admin',['admin/donations'],['AdminController::donations'],'Admin melihat seluruh transaksi donasi dan total alokasi panti dari transaksi berhasil. Rekap ini terpisah dari penjualan bumbu dan tidak melakukan pencairan uang.','Ambil maksimal 200 donasi\njumlahkan alokasi panti\nuntuk status berhasil','Tampilkan daftar\ndan total donasi',role='admin')
    assert len(MODELS)==33
    # The report models each business process after its shared access guard.
    # Explicit prerequisites avoid repeating the same login branch in 24 diagrams.
    for p in MODELS:
        if not p.role:continue
        target=next(e['b'] for e in p.edges if e['a']=='access' and e['label']=='Ya')
        p.edges=[e for e in p.edges if e['a'] not in ('access','denied') and e['b'] not in ('access','denied')]
        p.edges.insert(0,{'a':'start','b':target,'label':''})
        del p.nodes['access'];del p.nodes['denied']
        for number,node in enumerate(p.nodes.values(),1):node['number']=number
        p.explanation=('Prasyarat akses admin telah terverifikasi. ' if p.role=='admin' else 'Prasyarat pengguna sudah masuk. ')+p.explanation
    return MODELS
