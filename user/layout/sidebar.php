<?php
/**
 * 用户端公共侧边栏组件
 * 
 * 使用前需要定义以下变量：
 * - $siteName: 网站名称
 * - $siteLogo: 网站Logo
 * - $user: 用户信息数组
 * - $contactWechat: 客服微信
 * - $contactQrcode: 客服二维码
 * - $contactWorkTime: 工作时间
 * - $currentPage: 当前页面标识 ('dashboard', 'xiaohongshu', 'tempmail')
 * - $baseUrl: 基础URL路径 (如 '' 或 '../' 或 '../../')
 */

$currentPage = $currentPage ?? '';
$baseUrl = $baseUrl ?? '';
?>

<!-- 左侧侧边栏 -->
<aside id="sidebar" class="w-60 bg-white border-r border-gray-200 flex flex-col flex-shrink-0 z-30 hidden md:flex">
    <!-- Logo -->
    <div class="h-16 flex items-center px-6 border-b border-gray-100/50 flex-shrink-0 logo-wrap">
        <a href="<?php echo $baseUrl; ?>dashboard.php" class="flex items-center gap-3 font-bold text-xl text-gray-800 tracking-tight hover:opacity-80 transition-opacity">
            <?php if ($siteLogo): ?>
            <img src="<?php echo htmlspecialchars($siteLogo); ?>" alt="Logo" class="h-8 w-auto">
            <?php else: ?>
            <div class="bg-blue-600 text-white w-8 h-8 rounded-lg flex items-center justify-center text-sm shadow-blue-200 shadow-md flex-shrink-0">
                <i class="fa-solid fa-cube"></i>
            </div>
            <?php endif; ?>
            <span class="logo-text"><?php echo htmlspecialchars($siteName); ?></span>
        </a>
    </div>

    <!-- 菜单区域 -->
    <div class="flex-1 overflow-y-auto no-scrollbar py-4">
        <a href="<?php echo $baseUrl; ?>dashboard.php" onclick="beforeNavigation()" class="sidebar-link <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?> flex items-center gap-3 px-4 py-3 text-gray-700">
            <div class="w-5 flex justify-center"><i class="fa-solid fa-gauge-high"></i></div>
            <span class="sidebar-text">仪表盘</span>
        </a>
        
        <div class="mt-4">
            <div class="menu-title px-6 mb-2 text-xs font-bold text-gray-400 uppercase tracking-wider sidebar-text">应用</div>
            <a href="<?php echo $baseUrl; ?>app/xiaohongshu/works.php" onclick="beforeNavigation()" class="sidebar-link <?php echo $currentPage === 'xiaohongshu' ? 'active' : ''; ?> flex items-center gap-3 px-4 py-3 text-gray-700">
                <div class="w-5 flex justify-center"><i class="fa-brands fa-redhat text-red-500"></i></div>
                <span class="sidebar-text">小红书</span>
            </a>
            <a href="<?php echo $baseUrl; ?>app/linshiyouxiang/tempmail.php" onclick="beforeNavigation()" class="sidebar-link <?php echo $currentPage === 'tempmail' ? 'active' : ''; ?> flex items-center gap-3 px-4 py-3 text-gray-700">
                <div class="w-5 flex justify-center"><i class="fa-regular fa-envelope text-blue-500"></i></div>
                <span class="sidebar-text">临时邮箱</span>
            </a>
        </div>
    </div>

    <!-- 折叠按钮 -->
    <div class="px-4 py-2 border-t border-gray-100">
        <button onclick="toggleSidebar()" class="collapse-btn w-full flex items-center justify-center gap-2 px-3 py-2 text-gray-400 hover:text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
            <i class="fa-solid fa-chevron-left text-xs"></i>
            <span class="collapse-btn-text text-xs">收起菜单</span>
        </button>
    </div>

    <!-- 联系客服卡片 -->
    <div class="px-4 pb-2 contact-card-wrap">
        <div onclick="openContactModal()" class="contact-card bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-100 rounded-xl p-4 cursor-pointer">
            <div class="flex items-center gap-3">
                <div class="contact-icon w-10 h-10 bg-white rounded-lg flex items-center justify-center shadow-sm flex-shrink-0">
                    <i class="fa-solid fa-headset text-blue-500 text-lg"></i>
                </div>
                <div class="contact-card-text flex-1 min-w-0">
                    <div class="font-semibold text-gray-800 text-sm">有疑问?</div>
                    <div class="text-xs text-blue-600 mt-0.5">联系客服 →</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 底部用户信息 -->
    <div class="p-4 border-t border-gray-100 flex-shrink-0">
        <div class="user-info flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 transition-colors">
            <img src="<?php echo $user['avatar'] ?: 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . urlencode($user['username']); ?>" 
                 class="user-avatar w-9 h-9 rounded-full bg-gray-200 border border-white shadow-sm flex-shrink-0">
            <div class="user-info-text flex-1 min-w-0">
                <div class="font-bold text-gray-800 truncate"><?php echo htmlspecialchars($user['nickname'] ?: $user['username']); ?></div>
                <div class="text-xs text-gray-400 truncate"><?php echo htmlspecialchars($user['email'] ?: '普通用户'); ?></div>
            </div>
            <button onclick="logout()" class="logout-btn text-gray-400 hover:text-red-500 transition-colors" title="退出登录">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </button>
        </div>
    </div>
</aside>

<!-- 联系客服模态框 -->
<div id="contact-modal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="closeContactModal()"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-sm">
        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden mx-4">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-headset text-gray-600"></i>
                    <span class="font-semibold text-gray-800">联系客服</span>
                </div>
                <button onclick="closeContactModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <div class="p-6">
                <?php if ($contactQrcode): ?>
                <div class="border-2 border-gray-200 rounded-xl p-4 text-center">
                    <div class="text-gray-800 font-medium mb-3">微信扫一扫</div>
                    <div class="bg-gray-50 rounded-lg p-3 inline-block">
                        <img src="<?php echo htmlspecialchars($contactQrcode); ?>" alt="微信二维码" class="w-44 h-44 mx-auto rounded">
                    </div>
                </div>
                <?php elseif ($contactWechat): ?>
                <div class="border-2 border-gray-200 rounded-xl p-6 text-center">
                    <div class="text-gray-800 font-medium mb-3">添加客服微信</div>
                    <div class="bg-green-50 text-green-600 font-bold text-xl py-3 px-6 rounded-lg inline-block">
                        <?php echo htmlspecialchars($contactWechat); ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="text-center text-gray-400 py-8">
                    <i class="fa-solid fa-circle-exclamation text-3xl mb-2"></i>
                    <p>暂未配置客服信息</p>
                </div>
                <?php endif; ?>
            </div>
            <div class="bg-gray-50 px-6 py-3 text-center">
                <div class="text-gray-500 text-sm">
                    <i class="fa-regular fa-clock mr-1"></i>
                    工作时间: <?php echo htmlspecialchars($contactWorkTime); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 移动端侧边栏遮罩 -->
<div id="mobile-overlay" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden" onclick="closeMobileMenu()"></div>

<!-- 移动端侧边栏 -->
<aside id="mobile-sidebar" class="fixed left-0 top-0 h-full w-60 bg-white border-r border-gray-200 flex flex-col z-50 transform -translate-x-full transition-transform md:hidden">
    <div class="h-16 flex items-center justify-between px-6 border-b border-gray-100/50">
        <div class="flex items-center gap-3">
            <?php if ($siteLogo): ?>
            <img src="<?php echo htmlspecialchars($siteLogo); ?>" alt="Logo" class="h-8 w-auto">
            <?php else: ?>
            <div class="bg-blue-600 text-white w-8 h-8 rounded-lg flex items-center justify-center text-sm">
                <i class="fa-solid fa-cube"></i>
            </div>
            <?php endif; ?>
            <span class="font-bold text-xl text-gray-800"><?php echo htmlspecialchars($siteName); ?></span>
        </div>
        <button onclick="closeMobileMenu()" class="text-gray-400 hover:text-gray-600">
            <i class="fa-solid fa-xmark text-xl"></i>
        </button>
    </div>
    <div class="flex-1 overflow-y-auto no-scrollbar py-4">
        <a href="<?php echo $baseUrl; ?>dashboard.php" onclick="beforeNavigation()" class="sidebar-link <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?> flex items-center gap-3 px-4 py-3 text-gray-700">
            <div class="w-5 flex justify-center"><i class="fa-solid fa-gauge-high"></i></div>
            <span>仪表盘</span>
        </a>
        <div class="mt-4">
            <div class="px-6 mb-2 text-xs font-bold text-gray-400 uppercase tracking-wider">应用</div>
            <a href="<?php echo $baseUrl; ?>app/xiaohongshu/works.php" onclick="beforeNavigation()" class="sidebar-link <?php echo $currentPage === 'xiaohongshu' ? 'active' : ''; ?> flex items-center gap-3 px-4 py-3 text-gray-700">
                <div class="w-5 flex justify-center"><i class="fa-brands fa-redhat text-red-500"></i></div>
                <span>小红书</span>
            </a>
            <a href="<?php echo $baseUrl; ?>app/linshiyouxiang/tempmail.php" onclick="beforeNavigation()" class="sidebar-link <?php echo $currentPage === 'tempmail' ? 'active' : ''; ?> flex items-center gap-3 px-4 py-3 text-gray-700">
                <div class="w-5 flex justify-center"><i class="fa-regular fa-envelope text-blue-500"></i></div>
                <span>临时邮箱</span>
            </a>
        </div>
    </div>
</aside>

<script>
// 页面切换前取消图片加载和停止自动刷新
function beforeNavigation() {
    // 取消图片懒加载
    if (window.LazyLoad) {
        window.LazyLoad.beforeLeave();
    }
    // 停止临时邮箱自动刷新
    if (typeof stopAutoRefresh === 'function') {
        stopAutoRefresh();
    }
}

// 侧边栏折叠
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('collapsed');
    localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
}

// 恢复侧边栏状态 - 使用多种方式确保执行
(function restoreSidebarState() {
    const sidebar = document.getElementById('sidebar');
    if (sidebar && localStorage.getItem('sidebarCollapsed') === 'true') {
        sidebar.classList.add('collapsed');
    }
})();

// 备用：DOMContentLoaded 时再次检查
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    if (sidebar && localStorage.getItem('sidebarCollapsed') === 'true') {
        sidebar.classList.add('collapsed');
    }
});

// 移动端菜单
function openMobileMenu() {
    document.getElementById('mobile-sidebar').classList.remove('-translate-x-full');
    document.getElementById('mobile-overlay').classList.remove('hidden');
}

function closeMobileMenu() {
    document.getElementById('mobile-sidebar').classList.add('-translate-x-full');
    document.getElementById('mobile-overlay').classList.add('hidden');
}

// 联系客服模态框
function openContactModal() {
    document.getElementById('contact-modal').classList.remove('hidden');
}

function closeContactModal() {
    document.getElementById('contact-modal').classList.add('hidden');
}

// 退出登录
async function logout() {
    try {
        await fetch('<?php echo $baseUrl; ?>api/auth.php?a=logout');
        window.location.href = '<?php echo $baseUrl; ?>login.php';
    } catch (e) {
        window.location.href = '<?php echo $baseUrl; ?>login.php';
    }
}

// 移动端菜单按钮事件 - 确保在 DOM 加载完成后绑定
document.addEventListener('DOMContentLoaded', function() {
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', openMobileMenu);
    }
});
</script>
