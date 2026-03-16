<?php
/**
 * 仪表盘
 */
require_once 'common/init.php';
require_login();

$db = new Database();
$adminCount = $db->fetchOne("SELECT COUNT(*) as count FROM admins")['count'] ?? 0;
$todayLogins = $db->fetchOne("SELECT COUNT(*) as count FROM admins WHERE DATE(last_login) = CURDATE()")['count'] ?? 0;
$systemInfo = [
    'php_version' => PHP_VERSION,
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'mysql_version' => $db->fetchOne("SELECT VERSION() as version")['version'] ?? 'Unknown',
    'upload_max' => ini_get('upload_max_filesize'),
    'memory_limit' => ini_get('memory_limit'),
];
$recentAdmins = $db->fetchAll("SELECT username, last_login, avatar FROM admins ORDER BY last_login DESC LIMIT 5");

include 'layout/header.php';
?>

<!-- Hero -->
<div class="content">
    <div class="d-flex flex-column flex-md-row justify-content-md-between align-items-md-center py-2 text-center text-md-start">
        <div class="flex-grow-1 mb-1 mb-md-0">
            <h1 class="h3 fw-bold mb-2">仪表盘</h1>
            <h2 class="h6 fw-medium text-muted mb-0">
                欢迎回来，<span class="fw-semibold"><?php echo $_SESSION['admin_name'] ?? '管理员'; ?></span>，祝您工作愉快！
            </h2>
        </div>
    </div>
</div>

<!-- Page Content -->
<div class="content">
    <!-- 统计卡片 -->
    <div class="row">
        <div class="col-6 col-md-3 col-lg-6 col-xl-3">
            <a class="block block-rounded block-link-shadow text-center" href="/sanyue/users.php">
                <div class="block-content block-content-full">
                    <div class="fs-2 fw-bold text-primary"><?php echo $adminCount; ?></div>
                </div>
                <div class="block-content py-2 bg-body-light">
                    <p class="fw-medium fs-sm text-muted mb-0">
                        <i class="fa fa-user-shield me-1"></i>管理员总数
                    </p>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3 col-lg-6 col-xl-3">
            <a class="block block-rounded block-link-shadow text-center" href="javascript:void(0)">
                <div class="block-content block-content-full">
                    <div class="fs-2 fw-bold text-success"><?php echo $todayLogins; ?></div>
                </div>
                <div class="block-content py-2 bg-body-light">
                    <p class="fw-medium fs-sm text-muted mb-0">
                        <i class="fa fa-sign-in-alt me-1"></i>今日登录
                    </p>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3 col-lg-6 col-xl-3">
            <a class="block block-rounded block-link-shadow text-center" href="javascript:void(0)">
                <div class="block-content block-content-full">
                    <div class="fs-2 fw-bold text-info"><i class="fa fa-server"></i></div>
                </div>
                <div class="block-content py-2 bg-body-light">
                    <p class="fw-medium fs-sm text-muted mb-0">
                        <i class="fa fa-check-circle text-success me-1"></i>系统正常
                    </p>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3 col-lg-6 col-xl-3">
            <a class="block block-rounded block-link-shadow text-center" href="/sanyue/settings.php">
                <div class="block-content block-content-full">
                    <div class="fs-2 fw-bold text-warning"><i class="fa fa-cog"></i></div>
                </div>
                <div class="block-content py-2 bg-body-light">
                    <p class="fw-medium fs-sm text-muted mb-0">
                        <i class="fa fa-wrench me-1"></i>系统设置
                    </p>
                </div>
            </a>
        </div>
    </div>

    <div class="row">
        <!-- 最近登录 -->
        <div class="col-lg-6">
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title"><i class="fa fa-users text-muted me-1"></i> 最近登录</h3>
                </div>
                <div class="block-content">
                    <table class="table table-borderless table-striped table-vcenter fs-sm">
                        <tbody>
                            <?php if (!empty($recentAdmins)): ?>
                                <?php foreach ($recentAdmins as $admin): ?>
                                <tr>
                                    <td class="text-center" style="width: 40px;">
                                        <img class="img-avatar img-avatar32" src="<?php echo $admin['avatar'] ?? '/sanyue/assets/media/avatars/avatar10.jpg'; ?>" alt="">
                                    </td>
                                    <td><div class="fw-semibold"><?php echo htmlspecialchars($admin['username']); ?></div></td>
                                    <td class="text-end text-muted">
                                        <small><?php echo $admin['last_login'] ? date('m-d H:i', strtotime($admin['last_login'])) : '从未登录'; ?></small>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="text-center text-muted">暂无数据</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- 系统信息 -->
    <div class="block block-rounded">
        <div class="block-header block-header-default">
            <h3 class="block-title"><i class="fa fa-info-circle text-muted me-1"></i> 系统信息</h3>
        </div>
        <div class="block-content">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-borderless table-vcenter">
                        <tr><td class="fw-semibold" style="width: 140px;">PHP 版本</td><td><?php echo $systemInfo['php_version']; ?></td></tr>
                        <tr><td class="fw-semibold">MySQL 版本</td><td><?php echo $systemInfo['mysql_version']; ?></td></tr>
                        <tr><td class="fw-semibold">服务器软件</td><td><?php echo $systemInfo['server_software']; ?></td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-borderless table-vcenter">
                        <tr><td class="fw-semibold" style="width: 140px;">上传限制</td><td><?php echo $systemInfo['upload_max']; ?></td></tr>
                        <tr><td class="fw-semibold">内存限制</td><td><?php echo $systemInfo['memory_limit']; ?></td></tr>
                        <tr><td class="fw-semibold">当前时间</td><td><?php echo date('Y-m-d H:i:s'); ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'layout/footer.php'; ?>
