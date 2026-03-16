<?php
// 获取网站Logo
$siteLogo = Settings::get('site_logo', '');
$siteFavicon = Settings::get('site_favicon', '');
?>
<!-- Sidebar -->
<nav id="sidebar" aria-label="Main Navigation">
    <!-- Side Header -->
    <div class="content-header bg-white-5">
        <a class="fw-semibold text-dual" href="/sanyue/dashboard.php">
            <span class="smini-visible">
                <?php if ($siteFavicon || $siteLogo): ?>
                <img src="<?php echo htmlspecialchars($siteFavicon ?: $siteLogo); ?>" alt="Logo" style="height:24px;width:auto;max-width:32px;object-fit:contain;">
                <?php else: ?>
                <i class="fa fa-circle-notch text-primary"></i>
                <?php endif; ?>
            </span>
            <span class="smini-hide fs-5 tracking-wider"><?php echo ADMIN_TITLE; ?></span>
        </a>
    </div>
    <!-- END Side Header -->

    <!-- Sidebar Scrolling -->
    <div class="js-sidebar-scroll">
        <div class="content-side">
            <ul class="nav-main">
                <!-- 仪表盘 -->
                <li class="nav-main-item">
                    <a class="nav-main-link menu-link" href="/sanyue/dashboard.php">
                        <i class="nav-main-link-icon si si-speedometer"></i>
                        <span class="nav-main-link-name">仪表盘</span>
                    </a>
                </li>

                <!-- 用户管理 -->
                <li class="nav-main-heading">用户管理</li>
                <li class="nav-main-item">
                    <a class="nav-main-link menu-link" href="/sanyue/users.php">
                        <i class="nav-main-link-icon si si-users"></i>
                        <span class="nav-main-link-name">用户列表</span>
                    </a>
                </li>
                <li class="nav-main-item">
                    <a class="nav-main-link menu-link" href="/sanyue/invite_codes.php">
                        <i class="nav-main-link-icon fa fa-ticket-alt"></i>
                        <span class="nav-main-link-name">邀请码管理</span>
                    </a>
                </li>
                <li class="nav-main-item">
                    <a class="nav-main-link menu-link" href="/sanyue/recharge_cards.php">
                        <i class="nav-main-link-icon fa fa-credit-card"></i>
                        <span class="nav-main-link-name">卡密管理</span>
                    </a>
                </li>

                <!-- 应用 -->
                <li class="nav-main-heading">应用</li>
                <li class="nav-main-item">
                    <a class="nav-main-link menu-link" href="/sanyue/app/xiaohongshu.php">
                        <i class="nav-main-link-icon fa fa-book-open"></i>
                        <span class="nav-main-link-name">小红书配置</span>
                    </a>
                </li>
                <li class="nav-main-item">
                    <a class="nav-main-link menu-link" href="/sanyue/app/tempmail.php">
                        <i class="nav-main-link-icon fa fa-envelope"></i>
                        <span class="nav-main-link-name">临时邮箱配置</span>
                    </a>
                </li>

                <!-- 系统设置 -->
                <li class="nav-main-heading">系统设置</li>
                <li class="nav-main-item">
                    <a class="nav-main-link menu-link" href="/sanyue/settings.php">
                        <i class="nav-main-link-icon si si-settings"></i>
                        <span class="nav-main-link-name">系统设置</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
    <!-- END Sidebar Scrolling -->
</nav>
<!-- END Sidebar -->
