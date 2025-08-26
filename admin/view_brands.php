<?php
// view_brands.php
session_start();
if (!isset($_SESSION["admin"])) { header("Location: login.php"); exit; }
include("config.php");

// AJAX brand filter
if ($_SERVER["REQUEST_METHOD"]==="POST" && isset($_POST["action"]) && $_POST["action"]==="byBrand") {
    header("Content-Type: application/json");
    $brand = trim($_POST["brand"] ?? "");
    $rows = [];
    $sql = "
      SELECT p.product_id, p.product_name, p.brand_name, p.stock, c.category_name
      FROM products p
      LEFT JOIN product_category c ON c.category_id = p.category_id
      WHERE (? = '' OR p.brand_name = ?)
      ORDER BY p.product_id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $brand, $brand);
    $stmt->execute();
    $res = $stmt->get_result();
    while($r=$res->fetch_assoc()){ $rows[]=$r; }
    $stmt->close();
    echo json_encode(["ok"=>true,"data"=>$rows]); exit;
}

// brand list
$brands = [];
$rs = $conn->query("SELECT DISTINCT IFNULL(brand_name,'') AS b FROM products ORDER BY b ASC");
while($r=$rs->fetch_assoc()){ $brands[] = $r["b"]; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>View by Brand · Han Beauty</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<style>
  :root{
    --bg:#0f1226;--panel:#151935;--accent:#6c5ce7;--accent2:#ff6ec4;
    --text:#e6e8ff;--muted:#aab0ff;
  }
  *{box-sizing:border-box}
  body{margin:0;font-family:Inter,system-ui,Segoe UI,Arial;background:
    radial-gradient(1200px 600px at 10% 10%, #2d1b69 0%, transparent 55%),
    radial-gradient(1000px 500px at 90% 0%, #3d0b4e 0%, transparent 60%),
    linear-gradient(180deg,#0a0d20,#0f1226);}
  .wrap{display:grid;grid-template-columns:260px 1fr;min-height:100vh;}
  .side{background:linear-gradient(180deg,#151935,#0f1226);border-right:1px solid #212653;padding:24px;position:sticky;top:0}
  .brand{display:flex;gap:12px;align-items:center;color:var(--text);font-weight:700;font-size:18px;margin-bottom:28px}
  .brand .logo{width:36px;height:36px;border-radius:12px;background:
      linear-gradient(135deg,var(--accent2),var(--accent));box-shadow:0 6px 24px rgba(108,92,231,.35)}
  .nav a{display:flex;align-items:center;gap:10px;color:var(--muted);text-decoration:none;padding:10px 12px;border-radius:10px;margin:6px 0;transition:.2s}
  .nav a.active,.nav a:hover{background:rgba(108,92,231,.15);color:var(--text)}
  .top{display:flex;justify-content:space-between;align-items:center;padding:18px 24px;background:rgba(255,255,255,.03);backdrop-filter:blur(6px);border-bottom:1px solid #212653;position:sticky;top:0;z-index:5}
  .hello{color:var(--text);font-weight:600}
  .content{padding:28px}
  .card{background:var(--panel);border:1px solid #212653;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.35);padding:20px;animation:rise .45s ease}
  @keyframes rise{from{opacity:.0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
  .filter{display:flex;gap:12px;align-items:center;margin-bottom:16px}
  select{background:#0b0f29;border:1px solid #2a2f62;color:var(--text);border-radius:10px;padding:10px 12px}
  table{width:100%;border-collapse:separate;border-spacing:0 10px}
  th,td{padding:12px 14px;color:var(--text)}
  th{font-size:13px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
  tbody tr{background:#0f1332;border:1px solid #2a2f62}
  tbody tr td:first-child{border-top-left-radius:12px;border-bottom-left-radius:12px}
  tbody tr td:last-child{border-top-right-radius:12px;border-bottom-right-radius:12px}
  .tag{padding:6px 10px;border-radius:999px;background:#1a1f49;color:#cfd3ff;font-size:12px}
  @media(max-width:980px){.wrap{grid-template-columns:1fr}.side{display:none}}
</style>
</head>
<body>
<div class="wrap">
  <aside class="side">
    <div class="brand"><div class="logo"></div> Han Beauty Admin</div>
    <nav class="nav">
      <a href="dashboard.php">🏠 Dashboard</a>
      <a href="add_products.php">➕ Add Products</a>
      <a href="view_products.php">📦 View Products</a>
      <a class="active" href="view_brands.php">🏷️ View by Brand</a>
      <a href="logout.php">🚪 Logout</a>
    </nav>
  </aside>

  <main>
    <div class="top">
      <div class="hello">Products by Brand</div>
      <div class="tag">Logged in: <?php echo htmlspecialchars($_SESSION["admin"]); ?></div>
    </div>

    <div class="content">
      <div class="card">
        <div class="filter">
          <label style="color:#aab0ff">Choose brand:</label>
          <select id="brand">
            <option value="">All brands</option>
            <?php foreach($brands as $b): ?>
              <option value="<?= htmlspecialchars($b) ?>"><?= $b==="" ? "(No brand)" : htmlspecialchars($b) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <table>
          <thead>
            <tr>
              <th>ID</th><th>Product</th><th>Brand</th><th>Category</th><th>Stock</th>
            </tr>
          </thead>
          <tbody id="rows"></tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<script>
const rows = document.getElementById("rows");
const brandSel = document.getElementById("brand");
brandSel.addEventListener("change", load);

async function load(){
  const fd = new FormData();
  fd.append("action","byBrand");
  fd.append("brand", brandSel.value);
  const res = await fetch("",{method:"POST",body:fd});
  const json = await res.json();
  rows.innerHTML = "";
  if(!json.ok) return;
  json.data.forEach(r=>{
    const tr = document.createElement("tr");
    tr.innerHTML = `
      <td>${r.product_id}</td>
      <td>${escapeHtml(r.product_name)}</td>
      <td>${escapeHtml(r.brand_name ?? "")}</td>
      <td>${escapeHtml(r.category_name ?? "")}</td>
      <td>${r.stock}</td>`;
    rows.appendChild(tr);
  });
}
function escapeHtml(s){return String(s||"").replace(/[&<>"']/g, m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]))}
load();
</script>
</body>
</html>
