<?php
/**
 * 用户端头部布局
 */
$siteName = Settings::get('site_name', '用户中心');
$siteLogo = Settings::get('site_logo', '');
$siteFavicon = Settings::get('site_favicon', '');
$currentUser = get_logged_user();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title><?php echo $pageTitle ?? '用户中心'; ?> - <?php echo $siteName; ?></title>
    <?php if ($siteFavicon): ?>
    <link rel="shortcut icon" href="<?php echo $siteFavicon; ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="/sanyue/assets/css/oneui.min.css">
    <link rel="stylesheet" href="/user/assets/css/user.css">
</head>
<body>
    <div id="page-container" class="sidebar-o sidebar-dark enable-page-overlay side-scroll page-header-fixed main-content-narrow">
        
        <!-- Sidebar -->
        <nav id="sidebar" aria-label="Main Navigation">
            <!-- Side Header -->
            <div class="content-header">
                <a class="fw-semibold text-dual" href="/user/dashboard.php">
                    <span class="smini-visible">
                        <?php if ($siteLogo): ?>
                            <img src="<?php echo $siteLogo; ?>" alt="Logo" style="max-height: 24px;">
                        <?php else: ?>
                            <i class="fa fa-circle-notch text-primary"></i>
                        <?php endif; ?>
                    </span>
                    <span class="smini-hide fs-5 tracking-wider"><?php echo $siteName; ?></span>
                </a>
                <div>
                    <button type="button" class="btn btn-sm btn-alt-secondary d-lg-none" data-toggle="layout" data-action="sidebar_close">
                        <i class="fa fa-fw fa-times"></i>
                    </button>
                </div>
            </div>
            <!-- END Side Header -->

            <!-- Sidebar Scrolling -->
            <div class="js-sidebar-scroll">
                <!-- Side Navigation -->
                <div class="content-side">
                    <ul class="nav-main">
                        <li class="nav-main-item">
                            <a class="nav-main-link<?php echo $currentPage === 'dashboard' ? ' active' : ''; ?>" href="/user/dashboard.php">
                                <i class="nav-main-link-icon si si-speedometer"></i>
                                <span class="nav-main-link-name">首页</span>
                            </a>
                        </li>
                        <li class="nav-main-heading">应用</li>
                        <li class="nav-main-item">
                            <a class="nav-main-link<?php echo $currentPage === 'xiaohongshu' ? ' active' : ''; ?>" href="/user/app/xiaohongshu.php">
                                <i class="nav-main-link-icon fa fa-book-open"></i>
                                <span class="nav-main-link-name">小红书助手</span>
                            </a>
                        </li>
                        <li class="nav-main-heading">账户</li>
                        <li class="nav-main-item">
                            <a class="nav-main-link<?php echo $currentPage === 'profile' ? ' active' : ''; ?>" href="/user/profile.php">
                                <i class="nav-main-link-icon si si-user"></i>
                                <span class="nav-main-link-name">个人资料</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link<?php echo $currentPage === 'recharge' ? ' active' : ''; ?>" href="/user/recharge.php">
                                <i class="nav-main-link-icon fa fa-wallet"></i>
                                <span class="nav-main-link-name">充值中心</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link<?php echo $currentPage === 'invite' ? ' active' : ''; ?>" href="/user/invite.php">
                                <i class="nav-main-link-icon fa fa-user-plus"></i>
                                <span class="nav-main-link-name">邀请好友</span>
                            </a>
                        </li>
                    </ul>
                </div>
                <!-- END Side Navigation -->
            </div>
            <!-- END Sidebar Scrolling -->
        </nav>
        <!-- END Sidebar -->

        <!-- Header -->
        <header id="page-header">
            <div class="content-header">
                <div class="d-flex align-items-center">
                    <button type="button" class="btn btn-sm btn-alt-secondary me-2 d-lg-none" data-toggle="layout" data-action="sidebar_toggle">
                        <i class="fa fa-fw fa-bars"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-alt-secondary me-2 d-none d-lg-inline-block" data-toggle="layout" data-action="sidebar_mini_toggle">
                        <i class="fa fa-fw fa-ellipsis-v"></i>
                    </button>
                </div>
                <div class="d-flex align-items-center">
                    <!-- User Dropdown -->
                    <div class="dropdown d-inline-block ms-2">
                        <button type="button" class="btn btn-sm btn-alt-secondary d-flex align-items-center" id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <img class="rounded-circle" src="<?php echo $currentUser['avatar'] ?: '/sanyue/assets/media/avatars/avatar0.jpg'; ?>" alt="Avatar" style="width: 21px;">
                            <span class="d-none d-sm-inline-block ms-2"><?php echo htmlspecialchars($currentUser['nickname'] ?: $currentUser['username']); ?></span>
                            <i class="fa fa-fw fa-angle-down d-none d-sm-inline-block opacity-50 ms-1"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-md dropdown-menu-end p-0 border-0" aria-labelledby="page-header-user-dropdown">
                            <div class="p-3 text-center bg-body-light border-bottom rounded-top">
                                <img class="img-avatar img-avatar48" src="<?php echo $currentUser['avatar'] ?: '/sanyue/assets/media/avatars/avatar0.jpg'; ?>" alt="">
                                <p class="mt-2 mb-0 fw-medium"><?php echo htmlspecialchars($currentUser['nickname'] ?: $currentUser['username']); ?></p>
                                <p class="mb-0 text-muted fs-sm">余额: ¥<?php echo number_format($currentUser['balance'], 2); ?></p>
                            </div>
                            <div class="p-2">
                                <a class="dropdown-item d-flex align-items-center justify-content-between" href="/user/profile.php">
                                    <span class="fs-sm fw-medium">个人资料</span>
                                </a>
                                <a class="dropdown-item d-flex align-items-center justify-content-between" href="/user/recharge.php">
                                    <span class="fs-sm fw-medium">充值中心</span>
                                </a>
                            </div>
                            <div class="p-2 border-top">
                                <a class="dropdown-item d-flex align-items-center justify-content-between" href="javascript:void(0)" onclick="logout()">
                                    <span class="fs-sm fw-medium">退出登录</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    <!-- END User Dropdown -->
                </div>
            </div>
        </header>
        <!-- END Header -->

        <!-- Main Container -->
        <main id="main-container">
