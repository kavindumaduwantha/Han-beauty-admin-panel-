<?php
session_start();
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Logout - Han Beauty</title>
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background: linear-gradient(135deg, #f7c5e7, #b3d9ff);
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
      animation: fadeIn 1s ease-in-out;
    }
    .logout-box {
      background: #fff;
      padding: 40px;
      border-radius: 15px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.2);
      text-align: center;
      max-width: 400px;
      width: 100%;
      animation: slideUp 0.8s ease;
    }
    h2 {
      color: #007bff;
      margin-bottom: 15px;
    }
    p {
      color: #333;
      margin-bottom: 20px;
    }
    a {
      text-decoration: none;
      color: white;
      background: #007bff;
      padding: 10px 20px;
      border-radius: 8px;
      font-weight: bold;
      transition: background 0.3s;
    }
    a:hover {
      background: #0056b3;
    }
    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }
    @keyframes slideUp {
      from { transform: translateY(40px); opacity: 0; }
      to { transform: translateY(0); opacity: 1; }
    }
  </style>
</head>
<body>
  <div class="logout-box">
    <h2>✅ You have been logged out</h2>
    <p>Thank you for using <b>Han Beauty Admin Panel</b>.</p>
    <p>You will be redirected to login in <span id="countdown">5</span> seconds...</p>
    <a href="login.php">Go to Login Now</a>
  </div>

  <script>
    let seconds = 5;
    let countdownEl = document.getElementById("countdown");
    let interval = setInterval(() => {
      seconds--;
      countdownEl.textContent = seconds;
      if (seconds <= 0) {
        clearInterval(interval);
        window.location.href = "login.php";
      }
    }, 1000);
  </script>
</body>
</html>
