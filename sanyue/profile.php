<?php
/**
 * 个人资料设置
 */
require_once 'common/init.php';
require_login();

$db = new Database();
$admin = $db->fetchOne("SELECT * FROM admins WHERE id = ?", [$_SESSION['admin_id']]);

include 'layout/header.php';
?>

<!-- Hero -->
<div class="content">
    <div class="d-flex flex-column flex-md-row justify-content-md-between align-items-md-center py-2 text-center text-md-start">
        <div class="flex-grow-1 mb-1 mb-md-0">
            <h1 class="h3 fw-bold mb-2">个人资料</h1>
            <h2 class="h6 fw-medium text-muted mb-0">管理您的账号信息</h2>
        </div>
    </div>
</div>

<!-- Page Content -->
<div class="content">
    <!-- 提示消息 -->
    <div id="alert-container"></div>

    <div class="row">
        <!-- 头像设置 -->
        <div class="col-lg-4">
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title">头像设置</h3>
                </div>
                <div class="block-content block-content-full text-center">
                    <div class="mb-4">
                        <img id="avatar-preview" class="img-avatar img-avatar128" 
                             src="<?php echo $admin['avatar'] ?? '/sanyue/assets/media/avatars/avatar10.jpg'; ?>" alt="头像">
                    </div>
                    <div class="mb-4">
                        <input type="text" class="form-control" id="avatar-url" 
                               placeholder="输入头像URL地址" 
                               value="<?php echo htmlspecialchars($admin['avatar'] ?? ''); ?>">
                    </div>
                    <button type="button" class="btn btn-alt-primary" onclick="updateAvatar()">
                        <i class="fa fa-save me-1"></i> 保存头像
                    </button>
                </div>
            </div>
        </div>

        <!-- 账号设置 -->
        <div class="col-lg-8">
            <!-- 修改用户名 -->
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title">修改用户名</h3>
                </div>
                <div class="block-content block-content-full">
                    <form id="username-form" onsubmit="updateUsername(event)">
                        <div class="row mb-4">
                            <div class="col-12">
                                <label class="form-label">当前用户名</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($admin['username']); ?>" disabled>
                            </div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-12">
                                <label class="form-label">新用户名</label>
                                <input type="text" class="form-control" id="new-username" name="new_username" 
                                       placeholder="输入新用户名" required minlength="3" maxlength="20">
                            </div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-12">
                                <label class="form-label">确认密码</label>
                                <input type="password" class="form-control" id="username-password" name="password" 
                                       placeholder="输入当前密码确认身份" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-alt-primary">
                                    <i class="fa fa-save me-1"></i> 修改用户名
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- 修改密码 -->
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title">修改密码</h3>
                </div>
                <div class="block-content block-content-full">
                    <form id="password-form" onsubmit="updatePassword(event)">
                        <div class="row mb-4">
                            <div class="col-12">
                                <label class="form-label">当前密码</label>
                                <input type="password" class="form-control" id="current-password" name="current_password" 
                                       placeholder="输入当前密码" required>
                            </div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-12">
                                <label class="form-label">新密码</label>
                                <input type="password" class="form-control" id="new-password" name="new_password" 
                                       placeholder="输入新密码" required minlength="6">
                            </div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-12">
                                <label class="form-label">确认新密码</label>
                                <input type="password" class="form-control" id="confirm-password" name="confirm_password" 
                                       placeholder="再次输入新密码" required minlength="6">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-alt-primary">
                                    <i class="fa fa-save me-1"></i> 修改密码
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// 头像URL预览
document.getElementById('avatar-url').addEventListener('input', function() {
    var url = this.value.trim();
    if (url) {
        document.getElementById('avatar-preview').src = url;
    }
});

// 显示提示
function showAlert(type, message) {
    var alertHtml = '<div class="alert alert-' + type + ' alert-dismissible" role="alert">' +
        '<p class="mb-0">' + message + '</p>' +
        '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    document.getElementById('alert-container').innerHTML = alertHtml;
    window.scrollTo(0, 0);
}

// 更新头像
function updateAvatar() {
    var url = document.getElementById('avatar-url').value.trim();
    if (!url) {
        showAlert('warning', '请输入头像URL地址');
        return;
    }
    
    fetch('/sanyue/api/profile.php?a=avatar', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ avatar: url })
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            showAlert('success', data.message);
            // 更新页面上的头像
            document.querySelectorAll('.img-avatar').forEach(function(img) {
                if (img.id !== 'avatar-preview') img.src = url;
            });
        } else {
            showAlert('danger', data.message);
        }
    })
    .catch(function() { showAlert('danger', '网络错误，请重试'); });
}

// 更新用户名
function updateUsername(e) {
    e.preventDefault();
    var username = document.getElementById('new-username').value.trim();
    var password = document.getElementById('username-password').value;
    
    fetch('/sanyue/api/profile.php?a=username', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ username: username, password: password })
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            showAlert('success', data.message + '，页面即将刷新...');
            setTimeout(function() { location.reload(); }, 1500);
        } else {
            showAlert('danger', data.message);
        }
    })
    .catch(function() { showAlert('danger', '网络错误，请重试'); });
}

// 更新密码
function updatePassword(e) {
    e.preventDefault();
    var currentPwd = document.getElementById('current-password').value;
    var newPwd = document.getElementById('new-password').value;
    var confirmPwd = document.getElementById('confirm-password').value;
    
    if (newPwd !== confirmPwd) {
        showAlert('warning', '两次输入的新密码不一致');
        return;
    }
    
    fetch('/sanyue/api/profile.php?a=password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ current_password: currentPwd, new_password: newPwd })
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            showAlert('success', data.message);
            document.getElementById('password-form').reset();
        } else {
            showAlert('danger', data.message);
        }
    })
    .catch(function() { showAlert('danger', '网络错误，请重试'); });
}
</script>

<?php include 'layout/footer.php'; ?>
