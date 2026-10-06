<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Thank you for registration</title>
    <link rel="stylesheet" href="inc/css/bootstrap.min.css">
    <link rel="stylesheet" href="inc/css/fontawesome-all.min.css">
    <link rel="stylesheet" href="inc/css/lms-modern.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script>
        (function () {
            var t = null;
            try { t = localStorage.getItem('lms-theme'); } catch (e) {}
            if (!t) { t = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light'; }
            document.documentElement.setAttribute('data-lms-theme', t);
        })();
    </script>
    <style>
        body{
            background: transparent !important;
            padding: 100px;
        }
        .thankyou-content{
            width: 850px;
            margin: 0 auto;
        }
        img{
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="thankyou-content text-center">
        <h3 style="line-height: 1.5">Thank you for registering. We have sent a verification link to your provided email address. Please check your email...<br> If not there please check spam folder</h3>
        <img src="inc/img/email.png" alt="" width="100" height="100">
		<h4 style="margin-top: 80px;">If you not receive mail then your account not exist <br> Please register with gmail account</h4>
		<p><a href="registration.php?role=<?php echo isset($_GET['role']) ? urlencode($_GET['role']) : 'student'; ?>" style="text-decoration: underline; font-weight: bold; font-size: 20px">Register Again</a></p>
    </div>

    <button type="button" id="lms-theme-toggle" title="Thème clair / sombre" aria-label="Basculer le thème"><i class="fas fa-moon"></i><i class="fas fa-sun"></i></button>
    <script src="inc/js/lms-modern.js"></script>
</body>
</html>
