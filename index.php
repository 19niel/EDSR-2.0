<?php
include('php/autoLogin.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="E-DSR — Electronic Daily Sales Report Version 2.0. Login to access your sales dashboard.">
    <title>E-DSR — Login</title>

    <!-- Inter Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Styles -->
    <link rel="stylesheet" href="css/theme.css">
    <link rel="stylesheet" href="css/login.css">

    <!-- Anti-flash: apply saved theme before render -->
    <script>
    (function(){
        var t = localStorage.getItem('edsr-theme') || 'light';
        document.documentElement.setAttribute('data-theme', t);
        document.documentElement.setAttribute('data-bs-theme', t);
    })();
    </script>
</head>

<body>
    <div class="center">
        <img class="logo" src="img/new.png" alt="UBIX Logo">
        <form name="form" action="php/login.php" method="POST">
            <div class="title">
                EDSR <span style="color: var(--login-primary);">RENTAL</span>
            </div>

            <div class="txt_field">
                <input type="text" id="user" name="user" required autocomplete="username">
                <span></span>
                <label for="user">Username</label>
            </div>

            <div class="txt_field">
                <input type="password" id="pass" name="pass" required autocomplete="current-password">
                <span></span>
                <label for="pass">Password</label>
            </div>

            <input type="submit" id="btn" name="login" value="Sign In">
        </form>

        <p class="login-footer-text" style="margin-top:1.25rem;">
            Internal use only &mdash; Unauthorized access is prohibited.
        </p>
    </div>

    <!-- Theme toggle JS -->
    <script src="js/theme-toggle.js"></script>

    <!-- Login Error Toast -->
    <?php if (isset($_GET['error']) && $_GET['error'] === 'invalid_credentials'): ?>
    <div id="loginToast" class="login-toast" role="alert" aria-live="assertive">
        <div class="login-toast-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
        </div>
        <div class="login-toast-body">
            <div class="login-toast-title">Wrong Login Credentials</div>
            <div class="login-toast-message">The username or password you entered is incorrect. Please contact the admin if you experience trouble logging in.</div>
        </div>
        <button type="button" class="login-toast-close" onclick="closeLoginToast()" aria-label="Close">&times;</button>
    </div>
    <script>
        function closeLoginToast() {
            var toast = document.getElementById('loginToast');
            if (toast) {
                toast.classList.remove('show');
            }
        }
        document.addEventListener('DOMContentLoaded', function() {
            var toast = document.getElementById('loginToast');
            if (toast) {
                setTimeout(function() {
                    toast.classList.add('show');
                }, 50);
                setTimeout(closeLoginToast, 6000);
            }
            // Clean up the URL query parameter without reloading
            if (window.history.replaceState) {
                var cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
            }
        });
    </script>
    <?php endif; ?>
</body>

</html>