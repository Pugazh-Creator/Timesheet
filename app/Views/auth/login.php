<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GigHz</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="<?= base_url('asset/css/login.css') ?>">
    <link rel="icon" href="<?= base_url('asset/images/favicon.png') ?>">

</head>

<body>
    <div class="parent">
        <div class="left">

            <!-- <h2 class="logmsg">Hello, Welcome</h2>
            <p class="logpara">Lorem ipsum dolor sit amet consectetur adipisicing elit. Aliquam alias quae officia aperiam, mollitia delectus ad dolorum? Sequi, unde totam.</p> -->
        </div>
        <div class="right">
            <img src="<?= base_url('asset/images/favicon.png') ?>" alt="">
            <div class="overlay"></div>
            <div class="error-box">
                <?php
                if (!empty(session()->getFlashdata('success'))) {
                ?>
                    <div class="msg"><?= session()->getFlashdata('success') ?></div>
                <?php
                } else if (!empty(session()->getFlashdata('fail'))) {
                ?>
                    <div class="msg">❌<?= session()->getFlashdata('fail') ?></div>
                <?php
                }
                ?>
            </div>
            <form action="<?= base_url('loginUser') ?>" method="post" class="form" autocomplete="off">
                <?= csrf_field(); ?>
                <div class="input-box">
                    <input type="text" name="emp_id" id="emp_id">
                    <label class="lable" for="emp_id">Employee ID</label>
                    <i class='bx bxs-user'></i>
                    <span class="error-text">
                        <?= isset($validation) ? dispaly_form_error($validation, 'emp_id') : '' ?>
                    </span>
                </div>
                <div class="input-box">
                    <input type="password" name="password" id="password">
                    <label class="lable" for="password">Password</label>
                    <i class='bx bxs-lock-alt'></i>
                    <span class="error-text">
                        <?= isset($validation) ? dispaly_form_error($validation, 'password') : '' ?>
                    </span>
                </div>
                <div><button type="submit">Login</button></div>
            </form>
            <p class="forgot-pass">I forgot my password! <a href="<?= base_url('/goResetPassword') ?>">Reset Password</a></p>

        </div>
        <footer class="footer">
            <p>v<?= session('version') ?></p>
        </footer>
    </div>
    <!-- <script>
        fetch('https://yourdomain.com/api/login-status')
            .then(response => response.json())
            .then(data => {
                if (data.logged_in) {
                    console.log('is Logged IN...')
                    // Send Ajax request to your local server to create session
                    fetch('http://localhost:8080/auth/auto-login', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            user_id: data.user_id,
                            username: data.username
                        })
                    }).then(() => {
                        window.location.href = ''; // Redirect to dashboard
                    });
                } else {
                    // Show normal login form
                }
            });
    </script> -->
</body>

</html>