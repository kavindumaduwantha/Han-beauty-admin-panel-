<?php
// view_products.php
session_start();
if (!isset($_SESSION["admin"])) { header("Location: login.php"); exit; }
include("config.php");

// Handle AJAX actions (update/delete)
if ($_SERVER["REQUEST_METHOD"]==="POST" && isset($_POST["action"])) {
    header("Content-Type: application/json");
    $action = $_POST["action"];

    if ($action === "update") {
        $id = (int)$_POST["product_id"];
        $name = trim($_POST["product_name"]);
        $brand = trim($_POST["brand_name"]);
        $stock = (int)$_POST["stock"];
        $category_id = (int)$_POST["category_id"];

        $stmt = $conn->prepare("UPDATE products SET product_name=?, brand_name=?, stock=?, category_id=? WHERE product_id=?");
        $stmt->bind_param("ssiii", $name, $brand, $stock, $category_id, $id);
        $ok = $stmt->execute();
        $stmt->close();
        echo json_encode(["ok"=>$ok, "error"=>$ok?null:$conn->error]); exit;
    }

    if ($action === "delete") {
        $id = (int)$_POST["product_id"];
        $stmt = $conn->prepare("DELETE FROM products WHERE product_id=?");
        $stmt->bind_param("i", $id);
        $ok = $stmt->execute();
        $stmt->close();
        echo json_encode(["ok"=>$ok, "error"=>$ok?null:$conn->error]); exit;
    }

    if ($action === "list") {
        $rows = [];
        $q = $conn->query("
          SELECT p.product_id, p.product_name, p.brand_name, p.stock, p.category_id, c.category_name
          FROM products p
          LEFT JOIN product_category c ON c.category_id = p.category_id
          ORDER BY p.product_id DESC
        ");
        while($r=$q->fetch_assoc()){ $rows[]=$r; }
        echo json_encode(["ok"=>true,"data"=>$rows]); exit;
    }

    echo json_encode(["ok"=>false,"error"=>"Unknown action"]); exit;
}

// categories for selects
$cats = $conn->query("SELECT category_id, category_name FROM product_category ORDER BY category_name ASC");
$catOptions = [];
while($c=$cats->fetch_assoc()){ $catOptions[]=$c; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>View Products · Han Beauty</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<style>
  :root{
    --bg:#0f1226;--panel:#151935;--accent:#6c5ce7;--accent2:#ff6ec4;
    --text:#e6e8ff;--muted:#aab0ff;--good:#2ecc71;--bad:#ff5c7a;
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
  .card{background:var(--panel);border:1px solid #212653;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.35);padding:10px 0;animation:rise .45s ease}
  @keyframes rise{from{opacity:.0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
  table{width:100%;border-collapse:separate;border-spacing:0 10px}
  th,td{padding:12px 14px;color:var(--text)}
  th{font-size:13px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
  tbody tr{background:#0f1332;border:1px solid #2a2f62}
  tbody tr td:first-child{border-top-left-radius:12px;border-bottom-left-radius:12px}
  tbody tr td:last-child{border-top-right-radius:12px;border-bottom-right-radius:12px}
  select,input{background:#0b0f29;border:1px solid #2a2f62;color:var(--text);border-radius:10px;padding:8px 10px;outline:none}
  .act{display:flex;gap:8px}
  .btn{border:0;border-radius:10px;padding:8px 12px;color:white;cursor:pointer;font-weight:600}
  .save{background:linear-gradient(135deg,#00d4ff,#6c5ce7)}
  .edit{background:#3444d4}
  .del{background:#d43b5a}
  .cancel{background:#2f354d}
  .tag{padding:6px 10px;border-radius:999px;background:#1a1f49;color:#cfd3ff;font-size:12px}
  .notice{color:#aab0ff;margin:10px 0 0 4px;font-size:13px}
  @media(max-width:980px){.wrap{grid-template-columns:1fr}.side{display:none};table{font-size:14px}}
</style>
</head>
<body>
<div class="wrap">
  <aside class="side">
    <div class="brand"><div class="logo"></div> Han Beauty Admin</div>
    <nav class="nav">
      <a href="dashboard.php">🏠 Dashboard</a>
      <a href="add_products.php">➕ Add Products</a>
      <a class="active" href="view_products.php">📦 View Products</a>
      <a href="view_brands.php">🏷️ View by Brand</a>
      <a href="logout.php">🚪 Logout</a>
    </nav>
  </aside>

  <main>
    <div class="top">
      <div class="hello">All Products</div>
      <div class="tag">Logged in: <?php echo htmlspecialchars($_SESSION["admin"]); ?></div>
    </div>

    <div class="content">
      <div class="card">
        <table id="products">
          <thead>
            <tr>
              <th>ID</th>
              <th>Product</th>
              <th>Brand</th>
              <th>Category</th>
              <th>Stock</th>
              <th style="text-align:center">Action</th>
            </tr>
          </thead>
          <tbody><!-- rows injected by JS --></tbody>
        </table>
        <div class="notice">Tip: Click <b>Edit</b> to modify a row, then <b>Save</b> to commit. <b>Delete</b> will remove the product.</div>
      </div>
    </div>
  </main>
</div>

<script>
const CAT_OPTIONS = <?= json_encode($catOptions) ?>;

const tbody = document.querySelector("#products tbody");

function makeCatSelect(value){
  const s = document.createElement("select");
  CAT_OPTIONS.forEach(c=>{
    const o = document.createElement("option");
    o.value = c.category_id; o.textContent = c.category_name;
    if (parseInt(value)===parseInt(c.category_id)) o.selected = true;
    s.appendChild(o);
  });
  return s;
}

async function fetchRows(){
  const fd = new FormData(); fd.append("action","list");
  const res = await fetch("",{method:"POST",body:fd});
  const json = await res.json();
  if(!json.ok) return;
  tbody.innerHTML = "";
  json.data.forEach(r=>{
    const tr = document.createElement("tr");
    tr.innerHTML = `
      <td>${r.product_id}</td>
      <td><input value="${escapeHtml(r.product_name)}" /></td>
      <td><input value="${escapeHtml(r.brand_name||"")}" /></td>
      <td class="cat"></td>
      <td><input type="number" min="0" value="${r.stock}" style="width:90px"/></td>
      <td class="act">
        <button class="btn edit">Edit</button>
        <button class="btn save" style="display:none">Save</button>
        <button class="btn cancel" style="display:none">Cancel</button>
        <button class="btn del">Delete</button>
      </td>`;
    // category cell
    const catCell = tr.querySelector(".cat");
    const sel = makeCatSelect(r.category_id);
    sel.disabled = true; catCell.appendChild(sel);

    // inputs initially readonly
    tr.querySelectorAll("input").forEach(i=>{ i.readOnly = true; });

    // actions
    const btnEdit = tr.querySelector(".edit");
    const btnSave = tr.querySelector(".save");
    const btnCancel = tr.querySelector(".cancel");
    const btnDel = tr.querySelector(".del");

    btnEdit.onclick = ()=>toggleEdit(tr,true);
    btnCancel.onclick = ()=>toggleEdit(tr,false);

    btnSave.onclick = async ()=>{
      const id = r.product_id;
      const [name, brand] = tr.querySelectorAll("input");
      const stock = tr.querySelectorAll("input")[2];
      const category_id = sel.value;

      if(!name.value.trim()){
        alert("Please fill out Product name."); return;
      }

      const fd = new FormData();
      fd.append("action","update");
      fd.append("product_id",id);
      fd.append("product_name",name.value.trim());
      fd.append("brand_name",brand.value.trim());
      fd.append("stock",stock.value);
      fd.append("category_id",category_id);

      const res = await fetch("",{method:"POST",body:fd});
      const json = await res.json();
      if(json.ok){
        toggleEdit(tr,false);
      }else{
        alert("Update failed: "+json.error);
      }
    };

    btnDel.onclick = async ()=>{
      if(!confirm("Delete this product?")) return;
      const fd = new FormData();
      fd.append("action","delete");
      fd.append("product_id",r.product_id);
      const res = await fetch("",{method:"POST",body:fd});
      const json = await res.json();
      if(json.ok){ tr.remove(); } else { alert("Delete failed: "+json.error); }
    };

    tbody.appendChild(tr);
  });
}

function toggleEdit(tr,on){
  const [name, brand, stock] = tr.querySelectorAll("input");
  const sel = tr.querySelector("select");
  [name,brand,stock].forEach(i=>i.readOnly = !on);
  sel.disabled = !on;
  tr.querySelector(".edit").style.display = on?"none":"inline-block";
  tr.querySelector(".save").style.display = on?"inline-block":"none";
  tr.querySelector(".cancel").style.display = on?"inline-block":"none";
}

function escapeHtml(s){
  return String(s||"").replace(/[&<>"']/g, m => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
  })[m]);
}

fetchRows();
</script>
</body>
</html>
