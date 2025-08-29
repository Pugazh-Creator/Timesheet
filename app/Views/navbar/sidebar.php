<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= base_url('asset/css/sidebar.css') ?>">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="icon" href="<?= base_url('asset/images/favicon.png') ?>">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/smoothness/jquery-ui.css">
    <title>Document</title>
</head>

<body>

    <nav class="sidebar">
        <header>
            <span class="image_logo">
                <img src="<?= base_url('asset/images/favicon.png') ?>" alt="gighz the PCB design company">
            </span>
            <div class="cnt-btn">
                <button id="toggleSidebar"><i class='bx bx-chevron-left'></i></button>
                <button id="show-btn" style="display: none;"><ion-icon name="chevron-forward"></ion-icon></button>
            </div>
        </header>
        <ul class="main-menu">
            <a class="menu a5" href="<?= site_url('/dashboard') ?>">
                <li>
                    <i class='bx bxs-dashboard'></i>
                    <span>Dashboard</span>
                </li>
            </a>
            <?php if (session()->get('role') == 1) : ?>
                <a class="menu a2" href="<?= site_url('dashboard/hr') ?>">
                    <li>
                        <i class='bx bxs-user'></i>
                        <span>HR</span>
                    </li>
                </a>
            <?php elseif (session()->get('role') == 11) : ?>
                <a class="menu a2" href="<?= site_url('dashboard/hr') ?>">
                    <li>
                        <i class='bx bxs-user'></i>
                        <span>HR</span>
                    </li>
                </a>
            <?php endif; ?>
            <a class="menu a3" href="<?= site_url('dashboard/applyLeave') ?>">
                <li>
                    <i class='bx bxs-send'></i>
                    <span>Apply</span>
                </li>
            </a>
            <a class="menu a4" href="<?= site_url('empleaves') ?>">
                <li>
                    <i class='bx bxs-pie-chart-alt-2'></i>
                    <span>My leaves</span>
                </li>
            </a>
            <a class="menu a4" href="<?= site_url('/compensation') ?>">
                <li>
                    <i class='bx bxs-customize'></i>
                    <span>Compensation</span>
                </li>
            </a>
            <a class="menu a4" href="<?= site_url('/employeecontroller/getmypermission') ?>">
                <li>
                    <i class='bx bxs-customize'></i>
                    <span>Permission</span>
                </li>
            </a>
            <a class="menu a4" href="<?= site_url('/companyHoliday') ?>">
                <li>
                    <i class='bx bxs-calendar'></i>
                    <span>Holidays</span>
                </li>
            </a>
            <a class="menu a4" href="http://192.168.0.29:8081/demos/dashboard">
                <li>
                    <i class='bx bxs-calendar'></i>
                    <span>Timesheet</span>
                </li>
            </a>
        </ul>
        <ul class="logout_container">
            <a class="menu" href="<?= site_url('auth/logout') ?>">
                <li class="logout">
                    <i class='bx bxs-exit'></i>
                    <span>Log Out</span>
                </li>
            </a>
        </ul>
        <ul class="version">
            <li class="verion-a">App Version <?= session('version') ?></li>
            <span class="version-b">v<?= session('version') ?></span>
        </ul>
    </nav>

    <header class="sidebar-header">

        <div class="log-name">
            <h3><?= session()->get('name') ?></h3>
        </div>
    </header>
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>
    <script>
        $(document).ready(function() {
            $('#toggleSidebar').click(function(e) {
                e.preventDefault();
                $('.bx-chevron-left').toggleClass('bx-chevron-right');
                $('.sidebar').toggleClass('expanded');
            });
        });
    </script>
</body>

</html>