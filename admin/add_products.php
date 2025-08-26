<?php
// add_products.php
session_start();
if (!isset($_SESSION["admin"])) { header("Location: login.php"); exit; }
include("config.php");

$toast = ["show"=>false,"type"=>"","msg"=>""];
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["product_name"] ?? "");
    $brand = trim($_POST["brand_name"] ?? "");
    $stock = (int)($_POST["stock"] ?? 0);
    $category_id = (int)($_POST["category_id"] ?? 0);

    if ($name !== "" && $category_id > 0) {
        $stmt = $conn->prepare("INSERT INTO products (product_name, brand_name, stock, category_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssii", $name, $brand, $stock, $category_id);
        if ($stmt->execute()) {
            $toast = ["show"=>true,"type"=>"success","msg"=>"Product added successfully."];
        } else {
            $toast = ["show"=>true,"type"=>"error","msg"=>"Insert failed: ".$conn->error];
        }
        $stmt->close();
    } else {
        $toast = ["show"=>true,"type"=>"error","msg"=>"Please fill required fields."];
    }
}

// Categories for dropdown
$cats = $conn->query("SELECT category_id, category_name FROM product_category ORDER BY category_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Add Products · Han Beauty</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<style>
  :root{
    --bg:#0f1226;--panel:#151935;--accent:#6c5ce7;--accent2:#ff6ec4;
    --text:#e6e8ff;--muted:#aab0ff;--good:#2ecc71;--bad:#ff5c7a;--chip:#2b2f55;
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
  .card{background:var(--panel);border:1px solid #212653;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.35);padding:24px;animation:rise .45s ease}
  @keyframes rise{from{opacity:.0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
  h2{margin:0 0 14px;color:var(--text)}
  p.sub{margin:0 0 18px;color:var(--muted)}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
  label{color:var(--muted);font-size:13px;margin-bottom:8px;display:block}
  input,select{width:100%;padding:12px 14px;background:#0f1332;border:1px solid #2a2f62;border-radius:12px;color:var(--text);outline:none;transition:.2s}
  input:focus,select:focus{border-color:var(--accent);box-shadow:0 0 0 4px rgba(108,92,231,.15)}
  .actions{display:flex;gap:12px;margin-top:18px}
  .btn{padding:12px 16px;border:0;border-radius:12px;color:white;cursor:pointer;font-weight:600;transition:transform .12s}
  .btn:active{transform:scale(.98)}
  .primary{background:linear-gradient(135deg,var(--accent2),var(--accent))}
  .ghost{background:transparent;border:1px solid #2a2f62;color:var(--muted)}
  .toast{position:fixed;right:22px;bottom:22px;padding:14px 16px;border-radius:12px;background:#111532;border:1px solid #2a2f62;color:var(--text);box-shadow:0 20px 60px rgba(0,0,0,.4);display:flex;gap:10px;align-items:center}
  .toast.good{border-color:#214d39;color:#b9ffd1}
  .toast.bad{border-color:#5a1830;color:#ffd0dc}
  .chip{display:inline-block;background:var(--chip);color:var(--text);padding:6px 10px;border-radius:999px;font-size:12px;margin-right:8px}
  .links{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:22px}
  .links a{color:var(--muted);text-decoration:none}
  .links a:hover{color:var(--text)}
  @media(max-width:980px){.wrap{grid-template-columns:1fr}.side{display:none}.grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="wrap">
  <aside class="side">
    <div class="brand"><div class="logo"></div> Han Beauty Admin</div>
    <nav class="nav">
      <a href="dashboard.php">🏠 Dashboard</a>
      <a class="active" href="add_products.php">➕ Add Products</a>
      <a href="view_products.php">📦 View Products</a>
      <a href="view_brands.php">🏷️ View by Brand</a>
      <a href="logout.php">🚪 Logout</a>
    </nav>
  </aside>

  <main>
    <div class="top">
      <div class="hello">Add a new product</div>
      <div class="links">
        <span class="chip">Logged in: <?php echo htmlspecialchars($_SESSION["admin"]); ?></span>
        <a href="dashboard.php">Dashboard</a>
      </div>
    </div>

    <div class="content">
      <div class="card">
        <h2>Product details</h2>
        <p class="sub">Fill the form and hit <strong>Add Product</strong>. All fields except brand are required.</p>

        <form method="POST" action="">
          <div class="grid">
            <div>
              <label>Product name *</label>
              <input name="product_name" required />
            </div>
            <div>
              <label>Brand name</label>
              <input name="brand_name" placeholder="Optional" />
            </div>
            <div>
              <label>Stock (≥ 0)</label>
              <input type="number" name="stock" min="0" value="0" />
            </div>
            <div>
              <label>Category *</label>
              <select name="category_id" required>
                <option value="">-- select --</option>
                <?php while($c=$cats->fetch_assoc()): ?>
                  <option value="<?=$c['category_id']?>"><?=htmlspecialchars($c['category_name'])?></option>
                <?php endwhile; ?>
              </select>
            </div>
          </div>
          <div class="actions">
            <button class="btn primary" type="submit">Add Product</button>
            <a class="btn ghost" href="view_products.php">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </main>
</div>

<?php if($toast["show"]): ?>
  <div class="toast <?= $toast['type']==='success'?'good':'bad' ?>"> 
    <?= htmlspecialchars($toast["msg"]) ?>
  </div>
<?php endif; ?>
</body>
</html>
