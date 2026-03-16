<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title><?php echo $pageTitle ?? ADMIN_TITLE; ?></title>
    
    <?php 
    // 获取网站图标
    $siteFavicon = Settings::get('site_favicon', '');
    if ($siteFavicon): 
    ?>
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($siteFavicon); ?>">
    <link rel="shortcut icon" href="<?php echo htmlspecialchars($siteFavicon); ?>">
    <?php endif; ?>
    
    <!-- OneUI CSS -->
    <link rel="stylesheet" id="css-main" href="/sanyue/assets/css/oneui.min.css">
    
    <!-- 主题设置脚本 -->
    <script src="/sanyue/assets/js/setTheme.js"></script>
</head>
<body>
    <!-- Page Container -->
    <div id="page-container" class="sidebar-o sidebar-dark enable-page-overlay side-scroll page-header-fixed main-content-narrow">
    <script>
        (function(){
            var s = localStorage.getItem('oneuiSidebarMini');
            var p = document.getElementById('page-container');
            if (s === 'on' && p) {
                p.classList.add('sidebar-mini');
            }
        })();
    </script>
        
        <?php include __DIR__ . '/sidebar.php'; ?>
        <?php include __DIR__ . '/nav.php'; ?>
        
        <!-- Main Container -->
        <main id="main-container">
            <div id="content-area">
