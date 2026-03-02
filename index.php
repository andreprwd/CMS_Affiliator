<?php
/**
 * Affiliate Product Showcase CMS (Single File)
 * Fitur: Penomoran Otomatis (0001), Search Bar, Menu Kategori (Centered Navbar), Dark Mode Switch, Auto-Fetch Metadata (v3), Admin Auth, Status Stok.
 */

session_start();

// --- KONFIGURASI KEAMANAN ---
$admin_password = "admin123"; 
// ----------------------------

$dataFile = 'products_data.json';
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, json_encode([]));
}

// Daftar kategori tetap untuk konsistensi
$categories = ["Elektronik", "Fashion", "Rumah Tangga", "Kesehatan", "Kecantikan", "Hobi", "Lainnya"];

/**
 * Fungsi Fetch Metadata Maksimal menggunakan cURL & JSON-LD Parsing
 */
if (isset($_GET['fetch_url']) && isset($_SESSION['is_admin'])) {
    header('Content-Type: application/json');
    $url = $_GET['fetch_url'];
    
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        echo json_encode(['title' => '', 'image' => '', 'error' => 'URL tidak valid']);
        exit;
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
    curl_setopt($ch, CURLOPT_ENCODING, ""); 
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $headers = [
        "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36",
        "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8",
        "Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7",
        "Cache-Control: max-age=0"
    ];
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    $html = curl_exec($ch);
    curl_close($ch);
    
    $res = ['title' => '', 'image' => ''];
    if ($html) {
        if (preg_match('/<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)) $res['title'] = html_entity_decode($m[1]);
        elseif (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:title["\']/i', $html, $m)) $res['title'] = html_entity_decode($m[1]);

        if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)) $res['image'] = $m[1];
        elseif (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']/i', $html, $m)) $res['image'] = $m[1];

        if (empty($res['title']) && preg_match('/<title>([^<]+)<\/title>/i', $html, $m)) {
            $res['title'] = trim(html_entity_decode($m[1]));
        }
    }
    echo json_encode($res);
    exit;
}

function getProducts() {
    global $dataFile;
    return json_decode(file_get_contents($dataFile), true) ?: [];
}

function saveProducts($products) {
    global $dataFile;
    file_put_contents($dataFile, json_encode($products, JSON_PRETTY_PRINT));
}

// Logik Autentikasi
$error = "";
if (isset($_POST['login'])) {
    if ($_POST['password'] === $admin_password) {
        $_SESSION['is_admin'] = true;
        header("Location: ?admin=1");
        exit;
    } else { $error = "Kata laluan salah!"; }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: ?");
    exit;
}

$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
$showAdminUI = isset($_GET['admin']) && $isAdmin;
$showLoginForm = isset($_GET['admin']) && !$isAdmin;

// Logik CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin && !isset($_POST['login'])) {
    $action = $_POST['action'] ?? '';
    $products = getProducts();
    $status_msg = "";

    if ($action === 'add' || $action === 'edit') {
        if ($action === 'add') {
            $last_num = 0;
            if (!empty($products)) {
                $numbers = array_map(fn($p) => (int)($p['no'] ?? 0), $products);
                $last_num = max($numbers);
            }
            $new_no = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);

            $newProduct = [
                'id' => uniqid(),
                'no' => $new_no,
                'name' => htmlspecialchars($_POST['name']),
                'price' => htmlspecialchars($_POST['price']),
                'link' => $_POST['link'],
                'media_type' => $_POST['media_type'],
                'media_url' => $_POST['media_url'],
                'category' => htmlspecialchars($_POST['category']),
                'status' => $_POST['status'] ?? 'available',
                'description' => htmlspecialchars($_POST['description'])
            ];
            array_unshift($products, $newProduct);
            $status_msg = "added";
        } else {
            foreach ($products as &$p) {
                if ($p['id'] === $_POST['id']) {
                    $p['name'] = htmlspecialchars($_POST['name']);
                    $p['price'] = htmlspecialchars($_POST['price']);
                    $p['link'] = $_POST['link'];
                    $p['media_type'] = $_POST['media_type'];
                    $p['media_url'] = $_POST['media_url'];
                    $p['category'] = htmlspecialchars($_POST['category']);
                    $p['status'] = $_POST['status'] ?? 'available';
                    $p['description'] = htmlspecialchars($_POST['description']);
                    break;
                }
            }
            $status_msg = "updated";
        }
        saveProducts($products);
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        $products = array_filter($products, fn($p) => $p['id'] !== $id);
        saveProducts(array_values($products));
        $status_msg = "deleted";
    }

    header("Location: ?admin=1&msg=" . $status_msg);
    exit;
}

$message = "";
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'added': $message = "Produk berjaya ditambah!"; break;
        case 'updated': $message = "Produk berjaya dikemas kini!"; break;
        case 'deleted': $message = "Produk berjaya dipadam!"; break;
    }
}

$allProducts = getProducts();
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Affiliate Pro Engine - Galeri Produk Pilihan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        }
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; scroll-behavior: smooth; }
        .product-card { transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.3s ease; }
        .product-card:hover { transform: translateY(-8px); }
        .sold-out { filter: grayscale(0.8); }
        .sold-out-overlay { background: rgba(0,0,0,0.4); backdrop-filter: blur(2px); }
        ::-webkit-scrollbar { height: 6px; width: 6px; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        
        .mode-switch { position: relative; width: 56px; height: 30px; background: #e2e8f0; border-radius: 999px; cursor: pointer; transition: all 0.4s ease; border: 1px solid rgba(0,0,0,0.05); }
        .dark .mode-switch { background: #334155; border-color: #475569; }
        .mode-dot { position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; background: #ffffff; border-radius: 50%; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .dark .mode-dot { transform: translateX(26px); background: #1e293b; color: #fbbf24; }
        
        .category-nav-item { position: relative; transition: all 0.3s ease; white-space: nowrap; cursor: pointer; }
        .category-nav-item::after { content: ''; position: absolute; bottom: -4px; left: 50%; width: 0; height: 2.5px; background: #4f46e5; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); transform: translateX(-50%); border-radius: 99px; }
        .category-nav-item.active-category::after { width: 100%; }
        .category-nav-item.active-category { color: #4f46e5; font-weight: 800; }
        .dark .category-nav-item.active-category { color: #818cf8; }
        .dark .category-nav-item::after { background: #818cf8; }
    </style>
</head>
<body class="bg-[#F8FAFC] dark:bg-slate-950 text-slate-900 dark:text-slate-100 transition-colors duration-300">

    <!-- Navbar Utama -->
    <nav class="bg-white/80 dark:bg-slate-900/80 backdrop-blur-xl border-b border-slate-200/50 dark:border-slate-800 sticky top-0 z-[60]">
        <div class="max-w-7xl mx-auto px-4 h-16 flex justify-between items-center">
            <div class="flex items-center gap-2">
                <div class="bg-indigo-600 p-2 rounded-xl text-white shadow-lg shadow-indigo-200 dark:shadow-none">
                    <i data-lucide="package" class="w-5 h-5"></i>
                </div>
                <!-- Jenama diubah kepada Affiliate Pro Engine -->
                <span class="text-xl font-extrabold tracking-tighter italic text-slate-800 dark:text-white">Affiliate<span class="text-indigo-600"> Pro Engine</span></span>
            </div>
            
            <div class="flex items-center gap-4">
                <div onclick="toggleDarkMode()" class="mode-switch flex items-center" id="modeSwitch">
                    <div class="mode-dot">
                        <i data-lucide="sun" class="w-3.5 h-3.5 block dark:hidden text-slate-500"></i>
                        <i data-lucide="moon" class="w-3.5 h-3.5 hidden dark:block text-amber-400"></i>
                    </div>
                </div>

                <?php if ($isAdmin): ?>
                    <div class="flex items-center gap-2">
                        <a href="?logout=1" class="text-red-500 dark:text-red-400 text-sm font-bold p-2 flex items-center gap-1 hover:bg-red-50 dark:hover:bg-red-950/30 rounded-xl transition"><i data-lucide="log-out" class="w-4 h-4"></i> <span class="hidden md:inline">Keluar</span></a>
                    </div>
                <?php else: ?>
                    <a href="?admin=1" class="text-slate-300 dark:text-slate-600 hover:text-indigo-600 dark:hover:text-indigo-400 p-2 transition-colors"><i data-lucide="lock" class="w-5 h-5"></i></a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <?php if ($showLoginForm): ?>
    <div class="min-h-[80vh] flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 p-10 rounded-[2.5rem] shadow-2xl w-full max-w-md border border-slate-100 dark:border-slate-800">
            <div class="text-center mb-8">
                <h1 class="text-2xl font-black text-slate-800 dark:text-white tracking-tight">Admin Access</h1>
                <p class="text-slate-400 dark:text-slate-500 text-sm">Log masuk untuk mengurus produk</p>
            </div>
            <?php if ($error): ?><div class="mb-4 p-4 bg-red-50 dark:bg-red-950/30 text-red-500 dark:text-red-400 rounded-2xl text-xs font-bold text-center border border-red-100 dark:border-red-900"><?php echo $error; ?></div><?php endif; ?>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="login" value="1">
                <input type="password" name="password" required class="w-full px-6 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white border-none focus:ring-2 focus:ring-indigo-600 transition outline-none" placeholder="Kata Laluan Admin">
                <button type="submit" class="w-full bg-slate-900 dark:bg-indigo-600 text-white py-4 rounded-2xl font-black shadow-xl hover:bg-indigo-600 transition">Buka Papan Pemuka</button>
            </form>
        </div>
    </div>
    <?php else: ?>

    <header class="max-w-7xl mx-auto pt-10 px-4">
        <div class="bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-800 rounded-[3rem] p-8 md:p-14 text-center text-white relative shadow-2xl shadow-indigo-200 dark:shadow-none overflow-hidden">
            <div class="relative z-10 max-w-2xl mx-auto">
                <h1 class="text-3xl md:text-5xl font-black mb-4 tracking-tight">Koleksi Produk Pilihan</h1>
                <p class="text-indigo-100 mb-8 font-medium italic opacity-90">Cari nombor produk impian anda di bawah!</p>
                
                <div class="relative group mb-2">
                    <div class="absolute inset-y-0 left-6 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-600">
                        <i data-lucide="search" class="w-6 h-6 transition-colors"></i>
                    </div>
                    <input type="text" id="searchInput" placeholder="Cari nombor (0001) atau nama produk..." class="w-full pl-16 pr-8 py-6 rounded-[2.5rem] bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-2xl border-none focus:ring-4 focus:ring-white/20 dark:focus:ring-indigo-500/30 outline-none font-bold text-lg transition-all">
                </div>
            </div>
        </div>
    </header>

    <!-- NAVBAR KATEGORI -->
    <div class="bg-white dark:bg-slate-900 border-b border-slate-100 dark:border-slate-800 mt-8 sticky top-16 z-50 transition-colors">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex items-center justify-start md:justify-center gap-6 md:gap-12 overflow-x-auto hide-scrollbar py-4 px-4 min-w-full">
                <button onclick="filterCategory('All')" class="category-nav-item active-category text-sm font-bold tracking-tight text-slate-500 dark:text-slate-400 hover:text-indigo-600 transition-colors" data-category="All">
                    Semua
                </button>
                <?php foreach ($categories as $cat): ?>
                    <button onclick="filterCategory('<?php echo $cat; ?>')" class="category-nav-item text-sm font-bold tracking-tight text-slate-500 dark:text-slate-400 hover:text-indigo-600 transition-colors" data-category="<?php echo $cat; ?>">
                        <?php echo $cat; ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <main class="max-w-7xl mx-auto px-4 py-12">
        <?php if ($message): ?>
            <div id="toast" class="mb-8 p-5 bg-slate-900 dark:bg-indigo-600 text-white flex justify-between items-center rounded-3xl shadow-2xl animate-in slide-in-from-top duration-500">
                <span class="font-bold flex items-center gap-3"><i data-lucide="check-circle" class="w-5 h-5 text-green-400 dark:text-white"></i> <?php echo $message; ?></span>
                <button onclick="document.getElementById('toast').remove()"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
        <?php endif; ?>

        <?php if ($showAdminUI): ?>
            <div class="mb-10 flex flex-wrap gap-4 justify-between items-center bg-white dark:bg-slate-900 p-6 rounded-[2rem] border border-slate-100 dark:border-slate-800 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-indigo-50 dark:bg-indigo-950/40 rounded-2xl flex items-center justify-center text-indigo-600 dark:text-indigo-400 shadow-inner"><i data-lucide="database"></i></div>
                    <div>
                        <p class="text-slate-400 dark:text-slate-500 text-xs font-bold uppercase tracking-wider">Jumlah Katalog</p>
                        <p class="text-slate-900 dark:text-white font-black text-xl leading-none"><?php echo count($allProducts); ?> <span class="text-sm font-medium">Item</span></p>
                    </div>
                </div>
                <button onclick="openModal('add')" class="bg-indigo-600 text-white flex items-center gap-2 px-8 py-4 rounded-2xl font-black hover:bg-indigo-700 transition shadow-lg active:scale-95">
                    <i data-lucide="plus-circle" class="w-5 h-5"></i> Tambah Produk
                </button>
            </div>
        <?php endif; ?>

        <div id="productGrid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-8">
            <?php foreach ($allProducts as $product): 
                $isAvailable = ($product['status'] ?? 'available') === 'available';
                $rawNumber = preg_replace('/[^0-9]/', '', $product['price']);
                $displayPrice = (!empty($rawNumber)) ? 'RM ' . number_format((float)$rawNumber, 0, '.', ',') : $product['price'];
            ?>
                <div class="product-item bg-white dark:bg-slate-900 rounded-[2.5rem] overflow-hidden border border-slate-100 dark:border-slate-800 product-card flex flex-col relative group <?php echo !$isAvailable ? 'sold-out' : ''; ?> shadow-sm dark:shadow-none" 
                     data-search="<?php echo strtolower($product['no'] . ' ' . $product['name'] . ' ' . $product['category']); ?>"
                     data-cat="<?php echo $product['category']; ?>">
                    
                    <div class="relative aspect-square bg-slate-100 dark:bg-slate-800 overflow-hidden">
                        <img src="<?php echo $product['media_url']; ?>" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" loading="lazy" onerror="this.src='https://placehold.co/600x600?text=Produk'">
                        <div class="absolute top-4 left-4 z-20">
                            <span class="bg-slate-900/90 dark:bg-indigo-600/90 backdrop-blur-md text-white text-[10px] font-black px-3 py-1.5 rounded-full shadow-xl border border-white/10">
                                #<?php echo $product['no']; ?>
                            </span>
                        </div>
                        <?php if(!$isAvailable): ?>
                            <div class="absolute inset-0 z-30 flex items-center justify-center sold-out-overlay">
                                <span class="bg-white dark:bg-slate-950 text-slate-900 dark:text-white px-4 py-2 rounded-xl font-black text-[10px] shadow-2xl uppercase tracking-tighter">Habis Stok</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="p-5 md:p-6 flex-grow flex flex-col">
                        <div class="flex items-start mb-2">
                            <span class="text-[9px] font-black text-indigo-600 dark:text-indigo-400 uppercase tracking-widest bg-indigo-50 dark:bg-indigo-950/50 px-2.5 py-1 rounded-lg border border-indigo-100 dark:border-indigo-900/50"><?php echo $product['category']; ?></span>
                        </div>
                        <h3 class="font-bold text-slate-800 dark:text-slate-200 text-sm md:text-base mb-2 line-clamp-2 h-10 md:h-12 leading-snug">
                            <?php echo $product['no']; ?>. <?php echo $product['name']; ?>
                        </h3>
                        <p class="text-indigo-600 dark:text-indigo-400 font-black text-xl mb-5"><?php echo $displayPrice; ?></p>
                        
                        <?php if($isAvailable): ?>
                            <a href="<?php echo $product['link']; ?>" target="_blank" class="mt-auto w-full bg-slate-900 dark:bg-slate-800 text-white text-center py-4 rounded-2xl text-xs font-black flex items-center justify-center gap-2 hover:bg-indigo-600 dark:hover:bg-indigo-600 transition shadow-lg active:scale-95">
                                BELI SEKARANG <i data-lucide="external-link" class="w-3 h-3"></i>
                            </a>
                        <?php else: ?>
                            <button disabled class="mt-auto w-full bg-slate-200 dark:bg-slate-800 text-slate-400 dark:text-slate-600 text-center py-4 rounded-2xl text-xs font-black cursor-not-allowed uppercase">Habis Stok</button>
                        <?php endif; ?>
                    </div>

                    <?php if ($isAdmin): ?>
                        <div class="absolute top-3 right-3 flex flex-col gap-2 z-40 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                            <button onclick='openModal("edit", <?php echo json_encode($product); ?>)' class="bg-white dark:bg-slate-800 p-2.5 rounded-full shadow-xl text-blue-600 dark:text-blue-400 border border-slate-100 dark:border-slate-700 hover:bg-blue-600 hover:text-white transition-all transform hover:scale-110">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </button>
                            <form method="POST" onsubmit="return confirm('Padam produk #<?php echo $product['no']; ?>?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                <button type="submit" class="bg-white dark:bg-slate-800 p-2.5 rounded-full shadow-xl text-red-500 dark:text-red-400 border border-slate-100 dark:border-slate-700 hover:bg-red-600 hover:text-white transition-all transform hover:scale-110">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="noResults" class="hidden py-32 text-center animate-in fade-in">
            <div class="bg-slate-100 dark:bg-slate-900 w-24 h-24 rounded-full flex items-center justify-center mx-auto mb-6 text-slate-300 dark:text-slate-800">
                <i data-lucide="search-x" class="w-12 h-12"></i>
            </div>
            <h3 class="text-2xl font-black text-slate-800 dark:text-white tracking-tight">Produk Tidak Dijumpai</h3>
            <p class="text-slate-400 dark:text-slate-600 font-medium mt-2">Cuba kata kunci lain atau tukar kategori.</p>
        </div>
    </main>
    <?php endif; ?>

    <!-- Modal Form (Admin Only) -->
    <?php if ($isAdmin): ?>
    <div id="productModal" class="fixed inset-0 bg-slate-900/60 dark:bg-black/80 backdrop-blur-md z-[100] hidden items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-900 rounded-[3rem] w-full max-w-xl shadow-2xl animate-in zoom-in overflow-hidden border border-transparent dark:border-slate-800">
            <div class="p-8 border-b dark:border-slate-800 flex justify-between items-center bg-slate-50/50 dark:bg-slate-900/50">
                <h2 id="modalTitle" class="text-2xl font-black italic tracking-tighter text-slate-800 dark:text-white">Pengurusan Produk</h2>
                <button onclick="closeModal()" class="bg-white dark:bg-slate-800 p-2.5 rounded-full text-slate-400 shadow-sm transition"><i data-lucide="x"></i></button>
            </div>
            
            <form id="productForm" method="POST" class="p-8 space-y-5 max-h-[75vh] overflow-y-auto">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="productId">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-1">Link Affiliate</label>
                        <div class="flex gap-2 mt-1">
                            <input type="text" name="link" id="link" required class="flex-grow px-6 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 border-none focus:ring-2 focus:ring-indigo-600 outline-none transition font-medium text-slate-900 dark:text-white" placeholder="Link Shopee / Tiktok...">
                            <button type="button" id="btnFetch" class="bg-indigo-600 text-white px-6 rounded-2xl font-black text-[10px] uppercase flex items-center gap-2 hover:bg-indigo-700 transition shrink-0">
                                <i data-lucide="zap" class="w-4 h-4" id="fetchIcon"></i> Ambil
                            </button>
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-1">Nama Produk</label>
                        <input type="text" name="name" id="name" required class="w-full px-6 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white border-none focus:ring-2 focus:ring-indigo-600 outline-none mt-1 font-bold shadow-inner">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-1">Harga (Titik Automatik)</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 font-bold">RM</span>
                            <input type="text" name="price" id="priceInput" required class="w-full pl-11 pr-6 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white border-none focus:ring-2 focus:ring-indigo-600 outline-none mt-1 font-bold shadow-inner" placeholder="0">
                        </div>
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-1">Kategori</label>
                        <select name="category" id="category" required class="w-full px-6 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white border-none focus:ring-2 focus:ring-indigo-600 outline-none mt-1 font-bold shadow-inner cursor-pointer">
                            <option value="" disabled selected>Pilih Kategori</option>
                            <?php foreach($categories as $catOption): ?>
                                <option value="<?php echo $catOption; ?>"><?php echo $catOption; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-1">URL Gambar Produk</label>
                        <div class="flex gap-3 items-center mt-1">
                            <input type="text" name="media_url" id="media_url" required oninput="updatePreview(this.value)" class="flex-grow px-6 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white border-none focus:ring-2 focus:ring-indigo-600 outline-none transition shadow-inner" placeholder="https://...">
                            <div class="w-14 h-14 bg-slate-100 dark:bg-slate-800 rounded-2xl overflow-hidden shrink-0 border border-slate-100 dark:border-slate-700 shadow-inner flex items-center justify-center">
                                <img id="preview-img" src="" class="w-full h-full object-cover hidden">
                                <i data-lucide="image" class="text-slate-300 dark:text-slate-700 w-6 h-6" id="preview-placeholder"></i>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-1">Format</label>
                        <select name="media_type" id="media_type" class="w-full px-6 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white border-none text-xs font-black focus:ring-2 focus:ring-indigo-600 mt-1 cursor-pointer">
                            <option value="image">Gambar</option>
                            <option value="video">Video</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest ml-1">Status Stok</label>
                        <select name="status" id="status" class="w-full px-6 py-4 rounded-2xl bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white border-none text-xs font-black focus:ring-2 focus:ring-indigo-600 mt-1 cursor-pointer">
                            <option value="available">Tersedia</option>
                            <option value="unavailable">Habis Stok</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="w-full bg-slate-900 dark:bg-indigo-600 text-white py-6 rounded-[2rem] font-black text-lg hover:bg-indigo-600 dark:hover:bg-indigo-700 transition shadow-2xl active:scale-95 transform uppercase tracking-tighter">Simpan Produk</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Teks Footer diubah kepada Copyright © 2026 Affiliate Pro Engine -->
    <footer class="py-24 text-center border-t border-slate-100 dark:border-slate-900 bg-white dark:bg-slate-950 mt-20 transition-colors">
        <p class="text-slate-300 dark:text-slate-800 text-[10px] font-black tracking-[0.4em] uppercase mb-4 italic">Affiliate Pro Engine v2.7</p>
        <p class="text-slate-500 dark:text-slate-600 text-sm font-bold">Copyright © 2026 Affiliate Pro Engine. Semua Hak Dilindungi.</p>
    </footer>

    <script>
        lucide.createIcons();

        function toggleDarkMode() {
            const html = document.documentElement;
            if (html.classList.contains('dark')) {
                html.classList.remove('dark');
                localStorage.theme = 'light';
            } else {
                html.classList.add('dark');
                localStorage.theme = 'dark';
            }
            lucide.createIcons();
        }

        let currentCategory = 'All';

        function filterCategory(cat) {
            currentCategory = cat;
            
            document.querySelectorAll('.category-nav-item').forEach(btn => {
                if (btn.getAttribute('data-category') === cat) {
                    btn.classList.add('active-category');
                } else {
                    btn.classList.remove('active-category');
                }
            });

            applyFilters();
        }

        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        function applyFilters() {
            const term = searchInput ? searchInput.value.toLowerCase().trim() : '';
            const items = document.querySelectorAll('.product-item');
            const noResults = document.getElementById('noResults');
            let hasMatch = false;

            items.forEach(card => {
                const searchData = card.getAttribute('data-search');
                const productCat = card.getAttribute('data-cat');
                
                const matchesSearch = searchData.includes(term);
                const matchesCategory = (currentCategory === 'All' || productCat === currentCategory);

                if (matchesSearch && matchesCategory) {
                    card.style.display = 'flex';
                    hasMatch = true;
                } else {
                    card.style.display = 'none';
                }
            });

            if (noResults) noResults.classList.toggle('hidden', hasMatch);
        }

        const priceInput = document.getElementById('priceInput');
        if (priceInput) {
            priceInput.addEventListener('input', function(e) {
                let numberString = this.value.replace(/[^,\d]/g, '').toString();
                let split = numberString.split(',');
                let sisa = split[0].length % 3;
                let rupiah = split[0].substr(0, sisa);
                let ribuan = split[0].substr(sisa).match(/\d{3}/gi);

                if (ribuan) {
                    let separator = sisa ? '.' : '';
                    rupiah += separator + ribuan.join('.');
                }

                rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
                this.value = rupiah;
            });
        }

        const modal = document.getElementById('productModal');
        const previewImg = document.getElementById('preview-img');
        const previewPlaceholder = document.getElementById('preview-placeholder');

        function updatePreview(url) {
            if (url && url.startsWith('http')) { 
                previewImg.src = url; 
                previewImg.classList.remove('hidden'); 
                if(previewPlaceholder) previewPlaceholder.classList.add('hidden');
                previewImg.onerror = () => {
                    previewImg.classList.add('hidden');
                    if(previewPlaceholder) previewPlaceholder.classList.remove('hidden');
                };
            } else { 
                previewImg.classList.add('hidden'); 
                if(previewPlaceholder) previewPlaceholder.classList.remove('hidden');
            }
        }

        function openModal(mode, data = null) {
            if(!modal) return;
            modal.classList.remove('hidden'); modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            
            if (mode === 'edit' && data) {
                document.getElementById('modalTitle').innerText = 'Edit Produk #' + data.no;
                document.getElementById('formAction').value = 'edit';
                document.getElementById('productId').value = data.id;
                document.getElementById('name').value = data.name;
                
                let priceValue = data.price.replace(/[^0-9]/g, '');
                let formatted = new Intl.NumberFormat('id-ID').format(priceValue);
                document.getElementById('priceInput').value = formatted;
                
                document.getElementById('category').value = data.category;
                document.getElementById('media_type').value = data.media_type;
                document.getElementById('media_url').value = data.media_url;
                document.getElementById('link').value = data.link;
                document.getElementById('status').value = data.status || 'available';
                updatePreview(data.media_url);
            } else {
                document.getElementById('modalTitle').innerText = 'Tambah Produk Baru';
                document.getElementById('formAction').value = 'add';
                document.getElementById('productForm').reset();
                updatePreview('');
            }
        }

        function closeModal() { if(modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); document.body.style.overflow = 'auto'; } }

        const btnFetch = document.getElementById('btnFetch');
        if (btnFetch) {
            btnFetch.addEventListener('click', async () => {
                const link = document.getElementById('link').value;
                if (!link) return alert('Sila tampal pautan produk!');
                const icon = document.getElementById('fetchIcon');
                btnFetch.disabled = true; icon.classList.add('animate-spin');
                try {
                    const fetchUrl = window.location.pathname + '?fetch_url=' + encodeURIComponent(link);
                    const response = await fetch(fetchUrl);
                    const data = await response.json();
                    if (data.title) document.getElementById('name').value = data.title;
                    if (data.image) { 
                        document.getElementById('media_url').value = data.image; 
                        updatePreview(data.image); 
                    }
                } catch (e) { alert('Gagal mengambil data produk.'); }
                finally { btnFetch.disabled = false; icon.classList.remove('animate-spin'); }
            });
        }
        if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    </script>
</body>
</html>