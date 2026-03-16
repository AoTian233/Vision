<?php
/**
 * 用户注册页面
 */
session_start();
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../sanyue/config.php';

// 如果已登录，跳转到首页
if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

// 获取网站设置
$siteName = Settings::get('basic.site_name', '用户中心');
$registerEnabled = Settings::get('user.register_enabled', '1');
$registerVerify = Settings::get('user.register_verify', 'none');
$registerInviteOnly = Settings::get('user.register_invite_only', '0');

// 是否需要邮箱
$needEmail = ($registerVerify === 'email');
// 是否需要邀请码（兼容布尔值和字符串）
$needInviteCode = ($registerInviteOnly === true || $registerInviteOnly === '1' || $registerInviteOnly === 1);
// 背景图片
$bgImage = Settings::get('login.register_bg_image', '');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户注册 - <?php echo htmlspecialchars($siteName); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+SC:wght@400;500;700&display=swap');
        body { font-family: 'Inter', 'Noto Sans SC', -apple-system, BlinkMacSystemFont, sans-serif; }
    </style>
</head>
<body class="h-screen overflow-hidden bg-white flex">

    <!-- 左侧：背景图片 -->
    <div class="hidden lg:block lg:w-5/12 relative">
        <img src="<?php echo htmlspecialchars($bgImage); ?>" 
             alt="背景" 
             class="absolute inset-0 w-full h-full object-cover">
    </div>

    <!-- 右侧：注册表单 -->
    <div class="w-full lg:w-7/12 flex items-center justify-center p-6 md:p-12 bg-white overflow-y-auto">
        <div class="w-full max-w-md space-y-8">
            
            <!-- 标题 -->
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-900 tracking-tight">用户注册</h1>
                <p class="mt-2 text-sm text-gray-500">创建您的账号，开始使用</p>
            </div>

            <?php if ($registerEnabled != '1'): ?>
            <div class="rounded-xl p-4 text-sm bg-yellow-50 text-yellow-600">
                <i class="fa-solid fa-triangle-exclamation mr-2"></i>系统暂未开放注册
            </div>
            <?php else: ?>

            <!-- 提示消息 -->
            <div id="alert-box" class="hidden rounded-xl p-4 text-sm"></div>

            <!-- 表单 -->
            <form id="register-form" class="space-y-5">
                
                <!-- 用户名 -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">用户名</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <i class="fa-regular fa-user"></i>
                        </div>
                        <input type="text" name="username" id="username" required
                               class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" 
                               placeholder="请输入用户名">
                    </div>
                </div>

                <?php if ($needEmail): ?>
                <!-- 邮箱 -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">邮箱</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <i class="fa-regular fa-envelope"></i>
                        </div>
                        <input type="email" name="email" id="email" required
                               class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" 
                               placeholder="请输入邮箱">
                    </div>
                </div>
                <?php endif; ?>

                <!-- 密码 -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">密码</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <i class="fa-solid fa-lock"></i>
                        </div>
                        <input type="password" name="password" id="password" required
                               class="block w-full pl-10 pr-10 py-2.5 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" 
                               placeholder="请输入密码（至少6位）">
                        <button type="button" onclick="togglePassword('password', 'eye-icon-1')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer focus:outline-none">
                            <i class="fa-regular fa-eye" id="eye-icon-1"></i>
                        </button>
                    </div>
                </div>

                <!-- 确认密码 -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">确认密码</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <i class="fa-solid fa-lock"></i>
                        </div>
                        <input type="password" name="password_confirm" id="password_confirm" required
                               class="block w-full pl-10 pr-10 py-2.5 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" 
                               placeholder="请再次输入密码">
                        <button type="button" onclick="togglePassword('password_confirm', 'eye-icon-2')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer focus:outline-none">
                            <i class="fa-regular fa-eye" id="eye-icon-2"></i>
                        </button>
                    </div>
                </div>

                <?php if ($needInviteCode): ?>
                <!-- 邀请码 -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">邀请码</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <i class="fa-solid fa-ticket"></i>
                        </div>
                        <input type="text" name="invite_code" id="invite_code" required
                               class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" 
                               placeholder="请输入邀请码">
                    </div>
                </div>
                <?php endif; ?>

                <!-- 注册按钮 -->
                <button type="submit" id="submit-btn" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all active:scale-[0.98]">
                    立即注册
                </button>

                <!-- 登录引导 -->
                <p class="text-center text-sm text-gray-500">
                    已有账号？ 
                    <a href="login.php" class="font-bold text-blue-600 hover:text-blue-500 transition-colors">立即登录</a>
                </p>
            </form>
            <?php endif; ?>

            <!-- 版权 -->
            <p class="text-center text-xs text-gray-400 pt-4">
                &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($siteName); ?>. All rights reserved.
            </p>
        </div>
    </div>

    <script>
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        function showAlert(message, type = 'error') {
            const box = document.getElementById('alert-box');
            box.className = 'rounded-xl p-4 text-sm ' + (type === 'error' ? 'bg-red-50 text-red-600' : 'bg-green-50 text-green-600');
            box.textContent = message;
            box.classList.remove('hidden');
        }

        document.getElementById('register-form')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const password = document.getElementById('password').value;
            const passwordConfirm = document.getElementById('password_confirm').value;
            
            if (password !== passwordConfirm) {
                showAlert('两次输入的密码不一致');
                return;
            }
            
            const btn = document.getElementById('submit-btn');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>注册中...';
            
            try {
                const formData = {
                    username: document.getElementById('username').value,
                    password: password,
                    email: document.getElementById('email')?.value || '',
                    invite_code: document.getElementById('invite_code')?.value || ''
                };
                
                const response = await fetch('api/auth.php?a=register', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showAlert('注册成功，即将跳转登录...', 'success');
                    setTimeout(() => window.location.href = 'login.php', 1500);
                } else {
                    showAlert(data.message || '注册失败');
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            } catch (error) {
                showAlert('网络错误，请重试');
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        });
    </script>
</body>
</html>
