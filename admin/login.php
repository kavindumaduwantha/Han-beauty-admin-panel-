<?php
session_start();
include("config.php");

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    $sql = "SELECT * FROM admin WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row["password"])) {
            $_SESSION["admin"] = $username;
            header("Location: dashboard.php");
            exit;
        } else {
            $message = "❌ Invalid password!";
        }
    } else {
        $message = "❌ Username not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Admin Login - Han Beauty</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<style>
  :root{
    --glass-bg: rgba(255,255,255,0.10);
    --glass-brd: rgba(255,255,255,0.35);
    --text: #f8f8f8;
    --accent-1: #ff7bb1;
    --accent-2: #7a6ef6;
    --gold: #ffeb3b;
  }

  /* ===== Stage: photo + overlays ===== */
  html, body { height: 100%; }
  body{
    margin:0;
    font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
    color: var(--text);
    display:grid;
    place-items:center;
    overflow:hidden;
    background:
      radial-gradient(1200px 1200px at 20% 10%, rgba(255,200,210,.25), transparent 70%),
      radial-gradient(1200px 1200px at 80% 90%, rgba(255,230,160,.18), transparent 70%),
      #0f0f12; /* fallback */
  }

  /* Background image */
  
  

  /* Duotone + warmth overlay */
  .stage::before{
    content:"";
    position:absolute; inset:0;
    background:
      linear-gradient(135deg, rgba(106,17,203,.35), rgba(37,117,252,.25)),
      radial-gradient(65% 65% at 30% 20%, rgba(255,185,160,.35), transparent 60%),
      radial-gradient(85% 85% at 75% 80%, rgba(255,220,170,.28), transparent 60%);
    mix-blend-mode: multiply;
    animation: slowShift 14s ease-in-out infinite;
  }

  /* Vignette */
  .stage::after{
    content:"";
    position:absolute; inset:0;
    box-shadow: inset 0 0 220px rgba(0,0,0,.55);
    pointer-events:none;
  }

  /* Subtle grain texture (base64 1px noise) */
  .grain{
    position:fixed; inset:0; pointer-events:none; opacity:.07;
    background-image: url('data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGMAAQAABQABdlA6xQAAAABJRU5ErkJggg==');
    background-size: 100px 100px;
    mix-blend-mode: overlay;
  }

  /* Animated soft “light blobs” for glossy feel */
  .blob, .blob2{
    position:fixed;
    width:55vmax; height:55vmax;
    background: radial-gradient(circle at 30% 30%, rgba(255,255,255,.25), rgba(255,255,255,0) 55%);
    filter: blur(60px);
    opacity:.18;
    pointer-events:none;
  }
  .blob { top:-10vmax; left:-15vmax; animation: drift 22s ease-in-out infinite; }
  .blob2{ bottom:-12vmax; right:-18vmax; animation: drift2 24s ease-in-out infinite; }

  @keyframes drift { 0%,100%{transform:translate(0,0)} 50%{transform:translate(6vmax,4vmax)} }
  @keyframes drift2{ 0%,100%{transform:translate(0,0)} 50%{transform:translate(-5vmax,-6vmax)} }
  @keyframes slowShift{
    0%{filter:hue-rotate(0deg)} 50%{filter:hue-rotate(12deg)} 100%{filter:hue-rotate(0deg)}
  }

  /* ===== Login card ===== */
  .card{
    position:relative;
    z-index:10;
    width:min(92vw, 410px);
    padding:40px 34px 30px;
    border-radius:22px;
    backdrop-filter: blur(18px);
    background: var(--glass-bg);
    border:1px solid var(--glass-brd);
    box-shadow:
      0 10px 35px rgba(0,0,0,.35),
      0 1px 0 rgba(255,255,255,.25) inset;
    animation: popIn .9s ease forwards;
  }
  @keyframes popIn{
    from{ transform: translateY(14px) scale(.98); opacity:0 }
    to  { transform: translateY(0)    scale(1);    opacity:1 }
  }

  .brand{
    display:flex; align-items:center; justify-content:center; gap:10px;
    margin-bottom:12px;
  }
  .brand img{ width:72px; height:72px; border-radius:50%; object-fit:cover; box-shadow:0 6px 24px rgba(0,0,0,.35) }
  .brand h1{ font-size:18px; letter-spacing:.4px; margin:0; font-weight:600 }

  h2{
    margin:6px 0 18px;
    font-size:22px; font-weight:700;
    text-align:center;
  }

  .input{
    position:relative; margin:16px 0;
  }
  .input input{
    width:100%; padding:14px 12px 12px;
    border-radius:12px; border:1px solid rgba(255,255,255,.35);
    background: rgba(255,255,255,.14);
    color:#fff; font-size:16px; outline:none;
    transition: box-shadow .2s, border-color .2s, background .2s;
  }
  .input input::placeholder{ color:#eaeaea; opacity:.7 }
  .input input:focus{
    border-color: rgba(255,255,255,.6);
    background: rgba(255,255,255,.18);
    box-shadow: 0 0 0 3px rgba(255,255,255,.18);
  }
  .input label{
    position:absolute; left:12px; top:11px; color:#eee; pointer-events:none;
    transition: .18s; font-size:14px; opacity:.9;
  }
  .input input:focus + label,
  .input input:valid + label{
    top:-9px; left:10px; font-size:12px; color:var(--gold);
    background: rgba(0,0,0,.35); padding:0 6px; border-radius:6px;
  }

  .toggle{
    margin-top:6px; font-size:13px; text-align:right; color:var(--gold);
    cursor:pointer; user-select:none;
  }

  .btn{
    width:100%; margin-top:18px;
    padding:13px 14px; border:0; border-radius:12px;
    font-size:16px; color:#fff; cursor:pointer;
    background: linear-gradient(45deg, var(--accent-1), var(--accent-2));
    box-shadow: 0 6px 22px rgba(122,110,246,.35);
    transition: transform .15s ease, box-shadow .2s ease;
  }
  .btn:hover{ transform: translateY(-2px); box-shadow: 0 10px 28px rgba(122,110,246,.45) }

  .row{
    margin-top:14px; display:flex; justify-content:space-between; align-items:center;
    font-size:14px; color:#eee;
  }
  .row a{ color:var(--gold); text-decoration:none }

  .error{
    background: rgba(255,0,0,.28);
    border:1px solid rgba(255,255,255,.35);
    color:var(--gold);
    padding:10px 12px; border-radius:10px; margin-bottom:10px;
    animation: shake .28s;
  }
  @keyframes shake{
    0%,100%{transform:translateX(0)}
    25%{transform:translateX(-4px)}
    50%{transform:translateX(4px)}
    75%{transform:translateX(-3px)}
  }

  /* Smaller screens */
  @media (max-width: 480px){
    .card{ padding:32px 22px 26px }
  }
</style>
</head>
<body>
  <!-- Background layers -->
  <div class="stage"></div>
  <div class="grain"></div>
  <div class="blob"></div>
  <div class="blob2"></div>

  <!-- Login card -->
  <div class="card" role="dialog" aria-label="Admin Login">
    <div class="brand">
      <!-- Optional circle brand image; you can point this to a product shot if you like -->
      <img src="assets/img/login_skin.jpg" alt="Han Beauty">
      <h1>Han Beauty</h1>
    </div>
    <h2>🔑 Admin Login</h2>

    <?php if($message !== ""): ?>
      <div class="error"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="input">
        <input type="text" name="username" id="username" required autocomplete="username" />
        <label for="username">Username</label>
      </div>
      <div class="input">
        <input type="password" name="password" id="password" required autocomplete="current-password" />
        <label for="password">Password</label>
      </div>
      <div class="toggle" onclick="togglePassword()">👁 Show/Hide Password</div>
      <button class="btn" type="submit">Login</button>

      <div class="row">
        <label><input type="checkbox" /> Remember me</label>
        <a href="#">Forgot password?</a>
      </div>
    </form>
  </div>

<script>
  function togglePassword(){
    const el = document.getElementById('password');
    el.type = el.type === 'password' ? 'text' : 'password';
  }
</script>
</body>
</html>
