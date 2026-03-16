<?php
/**
 * 找回密码页面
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
$bgImage = Settings::get('login.forgot_bg_image', '');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>找回密码 - <?php echo htmlspecialchars($siteName); ?></title>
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

    <!-- 右侧：找回密码表单 -->
    <div class="w-full lg:w-7/12 flex items-center justify-center p-6 md:p-12 bg-white overflow-y-auto">
        <div class="w-full max-w-md space-y-8">
            
            <!-- 标题 -->
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-900 tracking-tight">找回密码</h1>
                <p class="mt-2 text-sm text-gray-500">输入您的邮箱，我们将发送验证码</p>
            </div>

            <!-- 提示消息 -->
            <div id="alert-box" class="hidden rounded-xl p-4 text-sm"></div>

            <!-- 步骤1：发送验证码 -->
            <form id="step1-form" class="space-y-5">
                
                <!-- 邮箱 -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">邮箱</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <i class="fa-regular fa-envelope"></i>
                        </div>
                        <input type="email" name="email" id="email" required
                               class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" 
                               placeholder="请输入注册邮箱">
                    </div>
                </div>

                <!-- 发送验证码按钮 -->
                <button type="submit" id="send-btn" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all active:scale-[0.98]">
                    发送验证码
                </button>
            </form>

            <!-- 步骤2：重置密码 -->
            <form id="step2-form" class="space-y-5 hidden">
                
                <!-- 验证码 -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">验证码</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <input type="text" name="code" id="code" required maxlength="6"
                               class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" 
                               placeholder="请输入6位验证码">
                    </div>
                </div>

                <!-- 新密码 -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">新密码</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <i class="fa-solid fa-lock"></i>
                        </div>
                        <input type="password" name="password" id="password" required
                               class="block w-full pl-10 pr-10 py-2.5 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" 
                               placeholder="请输入新密码（至少6位）">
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
                               placeholder="请再次输入新密码">
                        <button type="button" onclick="togglePassword('password_confirm', 'eye-icon-2')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer focus:outline-none">
                            <i class="fa-regular fa-eye" id="eye-icon-2"></i>
                        </button>
                    </div>
                </div>

                <!-- 重置密码按钮 -->
                <button type="submit" id="reset-btn" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all active:scale-[0.98]">
                    重置密码
                </button>

                <!-- 重新发送 -->
                <p class="text-center text-sm text-gray-500">
                    没收到验证码？ 
                    <button type="button" id="resend-btn" onclick="resendCode()" class="font-bold text-blue-600 hover:text-blue-500 transition-colors">重新发送</button>
                </p>
            </form>

            <!-- 返回登录 -->
            <p class="text-center text-sm text-gray-500">
                <a href="login.php" class="font-bold text-blue-600 hover:text-blue-500 transition-colors">
                    <i class="fa-solid fa-arrow-left mr-1"></i>返回登录
                </a>
            </p>

            <!-- 版权 -->
            <p class="text-center text-xs text-gray-400 pt-4">
                &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($siteName); ?>. All rights reserved.
            </p>
        </div>
    </div>

    <script>
        let userEmail = '';
        let countdown = 0;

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

        function startCountdown() {
            countdown = 60;
            const btn = document.getElementById('resend-btn');
            const timer = setInterval(() => {
                if (countdown <= 0) {
                    clearInterval(timer);
                    btn.textContent = '重新发送';
                    btn.disabled = false;
                } else {
                    btn.textContent = countdown + '秒后重试';
                    btn.disabled = true;
                    countdown--;
                }
            }, 1000);
        }

        // 步骤1：发送验证码
        document.getElementById('step1-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const btn = document.getElementById('send-btn');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>发送中...';
            
            userEmail = document.getElementById('email').value;
            
            try {
                const response = await fetch('api/auth.php?a=send_reset_code', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ email: userEmail })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showAlert('验证码已发送到您的邮箱', 'success');
                    document.getElementById('step1-form').classList.add('hidden');
                    document.getElementById('step2-form').classList.remove('hidden');
                    startCountdown();
                } else {
                    showAlert(data.message || '发送失败');
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            } catch (error) {
                showAlert('网络错误，请重试');
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        });

        // 重新发送验证码
        async function resendCode() {
            if (countdown > 0) return;
            
            const btn = document.getElementById('resend-btn');
            btn.textContent = '发送中...';
            btn.disabled = true;
            
            try {
                const response = await fetch('api/auth.php?a=send_reset_code', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ email: userEmail })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showAlert('验证码已重新发送', 'success');
                    startCountdown();
                } else {
                    showAlert(data.message || '发送失败');
                    btn.textContent = '重新发送';
                    btn.disabled = false;
                }
            } catch (error) {
                showAlert('网络错误，请重试');
                btn.textContent = '重新发送';
                btn.disabled = false;
            }
        }

        // 步骤2：重置密码
        document.getElementById('step2-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const password = document.getElementById('password').value;
            const passwordConfirm = document.getElementById('password_confirm').value;
            
            if (password !== passwordConfirm) {
                showAlert('两次输入的密码不一致');
                return;
            }
            
            const btn = document.getElementById('reset-btn');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>重置中...';
            
            try {
                const response = await fetch('api/auth.php?a=reset_password', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        email: userEmail,
                        code: document.getElementById('code').value,
                        password: password
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showAlert('密码重置成功，即将跳转登录...', 'success');
                    setTimeout(() => window.location.href = 'login.php', 1500);
                } else {
                    showAlert(data.message || '重置失败');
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
