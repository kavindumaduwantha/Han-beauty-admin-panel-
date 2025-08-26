<?php
// ---------- PHP: data ----------
session_start();
include("config.php"); // uses han_beauty DB

if (!isset($_SESSION["admin"])) {
  header("Location: login.php"); exit;
}
$admin = $_SESSION["admin"];

// KPI totals
$totalProducts = (int)$conn->query("SELECT COUNT(*) c FROM products")->fetch_assoc()['c'];
$totalOrders   = (int)$conn->query("SELECT COUNT(*) c FROM orders")->fetch_assoc()['c'];

// stock breakdown
$lowStock = (int)$conn->query("SELECT COUNT(*) c FROM products WHERE stock BETWEEN 1 AND 2")->fetch_assoc()['c'];
$outStock = (int)$conn->query("SELECT COUNT(*) c FROM products WHERE stock <= 0")->fetch_assoc()['c'];
$inStock  = (int)$conn->query("SELECT COUNT(*) c FROM products WHERE stock >= 3")->fetch_assoc()['c'];

// recent products (last 4)
$recent = $conn->query("
  SELECT p.product_id, p.product_name, p.brand_name, p.stock,
         COALESCE(c.category_name,'-') AS category_name
  FROM products p
  LEFT JOIN product_category c ON c.category_id = p.category_id
  ORDER BY p.product_id DESC LIMIT 4
");

// low stock table (<3)
$lowRows = $conn->query("
  SELECT p.product_id, p.product_name, p.brand_name, p.stock,
         COALESCE(c.category_name,'-') AS category_name
  FROM products p
  LEFT JOIN product_category c ON c.category_id = p.category_id
  WHERE p.stock < 3
  ORDER BY p.stock ASC, p.product_name ASC
");

// orders per month (current year)
$year = date('Y');
$oms = $conn->query("
  SELECT MONTH(order_date) m, COUNT(*) total
  FROM orders
  WHERE YEAR(order_date) = $year
  GROUP BY MONTH(order_date)
  ORDER BY m
");
$months = array_fill(1,12,0);
while ($r = $oms->fetch_assoc()) { $months[(int)$r['m']] = (int)$r['total']; }
$monthLabels = [];
$monthValues = [];
for ($i=1;$i<=12;$i++){
  $monthLabels[] = date('M', mktime(0,0,0,$i,1));
  $monthValues[] = $months[$i];
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<title>Dashboard — Han Beauty</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>
<style>
:root{
  --bg:#0b0f1a;
  --panel:#11162a;
  --panel-soft:#131a33;
  --text:#e8ecff;
  --muted:#9aa4c7;
  --primary:#6c63ff;   /* indigo */
  --accent:#ff47a3;    /* pink */
  --green:#3cd4a0;
  --warning:#ffb020;
  --danger:#ff5d5d;
  --card-radius:18px;
  --shadow:0 12px 30px rgba(0,0,0,.35);
}
*{box-sizing:border-box}
html,body{height:100%}
body{
  margin:0; font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto;
  background:
    radial-gradient(1200px 600px at -10% -10%, rgba(255,71,163,.25), transparent 60%),
    radial-gradient(900px 500px at 110% 0%, rgba(108,99,255,.20), transparent 55%),
    linear-gradient(180deg,#0a0d18 0%, #0b0f1a 60%);
  color:var(--text);
}

/* Layout */
.app{display:grid; grid-template-columns:260px 1fr; min-height:100vh}
.sidebar{
  position:sticky; top:0; height:100vh; padding:24px 18px;
  background:linear-gradient(180deg,#0d1230,#0a0e22);
  border-right:1px solid rgba(255,255,255,.06);
}
.brand{display:flex; align-items:center; gap:10px; font-weight:800; letter-spacing:.5px}
.brand-badge{
  width:36px; height:36px; display:grid; place-items:center; border-radius:12px;
  background:linear-gradient(135deg,var(--accent),var(--primary));
  box-shadow:0 8px 24px rgba(255,71,163,.35);
}
.nav{margin-top:30px; display:grid; gap:8px}
.nav a{
  display:flex; align-items:center; gap:12px; padding:12px 14px; border-radius:12px;
  color:var(--muted); text-decoration:none; transition:.2s ease;
}
.nav a:hover{background:rgba(255,255,255,.04); color:var(--text)}
.nav a.active{background:linear-gradient(135deg,rgba(108,99,255,.22),rgba(255,71,163,.22)); color:var(--text)}

.main{padding:24px}
.topbar{
  display:flex; align-items:center; gap:16px; justify-content:space-between; margin-bottom:18px;
}
.search{
  flex:1; max-width:520px; position:relative;
}
.search input{
  width:100%; background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.08);
  color:var(--text); border-radius:14px; padding:12px 14px 12px 40px; outline:none;
  box-shadow:inset 0 0 0 1px transparent; transition:.2s;
}
.search input:focus{box-shadow:inset 0 0 0 1px var(--primary)}
.search .icon{position:absolute; left:12px; top:10px; opacity:.7}
.welcome{font-weight:700; font-size:20px}
.user{display:flex; align-items:center; gap:12px; color:var(--muted)}
.user b{color:var(--text)}

.grid{
  display:grid; gap:18px;
  grid-template-columns: repeat(12, 1fr);
}
.card{
  background:linear-gradient(180deg,var(--panel),var(--panel-soft));
  border:1px solid rgba(255,255,255,.06);
  border-radius:var(--card-radius); padding:18px; box-shadow:var(--shadow);
}
.kpi{display:flex; align-items:center; justify-content:space-between}
.kpi h4{margin:0; font-weight:700; letter-spacing:.3px}
.kpi .num{font-size:28px; font-weight:800}
.badge{font-size:12px; padding:4px 8px; border-radius:999px; color:#0b0f1a; font-weight:700}
.badge.green{background:var(--green)}
.badge.warn{background:var(--warning)}
.badge.accent{background:var(--accent); color:white}

.pink-panel{
  background:linear-gradient(135deg, rgba(255,71,163,.18), rgba(108,99,255,.12));
  border:1px solid rgba(255,255,255,.08);
}

.product-row{display:flex; gap:14px; align-items:center}
.pill{font-size:12px; padding:4px 8px; border-radius:999px; background:rgba(255,255,255,.08); color:var(--muted)}

.product-card{
  background:linear-gradient(160deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
  border:1px solid rgba(255,255,255,.08); border-radius:16px; padding:14px;
  display:grid; gap:8px;
}
.product-title{font-weight:700}
.product-meta{font-size:12px; color:var(--muted)}
.product-tag{font-size:11px; padding:3px 8px; border-radius:999px; background:rgba(108,99,255,.25)}

.table{width:100%; border-collapse:collapse}
.table th,.table td{padding:12px 10px; text-align:left; border-bottom:1px dashed rgba(255,255,255,.08); color:var(--text)}
.table th{color:var(--muted); font-weight:600; letter-spacing:.4px}
.btn{
  padding:8px 12px; border-radius:10px; border:none; cursor:pointer; color:white; font-weight:700;
  background:linear-gradient(135deg,var(--primary),var(--accent)); box-shadow:0 8px 20px rgba(108,99,255,.35);
}
.btn.soft{background:rgba(255,255,255,.08); color:var(--text)}
.link{color:#a1aafb; text-decoration:none}

/* grid placement */
.col-3{grid-column:span 3}
.col-4{grid-column:span 4}
.col-5{grid-column:span 5}
.col-6{grid-column:span 6}
.col-7{grid-column:span 7}
.col-8{grid-column:span 8}
.col-12{grid-column:span 12}

/* modal */
.modal-backdrop{position:fixed; inset:0; background:rgba(0,0,0,.55); display:none; align-items:center; justify-content:center}
.modal{background:#0f1430; border:1px solid rgba(255,255,255,.1); padding:20px; border-radius:14px; width:360px}
.modal h3{margin:0 0 10px 0}
.modal .row{display:grid; gap:8px; margin:10px 0}
.modal.show + .modal-backdrop,
.modal-backdrop.show{display:flex}
</style>
</head>
<body>
<div class="app">
  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-badge">💮</div>
      <div>Han Beauty</div>
    </div>
    <nav class="nav">
      <a class="active" href="dashboard.php">🏠 Dashboard</a>
      <a href="add_products.php">➕ Add Products</a>
      <a href="view_products.php">📦 View Products</a>
      <a href="view_brands.php">🏷️ View by Brand</a>
      <a href="logout.php">🚪 Logout</a>
    </nav>
  </aside>

  <!-- Main -->
  <main class="main">
    <div class="topbar">
      <div class="welcome">Hello, <b><?php echo htmlspecialchars($admin); ?></b> 👋</div>
      <div class="search">
        <span class="icon">🔎</span>
        <input placeholder="Search products…" />
      </div>
      <div class="user">Admin • <b>Han Beauty</b></div>
    </div>

    <div class="grid">
      <!-- KPIs -->
      <div class="card kpi col-3">
        <div>
          <h4>Total Products</h4>
          <div class="num"><?php echo $totalProducts; ?></div>
        </div>
        <span class="badge green">Live</span>
      </div>
      <div class="card kpi col-3">
        <div>
          <h4>Total Orders</h4>
          <div class="num"><?php echo $totalOrders; ?></div>
        </div>
        <span class="badge accent">Y<?php echo date('y'); ?></span>
      </div>
      <div class="card kpi col-3">
        <div>
          <h4>Low in Stock</h4>
          <div class="num"><?php echo $lowStock; ?></div>
        </div>
        <span class="badge warn">Under 3</span>
      </div>
      <div class="card kpi col-3">
        <div>
          <h4>Out of Stock</h4>
          <div class="num"><?php echo $outStock; ?></div>
        </div>
        <span class="badge" style="background:var(--danger);color:#fff">Action</span>
      </div>

      <!-- Hero / Featured -->
      <div class="card pink-panel col-8">
        <div class="product-row">
          <div style="flex:1">
            <h3 style="margin:0 0 6px 0;">Facial Care Overview</h3>
            <div class="pill">Live inventory • auto-updates</div>
          </div>
          <button class="btn" onclick="location.href='add_products.php'">+ Add Item</button>
        </div>
        <div style="height:10px"></div>
        <div class="grid" style="grid-template-columns:repeat(4,1fr); gap:14px">
          <?php while($rp = $recent->fetch_assoc()): ?>
            <div class="product-card">
              <div class="product-title"><?php echo htmlspecialchars($rp['product_name']); ?></div>
              <div class="product-meta"><?php echo htmlspecialchars($rp['brand_name'] ?: '—'); ?> • <?php echo htmlspecialchars($rp['category_name']); ?></div>
              <div><span class="product-tag">Stock: <?php echo (int)$rp['stock']; ?></span></div>
              <a class="link" href="view_products.php#p<?php echo $rp['product_id']; ?>">Open →</a>
            </div>
          <?php endwhile; ?>
        </div>
      </div>

      <!-- Donut -->
      <div class="card col-4">
        <h4 style="margin-top:0">Inventory Breakdown</h4>
        <canvas id="donut" height="200"></canvas>
        <div style="display:flex; gap:8px; margin-top:10px">
          <span class="pill">In-stock ≥3: <?php echo $inStock; ?></span>
          <span class="pill">Low (1–2): <?php echo $lowStock; ?></span>
          <span class="pill">Out: <?php echo $outStock; ?></span>
        </div>
      </div>

      <!-- Orders chart -->
      <div class="card col-7">
        <h4 style="margin-top:0">Orders per Month (<?php echo $year; ?>)</h4>
        <canvas id="orders" height="120"></canvas>
      </div>

      <!-- Low stock table -->
      <div class="card col-5">
        <h4 style="margin-top:0">⚠️ Low Stock Products</h4>
        <table class="table">
          <thead>
            <tr>
              <th>ID</th><th>Product</th><th>Brand</th><th>Category</th><th>Stock</th><th></th>
            </tr>
          </thead>
          <tbody>
            <?php if($lowRows->num_rows===0): ?>
              <tr><td colspan="6" style="color:var(--muted)">All good! No low stock.</td></tr>
            <?php endif; ?>
            <?php while($ls = $lowRows->fetch_assoc()): ?>
              <tr id="row-<?php echo $ls['product_id']; ?>">
                <td><?php echo $ls['product_id']; ?></td>
                <td><?php echo htmlspecialchars($ls['product_name']); ?></td>
                <td><?php echo htmlspecialchars($ls['brand_name'] ?: '—'); ?></td>
                <td><?php echo htmlspecialchars($ls['category_name']); ?></td>
                <td><b><?php echo (int)$ls['stock']; ?></b></td>
                <td><button class="btn soft" onclick="openEdit(<?php echo $ls['product_id']; ?>,'<?php echo htmlspecialchars(addslashes($ls['product_name'])); ?>',<?php echo (int)$ls['stock']; ?>)">Edit</button></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<!-- Edit Modal -->
<div id="backdrop" class="modal-backdrop"></div>
<div id="modal" class="modal" style="display:none">
  <h3>Update Stock</h3>
  <div class="row">
    <label id="m-name" style="color:var(--muted)"></label>
    <input id="m-qty" type="number" min="0" style="padding:10px;border-radius:10px;border:1px solid rgba(255,255,255,.15);background:#0c1230;color:#fff">
    <input id="m-id" type="hidden">
  </div>
  <div style="display:flex; gap:10px; justify-content:flex-end">
    <button class="btn soft" onclick="closeEdit()">Cancel</button>
    <button class="btn" onclick="saveStock()">Save</button>
  </div>
</div>

<script>
const donutCtx = document.getElementById('donut');
new Chart(donutCtx,{
  type:'doughnut',
  data:{
    labels:['In-stock','Low','Out'],
    datasets:[{
      data:[<?php echo $inStock; ?>, <?php echo $lowStock; ?>, <?php echo $outStock; ?>],
      backgroundColor:['#6c63ff','#ffb020','#ff5d5d']
    }]
  },
  options:{plugins:{legend:{labels:{color:'#cbd5ff'}}}, cutout:'65%'}
});

const ordersCtx = document.getElementById('orders');
new Chart(ordersCtx,{
  type:'bar',
  data:{
    labels: <?php echo json_encode($monthLabels); ?>,
    datasets:[{label:'Orders', data: <?php echo json_encode($monthValues); ?>, backgroundColor:'#6c63ff'}]
  },
  options:{
    scales:{
      x:{ticks:{color:'#cbd5ff'}}, y:{ticks:{color:'#cbd5ff'}, beginAtZero:true}
    },
    plugins:{legend:{labels:{color:'#cbd5ff'}}}
  }
});

// Modal logic
const modal = document.getElementById('modal');
const backdrop = document.getElementById('backdrop');
function openEdit(id,name,qty){
  document.getElementById('m-id').value = id;
  document.getElementById('m-name').innerText = name;
  document.getElementById('m-qty').value = qty;
  modal.style.display='block'; backdrop.classList.add('show');
}
function closeEdit(){ modal.style.display='none'; backdrop.classList.remove('show'); }

async function saveStock(){
  const id = document.getElementById('m-id').value;
  const qty = document.getElementById('m-qty').value;
  if(qty === '' || qty < 0){ alert('Please enter a valid stock'); return; }
  try{
    const res = await fetch('update_stock.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`product_id=${encodeURIComponent(id)}&stock=${encodeURIComponent(qty)}`});
    const ok = await res.text();
    if(ok.trim()==='OK'){ location.reload(); }
    else { alert('Update failed: '+ok); }
  }catch(e){ alert('Network error'); }
}
</script>
</body>
</html>
