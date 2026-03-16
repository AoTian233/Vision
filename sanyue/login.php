<?php
/**
 * 登录页面
 */
session_start();
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once 'common/functions.php';
require_once 'config.php';

// 初始化设置常量
define_settings_constants();

// 已登录则跳转
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: /sanyue/dashboard.php');
    exit;
}
?>
<!doctype html>
<html lang="zh-CN" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>登录 - <?php echo ADMIN_TITLE; ?></title>
    <link rel="stylesheet" id="css-main" href="/sanyue/assets/css/oneui.min.css">
    <script src="/sanyue/assets/js/setTheme.js"></script>
</head>
<body>
    <div id="page-container">
        <div class="bg-image" style="background-image: url(''); background-size: cover; background-position: center;">
            <div class="row g-0" style="min-height: 100vh;">
                <!-- 左侧 -->
                <div class="hero-static col-lg-4 d-none d-lg-flex flex-column justify-content-center" style="background: rgba(0, 0, 0, 0.3); backdrop-filter: blur(5px);">
                    <div class="p-4 p-xl-5 flex-grow-1 d-flex align-items-center">
                        <div class="w-100">
                            <h1 class="fw-bold fs-1 text-white mb-3"><?php echo ADMIN_TITLE; ?></h1>
                            <p class="text-white-75 fs-5 me-xl-8">欢迎来到后台管理系统，登录后即可开始管理您的项目和内容。</p>
                        </div>
                    </div>
                    <div class="p-4 p-xl-5 d-xl-flex justify-content-between align-items-center fs-sm">
                        <p class="fw-medium text-white-50 mb-0"><strong>游客系统 v1.0</strong> &copy; <?php echo date('Y'); ?></p>
                    </div>
                </div>

                <!-- 右侧 -->
                <div class="hero-static col-lg-8 d-flex flex-column align-items-center" style="background-color: #1e2530;">
                    <div class="p-3 w-100 d-lg-none text-center">
                        <a class="link-fx fw-semibold fs-3 text-white" href="/sanyue/dashboard.php"><?php echo ADMIN_TITLE; ?></a>
                    </div>
                    <div class="p-4 w-100 flex-grow-1 d-flex align-items-center">
                        <div class="w-100">
                            <div class="text-center mb-5">
                                <p class="mb-3"><i class="fa fa-2x fa-circle-notch text-primary"></i></p>
                                <h1 class="fw-bold mb-2 text-white">欢迎回来</h1>
                                <p class="fw-medium text-white-50">请登录您的账号</p>
                            </div>

                            <div class="row g-0 justify-content-center mb-4" id="error-container" style="display: none;">
                                <div class="col-sm-8 col-xl-4">
                                    <div class="alert alert-danger alert-dismissible" role="alert">
                                        <p class="mb-0" id="error-message"></p>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-0 justify-content-center">
                                <div class="col-sm-8 col-xl-4">
                                    <form id="login-form">
                                        <div class="mb-4">
                                            <input type="text" class="form-control form-control-lg form-control-alt py-3" 
                                                   id="username" name="username" placeholder="用户名" required 
                                                   style="background-color: #2a3142; border-color: #3a4254; color: #fff;">
                                        </div>
                                        <div class="mb-4">
                                            <input type="password" class="form-control form-control-lg form-control-alt py-3" 
                                                   id="password" name="password" placeholder="密码" required
                                                   style="background-color: #2a3142; border-color: #3a4254; color: #fff;">
                                        </div>
                                        <div class="mb-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" value="1" id="remember" name="remember">
                                                <label class="form-check-label text-white-50" for="remember">记住我</label>
                                            </div>
                                        </div>
                                        <div class="text-center">
                                            <button type="submit" class="btn btn-lg btn-primary px-5" id="login-btn">
                                                <i class="fa fa-fw fa-sign-in-alt me-1 opacity-50"></i> 登录
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="px-4 py-3 w-100 d-lg-none d-flex flex-column flex-sm-row justify-content-between fs-sm text-center text-sm-start">
                        <p class="fw-medium text-white-50 py-2 mb-0"><strong><?php echo ADMIN_TITLE; ?></strong> &copy; <?php echo date('Y'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="/sanyue/assets/js/oneui.app.min.js"></script>
    <script>
    (function() {
        var form = document.getElementById('login-form');
        var submitBtn = document.getElementById('login-btn');
        var errorContainer = document.getElementById('error-container');
        var errorMessage = document.getElementById('error-message');
        var originalBtnText = submitBtn.innerHTML;
        
        function showError(msg) { errorMessage.textContent = msg; errorContainer.style.display = 'block'; }
        function hideError() { errorContainer.style.display = 'none'; }
        function resetButton() { submitBtn.disabled = false; submitBtn.innerHTML = originalBtnText; }
        
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            if (submitBtn.disabled) return false;
            hideError();
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> 登录中...';
            
            fetch('/sanyue/api/auth.php?a=login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    username: document.getElementById('username').value,
                    password: document.getElementById('password').value,
                    remember: document.getElementById('remember').checked
                })
            })
            .then(function(r) { 
                if (!r.ok) {
                    throw new Error('HTTP ' + r.status);
                }
                return r.text(); 
            })
            .then(function(text) {
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('JSON parse error:', text);
                    throw new Error('响应格式错误');
                }
            })
            .then(function(data) {
                if (data.success) {
                    submitBtn.innerHTML = '<i class="fa fa-check me-1"></i> 登录成功';
                    window.location.href = data.data.redirect || '/sanyue/dashboard.php';
                } else {
                    showError(data.message);
                    resetButton();
                }
            })
            .catch(function(err) { 
                console.error('Login error:', err);
                showError('网络错误，请重试'); 
                resetButton(); 
            });
        });
    })();
    </script>
</body>
</html>
