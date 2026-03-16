<?php
/**
 * 用户端 - 临时邮箱
 */
session_start();
require_once __DIR__ . '/../../../core/config.php';
require_once __DIR__ . '/../../../core/db.php';
require_once __DIR__ . '/../../../sanyue/config.php';

// 检查登录
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header('Location: ../../login.php');
    exit;
}

$db = new Database();
$userId = $_SESSION['user_id'];

// 清理过期邮箱
$db->query("DELETE FROM tempmail_mails WHERE email_id IN (SELECT id FROM tempmail_emails WHERE expire_at IS NOT NULL AND expire_at < NOW())");
$db->query("DELETE FROM tempmail_emails WHERE expire_at IS NOT NULL AND expire_at < NOW()");

// 获取用户信息
$user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
if (!$user) {
    session_destroy();
    header('Location: ../../login.php');
    exit;
}

// 获取网站设置
$siteName = Settings::get('basic.site_name', '用户中心');
$siteLogo = Settings::get('basic.site_logo', '');

// 获取客服设置
$contactWechat = Settings::get('basic.contact_wechat', '');
$contactQrcode = Settings::get('basic.contact_qrcode', '');
$contactWorkTime = Settings::get('basic.contact_work_time', '9:00-21:00');

// 获取临时邮箱价格配置
$priceConfigs = $db->fetchAll("SELECT `key`, `value` FROM tempmail_config WHERE `key` LIKE 'price_%'");
$prices = [
    '1h' => 0.05,
    '24h' => 0.1,
    '3d' => 0.2,
    'forever' => 0.5
];
foreach ($priceConfigs as $pc) {
    $key = str_replace('price_', '', $pc['key']);
    $prices[$key] = floatval($pc['value']);
}

// 获取可用域名
$domains = $db->fetchAll("SELECT domain FROM tempmail_domains WHERE status = 1 ORDER BY id ASC");

// 获取用户的临时邮箱列表
$emails = $db->fetchAll(
    "SELECT * FROM tempmail_emails WHERE user_id = ? ORDER BY created_at DESC",
    [$userId]
);

// 设置侧边栏参数
$currentPage = 'tempmail';
$baseUrl = '../../';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>临时邮箱 - <?php echo htmlspecialchars($siteName); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/sidebar.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+SC:wght@400;500;700&display=swap');
        body { font-family: 'Inter', 'Noto Sans SC', -apple-system, BlinkMacSystemFont, sans-serif; background-color: #f8fafc; }
        
        /* 邮箱列表样式 */
        .email-item { transition: all 0.15s ease; }
        .email-item:hover { background-color: #f8fafc; }
        .email-item.active { background-color: #eff6ff; border-left: 3px solid #3b82f6; }
        .email-item .delete-btn { opacity: 0; transition: opacity 0.15s ease; }
        .email-item:hover .delete-btn { opacity: 1; }
        .mail-item { transition: all 0.15s ease; }
        .mail-item:hover { background-color: #f8fafc; }
        .mail-item.active { background-color: #eff6ff; }
        .mail-item.unread { font-weight: 600; }
        
        /* 手机端删除按钮始终显示 */
        @media (max-width: 768px) {
            .email-item .delete-btn { opacity: 1; }
        }
        
        /* 手机端底部导航 */
        .mobile-tab-bar {
            display: none;
        }
        @media (max-width: 768px) {
            .mobile-tab-bar {
                display: flex;
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background: white;
                border-top: 1px solid #e5e7eb;
                z-index: 40;
                padding: 8px 0;
                padding-bottom: calc(8px + env(safe-area-inset-bottom));
            }
            .mobile-tab-bar button {
                flex: 1;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 2px;
                padding: 8px 4px;
                color: #9ca3af;
                font-size: 10px;
                transition: color 0.15s;
            }
            .mobile-tab-bar button.active {
                color: #3b82f6;
            }
            .mobile-tab-bar button i {
                font-size: 18px;
            }
            
            /* 手机端面板 */
            .mobile-panel {
                position: fixed;
                top: 64px;
                left: 0;
                right: 0;
                bottom: 60px;
                background: white;
                z-index: 30;
                display: none;
                flex-direction: column;
            }
            .mobile-panel.active {
                display: flex;
            }
            
            /* 隐藏桌面端三栏布局 */
            .desktop-layout {
                display: none !important;
            }
        }
        
        /* 桌面端显示三栏布局 */
        @media (min-width: 769px) {
            .mobile-tab-bar, .mobile-panel {
                display: none !important;
            }
            .desktop-layout {
                display: flex !important;
            }
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-sm text-gray-600 bg-[#f8fafc]">

    <?php include '../../layout/sidebar.php'; ?>

    <!-- 右侧内容区 -->
    <div class="flex-1 flex flex-col min-w-0 h-full relative">
        
        <!-- 顶部 Header -->
        <header class="h-16 bg-white border-b border-gray-200 flex items-center flex-shrink-0 z-20 sticky top-0 w-full">
            <div class="w-full px-6 md:px-10 flex items-center justify-between">
                <button id="mobile-menu-btn" class="md:hidden text-gray-500 hover:text-blue-600 mr-4 p-2 -ml-2">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <div class="flex items-center gap-2 text-gray-500 text-sm">
                    <a href="../dashboard.php" class="hover:text-gray-700 cursor-pointer">控制台</a>
                    <i class="fa-solid fa-chevron-right text-xs text-gray-300"></i>
                    <span class="font-bold text-gray-800">临时邮箱</span>
                </div>
                <div class="flex items-center gap-3 md:gap-5">
                    <span class="text-gray-500 text-xs hidden sm:inline">余额: ¥<?php echo number_format($user['balance'], 2); ?></span>
                </div>
            </div>
        </header>

        <!-- 主内容区：三栏布局（桌面端） -->
        <main class="flex-1 flex overflow-hidden desktop-layout">
            <!-- 左侧：我的邮箱列表 -->
            <div class="w-72 bg-white border-r border-gray-200 flex flex-col flex-shrink-0">
                <div class="p-4 border-b border-gray-100">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold text-gray-800">我的邮箱</h2>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-gray-400"><span id="email-count"><?php echo count($emails); ?></span> 个邮箱</span>
                            <button onclick="showCreateModal()" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium py-1.5 px-3 rounded-lg transition-colors flex items-center gap-1">
                                <i class="fa-solid fa-plus text-xs"></i>
                                <span>创建新邮箱</span>
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="flex-1 overflow-y-auto custom-scrollbar" id="email-list">
                    <?php if (empty($emails)): ?>
                    <div class="p-6 text-center text-gray-400">
                        <i class="fa-regular fa-envelope text-3xl mb-2"></i>
                        <p class="text-sm">暂无邮箱</p>
                        <p class="text-xs mt-1">点击上方按钮创建</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($emails as $index => $email): 
                        $expireText = '永久有效';
                        if (!empty($email['expire_at'])) {
                            $expireTime = strtotime($email['expire_at']);
                            if ($expireTime < time()) {
                                $expireText = '已过期';
                            } else {
                                $expireText = date('m/d H:i', $expireTime) . ' 过期';
                            }
                        }
                    ?>
                    <div class="email-item px-4 py-3 cursor-pointer border-b border-gray-50 <?php echo $index === 0 ? 'active' : ''; ?>" 
                         data-email-id="<?php echo $email['id']; ?>"
                         data-email="<?php echo htmlspecialchars($email['email']); ?>"
                         data-expire-at="<?php echo htmlspecialchars($email['expire_at'] ?? ''); ?>"
                         onclick="selectEmail(this)">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0">
                                <i class="fa-regular fa-envelope"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-sm font-medium text-gray-800 truncate"><?php echo htmlspecialchars($email['email']); ?></div>
                                <div class="text-xs text-gray-400"><?php echo $expireText; ?></div>
                            </div>
                            <button class="delete-btn text-gray-300 hover:text-red-500 transition-colors p-1" 
                                    onclick="event.stopPropagation(); deleteEmail(<?php echo $email['id']; ?>, this)" 
                                    title="删除邮箱">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- 中间：邮件列表 -->
            <div class="w-80 bg-white border-r border-gray-200 flex flex-col flex-shrink-0">
                <div class="p-4 border-b border-gray-100">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold text-gray-800">选择邮箱查看消息</h2>
                        <button onclick="refreshMails()" class="text-gray-400 hover:text-blue-600 transition-colors" title="刷新">
                            <i class="fa-solid fa-rotate" id="refresh-icon"></i>
                        </button>
                    </div>
                    <div class="flex items-center gap-2 mt-2">
                        <span id="current-email" class="text-xs text-gray-500 truncate flex-1">
                            <?php echo !empty($emails) ? htmlspecialchars($emails[0]['email']) : '未选择邮箱'; ?>
                        </span>
                        <button onclick="copyCurrentEmail()" class="text-gray-400 hover:text-blue-600 transition-colors text-xs" title="复制邮箱">
                            <i class="fa-regular fa-copy"></i>
                        </button>
                        <span class="text-xs text-gray-400">(<span id="mail-count">0</span> 封)</span>
                    </div>
                </div>
                
                <div class="flex-1 overflow-y-auto custom-scrollbar" id="mail-list">
                    <div class="p-6 text-center text-gray-400">
                        <i class="fa-regular fa-inbox text-3xl mb-2"></i>
                        <p class="text-sm">暂无邮件</p>
                    </div>
                </div>
            </div>
            
            <!-- 右侧：邮件内容 -->
            <div class="flex-1 bg-white flex flex-col min-w-0">
                <div class="p-4 border-b border-gray-100">
                    <h2 class="font-bold text-gray-800">选择邮件查看详情</h2>
                </div>
                
                <div class="p-4 border-b border-gray-100" id="mail-header" style="display:none;">
                    <h3 class="font-bold text-gray-800 text-base mb-2" id="mail-subject">邮件主题</h3>
                    <div class="flex items-center gap-4 text-sm text-gray-500">
                        <span><i class="fa-regular fa-user mr-1"></i><span id="mail-from">发件人</span></span>
                        <span><i class="fa-regular fa-clock mr-1"></i><span id="mail-time">时间</span></span>
                    </div>
                </div>
                
                <div class="px-4 py-2 border-b border-gray-100 flex items-center gap-4" id="mail-format-bar" style="display:none;">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="mail-format" value="html" checked class="text-blue-600" onchange="switchMailFormat('html')">
                        <span class="text-sm text-gray-600">HTML 格式</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="mail-format" value="text" class="text-blue-600" onchange="switchMailFormat('text')">
                        <span class="text-sm text-gray-600">纯文本格式</span>
                    </label>
                </div>
                
                <div class="flex-1 overflow-y-auto custom-scrollbar" id="mail-content-wrap">
                    <div class="h-full flex items-center justify-center text-gray-400">
                        <div class="text-center">
                            <i class="fa-regular fa-envelope-open text-5xl mb-3"></i>
                            <p>选择一封邮件查看内容</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        
        <!-- 手机端面板 -->
        <!-- 邮箱列表面板 -->
        <div class="mobile-panel active" id="mobile-emails-panel">
            <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="font-bold text-gray-800">我的邮箱</h2>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-400"><span id="mobile-email-count"><?php echo count($emails); ?></span> 个</span>
                    <button onclick="showCreateModal()" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium py-1.5 px-3 rounded-lg transition-colors">
                        <i class="fa-solid fa-plus mr-1"></i>创建
                    </button>
                </div>
            </div>
            <div class="flex-1 overflow-y-auto" id="mobile-email-list">
                <?php if (empty($emails)): ?>
                <div class="p-6 text-center text-gray-400">
                    <i class="fa-regular fa-envelope text-3xl mb-2"></i>
                    <p class="text-sm">暂无邮箱</p>
                    <p class="text-xs mt-1">点击上方按钮创建</p>
                </div>
                <?php else: ?>
                <?php foreach ($emails as $index => $email): 
                    $expireText = '永久有效';
                    if (!empty($email['expire_at'])) {
                        $expireTime = strtotime($email['expire_at']);
                        if ($expireTime < time()) {
                            $expireText = '已过期';
                        } else {
                            $expireText = date('m/d H:i', $expireTime) . ' 过期';
                        }
                    }
                ?>
                <div class="email-item px-4 py-3 cursor-pointer border-b border-gray-50 <?php echo $index === 0 ? 'active' : ''; ?>" 
                     data-email-id="<?php echo $email['id']; ?>"
                     data-email="<?php echo htmlspecialchars($email['email']); ?>"
                     data-expire-at="<?php echo htmlspecialchars($email['expire_at'] ?? ''); ?>"
                     onclick="selectEmailMobile(this)">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center text-sm flex-shrink-0">
                            <i class="fa-regular fa-envelope"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-medium text-gray-800 truncate"><?php echo htmlspecialchars($email['email']); ?></div>
                            <div class="text-xs text-gray-400 mt-0.5"><?php echo $expireText; ?></div>
                        </div>
                        <button class="delete-btn text-gray-400 hover:text-red-500 transition-colors p-2" 
                                onclick="event.stopPropagation(); deleteEmail(<?php echo $email['id']; ?>, this)" 
                                title="删除邮箱">
                            <i class="fa-regular fa-trash-can"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- 邮件列表面板 -->
        <div class="mobile-panel" id="mobile-mails-panel">
            <div class="p-4 border-b border-gray-100">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-gray-800 truncate flex-1" id="mobile-current-email">
                        <?php echo !empty($emails) ? htmlspecialchars($emails[0]['email']) : '未选择邮箱'; ?>
                    </h2>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <button onclick="copyCurrentEmail()" class="text-gray-400 hover:text-blue-600 p-2">
                            <i class="fa-regular fa-copy"></i>
                        </button>
                        <button onclick="refreshMails()" class="text-gray-400 hover:text-blue-600 p-2">
                            <i class="fa-solid fa-rotate" id="mobile-refresh-icon"></i>
                        </button>
                    </div>
                </div>
                <div class="text-xs text-gray-400 mt-1"><span id="mobile-mail-count">0</span> 封邮件</div>
            </div>
            <div class="flex-1 overflow-y-auto" id="mobile-mail-list">
                <div class="p-6 text-center text-gray-400">
                    <i class="fa-regular fa-inbox text-3xl mb-2"></i>
                    <p class="text-sm">暂无邮件</p>
                </div>
            </div>
        </div>
        
        <!-- 邮件内容面板 -->
        <div class="mobile-panel" id="mobile-content-panel">
            <div class="p-4 border-b border-gray-100 flex items-center gap-3">
                <button onclick="switchMobileTab('mails')" class="text-gray-400 hover:text-gray-600">
                    <i class="fa-solid fa-arrow-left"></i>
                </button>
                <h2 class="font-bold text-gray-800 flex-1 truncate" id="mobile-mail-subject">邮件详情</h2>
            </div>
            <div class="p-4 border-b border-gray-100" id="mobile-mail-header" style="display:none;">
                <div class="text-sm text-gray-500 mb-1"><i class="fa-regular fa-user mr-1"></i><span id="mobile-mail-from">发件人</span></div>
                <div class="text-xs text-gray-400"><i class="fa-regular fa-clock mr-1"></i><span id="mobile-mail-time">时间</span></div>
            </div>
            <div class="px-4 py-2 border-b border-gray-100 flex items-center gap-4" id="mobile-mail-format-bar" style="display:none;">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="mobile-mail-format" value="html" checked class="text-blue-600" onchange="switchMailFormat('html')">
                    <span class="text-sm text-gray-600">HTML</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="mobile-mail-format" value="text" class="text-blue-600" onchange="switchMailFormat('text')">
                    <span class="text-sm text-gray-600">纯文本</span>
                </label>
            </div>
            <div class="flex-1 overflow-y-auto" id="mobile-mail-content-wrap">
                <div class="h-full flex items-center justify-center text-gray-400">
                    <div class="text-center">
                        <i class="fa-regular fa-envelope-open text-4xl mb-3"></i>
                        <p class="text-sm">选择邮件查看内容</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- 手机端底部导航 -->
        <div class="mobile-tab-bar">
            <button class="active" onclick="switchMobileTab('emails')" id="tab-emails">
                <i class="fa-regular fa-envelope"></i>
                <span>邮箱</span>
            </button>
            <button onclick="switchMobileTab('mails')" id="tab-mails">
                <i class="fa-regular fa-inbox"></i>
                <span>收件箱</span>
            </button>
            <button onclick="switchMobileTab('content')" id="tab-content">
                <i class="fa-regular fa-file-lines"></i>
                <span>邮件</span>
            </button>
        </div>
    </div>

    <!-- 创建邮箱模态框 -->
    <div id="create-modal" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="hideCreateModal()"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-lg px-4">
            <div class="bg-white rounded-2xl shadow-2xl overflow-hidden max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between px-4 sm:px-6 py-4 sm:py-5 sticky top-0 bg-white border-b border-gray-100">
                    <h3 class="font-bold text-gray-800 text-base sm:text-lg">创建新的临时邮箱</h3>
                    <button onclick="hideCreateModal()" class="text-gray-400 hover:text-gray-600 p-1">
                        <i class="fa-solid fa-xmark text-xl"></i>
                    </button>
                </div>
                <form id="create-form" onsubmit="createEmail(event)">
                    <div class="px-4 sm:px-6 pb-4 sm:pb-6 space-y-4 sm:space-y-5">
                        <!-- 邮箱地址输入 -->
                        <div class="flex flex-col sm:flex-row gap-2 sm:gap-3">
                            <div class="flex gap-2 flex-1">
                                <input type="text" id="email-prefix" 
                                       class="flex-1 min-w-0 border border-gray-200 rounded-xl px-3 sm:px-4 py-2.5 sm:py-3 text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                                       placeholder="输入邮箱前缀" required oninput="updateEmailPreview()">
                                <button type="button" onclick="generateRandomPrefix()" class="w-10 h-10 sm:w-11 sm:h-11 border border-gray-200 rounded-xl flex items-center justify-center text-gray-500 hover:bg-gray-50 hover:text-blue-600 transition-colors flex-shrink-0" title="随机生成">
                                    <i class="fa-solid fa-rotate"></i>
                                </button>
                            </div>
                            <select id="email-domain" class="w-full sm:w-40 border border-gray-200 rounded-xl px-3 py-2.5 sm:py-3 text-sm focus:outline-none focus:border-blue-500 bg-white" onchange="updateEmailPreview()">
                                <?php foreach ($domains as $d): ?>
                                <option value="<?php echo htmlspecialchars($d['domain']); ?>">@<?php echo htmlspecialchars($d['domain']); ?></option>
                                <?php endforeach; ?>
                                <?php if (empty($domains)): ?>
                                <option value="">暂无可用域名</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        
                        <!-- 过期时间 -->
                        <div>
                            <div class="text-gray-600 text-sm mb-2">过期时间</div>
                            <div class="grid grid-cols-4 gap-2">
                                <label class="flex items-center justify-center gap-1.5 cursor-pointer border border-gray-200 rounded-lg py-2 px-2 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 transition-colors">
                                    <input type="radio" name="expire_time" value="1h" class="w-3.5 h-3.5 text-blue-600" onchange="updatePrice()">
                                    <span class="text-xs sm:text-sm text-gray-700">1小时</span>
                                </label>
                                <label class="flex items-center justify-center gap-1.5 cursor-pointer border border-gray-200 rounded-lg py-2 px-2 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 transition-colors">
                                    <input type="radio" name="expire_time" value="24h" checked class="w-3.5 h-3.5 text-blue-600" onchange="updatePrice()">
                                    <span class="text-xs sm:text-sm text-gray-700">24小时</span>
                                </label>
                                <label class="flex items-center justify-center gap-1.5 cursor-pointer border border-gray-200 rounded-lg py-2 px-2 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 transition-colors">
                                    <input type="radio" name="expire_time" value="3d" class="w-3.5 h-3.5 text-blue-600" onchange="updatePrice()">
                                    <span class="text-xs sm:text-sm text-gray-700">3天</span>
                                </label>
                                <label class="flex items-center justify-center gap-1.5 cursor-pointer border border-gray-200 rounded-lg py-2 px-2 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 transition-colors">
                                    <input type="radio" name="expire_time" value="forever" class="w-3.5 h-3.5 text-blue-600" onchange="updatePrice()">
                                    <span class="text-xs sm:text-sm text-gray-700">永久</span>
                                </label>
                            </div>
                        </div>
                        
                        <!-- 完整邮箱预览 -->
                        <div class="flex items-center gap-2 text-sm bg-gray-50 rounded-lg p-3">
                            <span class="text-gray-500 flex-shrink-0">邮箱:</span>
                            <span id="email-preview" class="text-gray-800 font-medium truncate flex-1">-</span>
                            <button type="button" onclick="copyEmailPreview()" class="text-gray-400 hover:text-blue-600 transition-colors flex-shrink-0 p-1" title="复制">
                                <i class="fa-regular fa-copy"></i>
                            </button>
                        </div>
                        
                        <!-- 费用信息 -->
                        <div class="bg-blue-50 rounded-xl p-3 sm:p-4">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600">创建费用</span>
                                <span id="create-price" class="font-bold text-blue-600">¥<?php echo number_format($prices['24h'], 2); ?></span>
                            </div>
                            <div class="flex items-center justify-between text-sm mt-2">
                                <span class="text-gray-600">当前余额</span>
                                <span id="modal-balance" class="font-medium text-gray-800">¥<?php echo number_format($user['balance'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="px-4 sm:px-6 py-3 sm:py-4 flex gap-3 border-t border-gray-100 bg-gray-50">
                        <button type="button" onclick="hideCreateModal()" class="flex-1 px-4 py-2.5 border border-gray-200 text-gray-600 rounded-xl text-sm font-medium hover:bg-gray-100 transition-colors bg-white">
                            取消
                        </button>
                        <button type="submit" id="create-btn" class="flex-1 px-4 py-2.5 bg-blue-600 text-white rounded-xl text-sm font-medium hover:bg-blue-700 transition-colors">
                            创建
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Toast 提示 -->
    <div id="toast-container" class="fixed top-4 right-4 z-[60] space-y-2"></div>

    <!-- 删除确认模态框 -->
    <div id="delete-modal" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="hideDeleteModal()"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-sm mx-4">
            <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
                <div class="p-6 text-center">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fa-regular fa-trash-can text-red-500 text-2xl"></i>
                    </div>
                    <h3 class="font-bold text-gray-800 text-lg mb-2">确认删除邮箱？</h3>
                    <p class="text-gray-500 text-sm">删除后该邮箱及其所有邮件将无法恢复</p>
                </div>
                <div class="px-6 pb-6 flex gap-3">
                    <button onclick="hideDeleteModal()" class="flex-1 px-4 py-2.5 border border-gray-200 text-gray-600 rounded-xl text-sm font-medium hover:bg-gray-50 transition-colors">
                        取消
                    </button>
                    <button id="confirm-delete-btn" onclick="confirmDeleteEmail()" class="flex-1 px-4 py-2.5 bg-red-500 text-white rounded-xl text-sm font-medium hover:bg-red-600 transition-colors">
                        确认删除
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 引入外部JS -->
    <script src="../../assets/js/tempmail.js"></script>
    <script>
    // 价格配置（供JS使用）
    window.emailPrices = {
        '1h': <?php echo $prices['1h']; ?>,
        '24h': <?php echo $prices['24h']; ?>,
        '3d': <?php echo $prices['3d']; ?>,
        'forever': <?php echo $prices['forever']; ?>
    };
    
    // 当前余额（供JS使用）
    window.currentBalance = <?php echo $user['balance']; ?>;
    
    // 页面加载完成后初始化
    document.addEventListener('DOMContentLoaded', function() {
        // 初始化临时邮箱
        initTempmail(
            <?php echo !empty($emails) ? $emails[0]['id'] : 'null'; ?>,
            '<?php echo !empty($emails) ? addslashes($emails[0]['email']) : ''; ?>'
        );
    });
    
    // 手机端 Tab 切换
    function switchMobileTab(tab) {
        // 隐藏所有面板
        document.querySelectorAll('.mobile-panel').forEach(p => p.classList.remove('active'));
        // 取消所有 tab 激活状态
        document.querySelectorAll('.mobile-tab-bar button').forEach(b => b.classList.remove('active'));
        
        // 显示对应面板
        document.getElementById('mobile-' + tab + '-panel').classList.add('active');
        document.getElementById('tab-' + tab).classList.add('active');
    }
    
    // 手机端选择邮箱
    function selectEmailMobile(el) {
        // 更新选中状态
        document.querySelectorAll('#mobile-email-list .email-item').forEach(item => item.classList.remove('active'));
        el.classList.add('active');
        
        // 同步桌面端
        const emailId = el.dataset.emailId;
        const emailAddress = el.dataset.email;
        
        currentEmailId = emailId;
        currentEmailAddress = emailAddress;
        
        // 更新显示
        document.getElementById('mobile-current-email').textContent = emailAddress;
        if (document.getElementById('current-email')) {
            document.getElementById('current-email').textContent = emailAddress;
        }
        
        // 同步桌面端选中状态
        document.querySelectorAll('#email-list .email-item').forEach(item => {
            item.classList.toggle('active', item.dataset.emailId === emailId);
        });
        
        // 加载邮件并切换到收件箱
        loadMails(emailId);
        switchMobileTab('mails');
        startAutoRefresh();
    }
    
    // 手机端选择邮件
    function selectMailMobile(el, mailId) {
        document.querySelectorAll('#mobile-mail-list .mail-item').forEach(item => item.classList.remove('active'));
        el.classList.add('active');
        el.classList.remove('unread');
        
        // 更新图标
        const icon = el.querySelector('i');
        if (icon) {
            icon.className = 'fa-regular fa-envelope-open';
        }
        
        currentMailId = mailId;
        
        // 切换到内容面板
        switchMobileTab('content');
        
        // 加载邮件内容
        loadMailDetailMobile(mailId);
    }
    
    // 加载邮件详情（手机端）
    async function loadMailDetailMobile(mailId) {
        document.getElementById('mobile-mail-header').style.display = 'none';
        document.getElementById('mobile-mail-format-bar').style.display = 'none';
        document.getElementById('mobile-mail-content-wrap').innerHTML = `
            <div class="h-full flex items-center justify-center text-gray-400">
                <div class="text-center">
                    <i class="fa-solid fa-spinner fa-spin text-3xl mb-3"></i>
                    <p>加载中...</p>
                </div>
            </div>
        `;
        
        try {
            const res = await fetch(`../../api/tempmail.php?a=mail_detail&mail_id=${mailId}`);
            const data = await res.json();
            
            if (data.success) {
                currentMailData = data.data;
                
                document.getElementById('mobile-mail-subject').textContent = currentMailData.subject || '(无主题)';
                document.getElementById('mobile-mail-from').textContent = currentMailData.from_email;
                document.getElementById('mobile-mail-time').textContent = currentMailData.created_at;
                document.getElementById('mobile-mail-header').style.display = 'block';
                document.getElementById('mobile-mail-format-bar').style.display = 'flex';
                
                // 同步桌面端
                if (document.getElementById('mail-subject')) {
                    document.getElementById('mail-subject').textContent = currentMailData.subject || '(无主题)';
                    document.getElementById('mail-from').textContent = currentMailData.from_email;
                    document.getElementById('mail-time').textContent = currentMailData.created_at;
                    document.getElementById('mail-header').style.display = 'block';
                    document.getElementById('mail-format-bar').style.display = 'flex';
                }
                
                // 默认显示HTML格式
                document.querySelector('input[name="mobile-mail-format"][value="html"]').checked = true;
                switchMailFormat('html');
            } else {
                document.getElementById('mobile-mail-content-wrap').innerHTML = `
                    <div class="h-full flex items-center justify-center text-red-400">
                        <div class="text-center">
                            <i class="fa-solid fa-exclamation-circle text-3xl mb-3"></i>
                            <p>${data.message || '加载失败'}</p>
                        </div>
                    </div>
                `;
            }
        } catch (e) {
            document.getElementById('mobile-mail-content-wrap').innerHTML = `
                <div class="h-full flex items-center justify-center text-red-400">
                    <div class="text-center">
                        <i class="fa-solid fa-exclamation-circle text-3xl mb-3"></i>
                        <p>网络错误</p>
                    </div>
                </div>
            `;
        }
    }
    </script>
</body>
</html>