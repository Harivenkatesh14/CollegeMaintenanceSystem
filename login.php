<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>College Maintenance Login</title>

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&family=Roboto:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">


  <style>
    body {
      background: linear-gradient(-45deg, #0f2027, #203a43, #2c5364, #1f1c2c);
      background-size: 400% 400%;
      animation: gradientBG 12s ease infinite;
      font-family: 'Poppins', 'Roboto', sans-serif;
      height: 100vh;
      margin: 0;
      display: flex;
      justify-content: center;
      align-items: center;
      overflow: hidden;
      background-repeat: repeat;
    }

    @keyframes gradientBG {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }

    body::before {
      content: '';
      position: absolute;
      width: 100%;
      height: 100%;
      background: url('https://assets.codepen.io/1462889/stars.svg');
      background-size: cover;
      opacity: 0.08;
      z-index: -2;
      animation: twinkle 40s linear infinite;
    }

    @keyframes twinkle {
      0% { transform: scale(1) translateY(0); }
      100% { transform: scale(1.2) translateY(-20px); }
    }

    .login-container {
      padding: 50px 35px;
      border-radius: 15px;
      box-shadow: 0px 8px 30px rgba(0,0,0,0.5);
      width: 370px;
      text-align: center;
      animation: float 3s ease-in-out infinite;
      color: #fff;
      border: 1px solid rgba(255, 255, 255, 0.05);
    }

    @keyframes float {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-8px); }
    }

    h1 {
      font-size: 20px;
      margin-bottom: 5px;
      color: #eee;
      font-weight: 700;
    }

    h2 {
      font-size: 24px;
      margin-bottom: 25px;
      color: #80bfff;
      font-weight: 700;
    }

    label {
      float: left;
      margin-bottom: 8px;
      font-weight: 600;
      color: #ccc;
      font-size: 14px;
    }

    input[type="email"],
input[type="password"],
input[type="text"] {
    width: 100%;
    padding: 12px 15px;
    margin-bottom: 20px;
    border: 1px solid #444;
    border-radius: 8px;
    box-sizing: border-box;
    font-size: 14px;
    background: #2e2e3e;
    color: #fff;
    transition: 0.3s ease;
}

input[type="email"]:focus,
input[type="password"]:focus,
input[type="text"]:focus {
    border-color: #66a6ff;
    box-shadow: 0 0 6px rgba(102, 166, 255, 0.6);
    background: #3c3c4c;
}


    .password-wrapper {
      position: relative;
    }

    .password-wrapper i {
      position: absolute;
      top: 50%;
      right: 15px;
      transform: translateY(-50%);
      color: #ccc;
      cursor: pointer;
      font-style: normal;
      font-size: 16px;
      user-select: none;
    }

    input[type="submit"] {
      width: 100%;
      padding: 14px;
      background: linear-gradient(45deg, #6a11cb, #2575fc);
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      font-weight: bold;
      cursor: pointer;
      transition: background 0.4s ease, transform 0.2s ease;
      letter-spacing: 1px;
    }

    input[type="submit"]:hover {
      background: linear-gradient(45deg, #2575fc, #6a11cb);
      transform: scale(1.02);
    }

    .bubbles {
      position: absolute;
      width: 100%;
      height: 100%;
      z-index: -1;
      overflow: hidden;
      top: 0;
      left: 0;
    }

    .bubble {
      position: absolute;
      background: rgba(255,255,255,0.08);
      border-radius: 50%;
      bottom: -150px;
      animation: rise 20s infinite ease-in;
    }

    @keyframes rise {
      0% { transform: translateY(0) scale(1); opacity: 1; }
      100% { transform: translateY(-1000px) scale(1.5); opacity: 0; }
    }

    .bubble:nth-child(1) { left: 10%; width: 40px; height: 40px; animation-delay: 0s; }
    .bubble:nth-child(2) { left: 20%; width: 25px; height: 25px; animation-delay: 2s; }
    .bubble:nth-child(3) { left: 35%; width: 50px; height: 50px; animation-delay: 4s; }
    .bubble:nth-child(4) { left: 55%; width: 30px; height: 30px; animation-delay: 1s; }
    .bubble:nth-child(5) { left: 75%; width: 20px; height: 20px; animation-delay: 3s; }

    .dot-loader {
      display: none;
      justify-content: center;
      align-items: center;
      gap: 10px;
      margin-top: 20px;
    }

    .dot-loader span {
      width: 14px;
      height: 14px;
      background: #ffffff;
      border-radius: 50%;
      animation: jump 1.2s infinite ease-in-out;
    }

    .dot-loader span:nth-child(2) { animation-delay: 0.2s; }
    .dot-loader span:nth-child(3) { animation-delay: 0.4s; }

    @keyframes jump {
      0%, 80%, 100% { transform: scale(0); }
      40% { transform: scale(1); }
    }
  </style>
</head>
<body>

<div class="bubbles">
  <div class="bubble"></div>
  <div class="bubble"></div>
  <div class="bubble"></div>
  <div class="bubble"></div>
  <div class="bubble"></div>
</div>

<div class="login-container">
  <h1>Dr.Sivanthi Aditanar College of Engineering</h1>
  <h2>Maintenance Website</h2>
  <h2>Login</h2>

  <form id="loginForm" action="auth.php" method="POST">
    <label>Email:</label>
    <input type="email" name="email" required>

    <label>Password:</label>
    <div class="password-wrapper">
      <input type="password" id="password" name="password" required>
      <i id="toggleEye" onclick="togglePassword()">👁</i>
    </div>

    <input type="submit" id="loginBtn" value="Login">

    <div id="dotSpinner" class="dot-loader">
      <span></span><span></span><span></span>
    </div>
  </form>
</div>

<script>
  // Show spinner, delay form submission
  document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    document.getElementById('dotSpinner').style.display = 'flex';
    document.getElementById('loginBtn').disabled = true;
    document.getElementById('loginBtn').style.opacity = '0.6';

    setTimeout(() => {
      this.submit();
    }, 700); // 3 seconds
  });

  // Toggle password visibility
  function togglePassword() {
    const pwd = document.getElementById('password');
    const eye = document.getElementById('toggleEye');
    const isHidden = pwd.getAttribute('type') === 'password';

    pwd.setAttribute('type', isHidden ? 'text' : 'password');
    eye.textContent = isHidden ? '🚫' : '👁'; // You can swap with Unicode icons if needed
  }
</script>

</body>
</html>
