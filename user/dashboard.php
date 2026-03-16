<?php
/**
 * 用户端首页 - 仪表盘
 */
session_start();
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../sanyue/config.php';

// 检查登录
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$db = new Database();
$userId = $_SESSION['user_id'];

// 获取用户信息
$user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// 获取网站设置
$siteName = Settings::get('basic.site_name', '用户中心');
$siteLogo = Settings::get('basic.site_logo', '');

// 获取客服设置
$contactWechat = Settings::get('basic.contact_wechat', '');
$contactQrcode = Settings::get('basic.contact_qrcode', '');
$contactWorkTime = Settings::get('basic.contact_work_time', '9:00-21:00');

// 获取问候语
$hour = date('H');
if ($hour < 12) {
    $greeting = '早上好';
} elseif ($hour < 18) {
    $greeting = '下午好';
} else {
    $greeting = '晚上好';
}

// 设置侧边栏参数
$currentPage = 'dashboard';
$baseUrl = '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>控制台 - <?php echo htmlspecialchars($siteName); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/sidebar.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+SC:wght@400;500;700&display=swap');
        body { font-family: 'Inter', 'Noto Sans SC', -apple-system, BlinkMacSystemFont, sans-serif; background-color: #f8fafc; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-sm text-gray-600 bg-[#f8fafc]">

    <?php include 'layout/sidebar.php'; ?>

    <!-- 右侧内容 -->
    <div class="flex-1 flex flex-col min-w-0 h-full relative">
        
        <!-- 顶部 Header -->
        <header class="h-16 bg-white border-b border-gray-200 flex items-center flex-shrink-0 z-20 sticky top-0 w-full">
            <div class="w-full px-6 md:px-10 flex items-center justify-between">
                <!-- 移动端菜单按钮 -->
                <button id="mobile-menu-btn" class="md:hidden text-gray-500 hover:text-blue-600 mr-4">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>

                <!-- 页面标题 -->
                <div class="flex items-center gap-2 text-gray-500 text-sm">
                    <span class="hover:text-gray-700 cursor-pointer">控制台</span>
                    <i class="fa-solid fa-chevron-right text-xs text-gray-300"></i>
                    <span class="font-bold text-gray-800">仪表盘</span>
                </div>
                
                <!-- 右侧工具 -->
                <div class="flex items-center gap-3 md:gap-5">
                    <span class="text-gray-500 text-xs hidden sm:inline"><?php echo date('Y年m月d日'); ?></span>
                </div>
            </div>
        </header>

        <!-- 主内容滚动区 -->
        <main class="flex-1 overflow-y-auto scroll-smooth custom-scrollbar bg-[#f8fafc] p-6 md:p-10">
            
            <!-- 欢迎语 -->
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-gray-800"><?php echo $greeting; ?>，<?php echo htmlspecialchars($user['nickname'] ?: $user['username']); ?> 👋</h1>
                <p class="text-gray-500 text-xs mt-1">欢迎回来，这是您的账户概览。</p>
            </div>

            <!-- 核心指标卡片 -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
                <!-- 余额 -->
                <div class="bg-gradient-to-br from-blue-600 to-blue-700 rounded-xl p-5 shadow-sm flex flex-col justify-between h-32 text-white relative overflow-hidden">
                    <div class="absolute right-4 top-4 text-white/10 text-5xl"><i class="fa-solid fa-wallet"></i></div>
                    <div>
                        <div class="text-white/60 text-xs font-medium uppercase tracking-wide mb-1">账户余额</div>
                        <div class="text-2xl font-bold">¥ <span id="user-balance"><?php echo number_format($user['balance'], 2); ?></span></div>
                    </div>
                    <div class="text-xs text-white/60 mt-auto">
                        可用于消费
                    </div>
                </div>

                <!-- 积分 -->
                <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-xl p-5 shadow-sm flex flex-col justify-between h-32 text-white relative overflow-hidden">
                    <div class="absolute right-4 top-4 text-white/10 text-5xl"><i class="fa-solid fa-coins"></i></div>
                    <div>
                        <div class="text-white/60 text-xs font-medium uppercase tracking-wide mb-1">我的积分</div>
                        <div class="text-2xl font-bold"><span id="user-points"><?php echo number_format($user['points']); ?></span></div>
                    </div>
                    <div class="text-xs text-white/60 mt-auto">
                        可用于兑换
                    </div>
                </div>

                <!-- 联系客服 -->
                <div onclick="openContactModal()" class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-5 shadow-sm flex flex-col justify-between h-32 text-white relative overflow-hidden cursor-pointer">
                    <div class="absolute right-4 top-4 text-white/10 text-5xl"><i class="fa-solid fa-headset"></i></div>
                    <div>
                        <div class="text-white/60 text-xs font-medium uppercase tracking-wide mb-1">联系客服</div>
                        <div class="text-lg font-bold">在线咨询</div>
                    </div>
                    <div class="text-xs text-white/60 mt-auto flex items-center gap-1">
                        <i class="fa-solid fa-arrow-right"></i>
                        点击联系
                    </div>
                </div>

                <!-- 占位卡片 -->
                <div class="bg-white rounded-xl p-5 border border-gray-100 border-dashed shadow-sm flex flex-col items-center justify-center h-32 text-gray-300">
                    <i class="fa-solid fa-plus text-2xl mb-2"></i>
                    <span class="text-xs">敬请期待</span>
                </div>
            </div>

            <!-- 账户信息 -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-start">
                <!-- 基本信息 -->
                <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="font-bold text-gray-800">账户信息</h3>
                        <button id="edit-btn" onclick="toggleEdit()" class="text-blue-600 hover:bg-blue-50 px-3 py-1 rounded text-xs transition-colors">
                            <i class="fa-solid fa-pen-to-square mr-1"></i>编辑
                        </button>
                    </div>
                    <form id="profile-form" class="space-y-4">
                        <!-- 头像 -->
                        <div class="flex items-center justify-between py-3 border-b border-gray-100">
                            <span class="text-gray-500">头像</span>
                            <div class="flex items-center gap-3">
                                <img id="avatar-preview" src="<?php echo $user['avatar'] ?: 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . urlencode($user['username']); ?>" 
                                     class="w-10 h-10 rounded-full bg-gray-200 border border-gray-200">
                                <label class="edit-field hidden cursor-pointer text-blue-600 hover:text-blue-700 text-xs">
                                    <i class="fa-solid fa-upload mr-1"></i>上传
                                    <input type="file" id="avatar-input" accept="image/*" class="hidden" onchange="uploadAvatar(this)">
                                </label>
                            </div>
                        </div>
                        <!-- 用户名 -->
                        <div class="flex items-center justify-between py-3 border-b border-gray-100">
                            <span class="text-gray-500">用户名</span>
                            <span class="font-medium text-gray-800"><?php echo htmlspecialchars($user['username']); ?></span>
                        </div>
                        <!-- 昵称 -->
                        <div class="flex items-center justify-between py-3 border-b border-gray-100">
                            <span class="text-gray-500">昵称</span>
                            <span class="view-field font-medium text-gray-800"><?php echo htmlspecialchars($user['nickname'] ?: '-'); ?></span>
                            <input type="text" name="nickname" value="<?php echo htmlspecialchars($user['nickname'] ?? ''); ?>" 
                                   class="edit-field hidden w-48 text-sm border border-gray-200 rounded-lg px-3 py-1.5 focus:outline-none focus:border-blue-500" placeholder="请输入昵称">
                        </div>
                        <!-- 邮箱 -->
                        <div class="flex items-center justify-between py-3 border-b border-gray-100">
                            <span class="text-gray-500">邮箱</span>
                            <span class="view-field font-medium text-gray-800"><?php echo htmlspecialchars($user['email'] ?: '-'); ?></span>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" 
                                   class="edit-field hidden w-48 text-sm border border-gray-200 rounded-lg px-3 py-1.5 focus:outline-none focus:border-blue-500" placeholder="请输入邮箱">
                        </div>
                        <!-- 手机号 -->
                        <div class="flex items-center justify-between py-3 border-b border-gray-100">
                            <span class="text-gray-500">手机号</span>
                            <span class="view-field font-medium text-gray-800"><?php echo htmlspecialchars($user['phone'] ?: '-'); ?></span>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                   class="edit-field hidden w-48 text-sm border border-gray-200 rounded-lg px-3 py-1.5 focus:outline-none focus:border-blue-500" placeholder="请输入手机号">
                        </div>
                        <!-- 密码 -->
                        <div class="flex items-center justify-between py-3 border-b border-gray-100">
                            <span class="text-gray-500">密码</span>
                            <span class="view-field font-medium text-gray-800">••••••••</span>
                            <input type="password" name="password" value="" 
                                   class="edit-field hidden w-48 text-sm border border-gray-200 rounded-lg px-3 py-1.5 focus:outline-none focus:border-blue-500" placeholder="留空不修改">
                        </div>
                        <!-- 注册时间 -->
                        <div class="flex items-center justify-between py-3">
                            <span class="text-gray-500">注册时间</span>
                            <span class="font-medium text-gray-800"><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></span>
                        </div>
                        <!-- 保存按钮 -->
                        <div id="save-btn-wrap" class="hidden pt-4">
                            <button type="submit" class="w-full bg-blue-600 text-white py-2.5 rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors">
                                <i class="fa-solid fa-check mr-1"></i>保存修改
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 卡密兑换 -->
                <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm h-fit">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="font-bold text-gray-800">卡密兑换</h3>
                    </div>
                    <form id="redeem-form" class="space-y-4">
                        <div>
                            <label class="block text-gray-500 text-xs mb-2">请输入卡密</label>
                            <input type="text" name="card_code" id="card-code-input" 
                                   class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors" 
                                   placeholder="请输入充值卡密码" required>
                        </div>
                        <button type="submit" id="redeem-btn"
                                class="w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white py-3 rounded-lg text-sm font-medium hover:from-blue-700 hover:to-blue-800 transition-all flex items-center justify-center gap-2">
                            <i class="fa-solid fa-gift"></i>
                            <span>立即兑换</span>
                        </button>
                    </form>
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <p class="text-xs text-gray-400 text-center">兑换成功后余额将自动到账</p>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- 公共 JS -->
    <script src="assets/js/common.js"></script>
    <!-- 仪表盘 JS -->
    <script src="assets/js/dashboard.js"></script>
</body>
</html>
