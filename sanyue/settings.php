<?php
/**
 * 系统设置
 */
require_once 'common/init.php';
require_login();

$db = new Database();

// 获取所有设置分组和数据
$settingsData = $db->fetchAll("SELECT * FROM settings ORDER BY `group`, sort ASC");

// 按分组整理
$groups = [];
foreach ($settingsData as $item) {
    $groups[$item['group']][] = $item;
}

// 分组配置
$groupConfig = [
    'basic' => ['title' => '基础设置', 'icon' => 'fa-cog'],
    'user' => ['title' => '用户设置', 'icon' => 'fa-users'],
    'login' => ['title' => '登录设置', 'icon' => 'fa-sign-in-alt'],
    'upload' => ['title' => '上传设置', 'icon' => 'fa-cloud-upload-alt'],
    'email' => ['title' => '邮件设置', 'icon' => 'fa-envelope'],
    'security' => ['title' => '安全设置', 'icon' => 'fa-shield-alt'],
];

// 当前激活的tab
$activeTab = $_GET['tab'] ?? 'basic';
if (!isset($groupConfig[$activeTab])) {
    $activeTab = 'basic';
}

include 'layout/header.php';
?>

<!-- Hero -->
<div class="content">
    <div class="d-flex flex-column flex-md-row justify-content-md-between align-items-md-center py-2 text-center text-md-start">
        <div class="flex-grow-1 mb-1 mb-md-0">
            <h1 class="h3 fw-bold mb-2">系统设置</h1>
            <h2 class="h6 fw-medium text-muted mb-0">管理系统配置参数</h2>
        </div>
    </div>
</div>

<!-- Page Content -->
<div class="content">
    <div class="block block-rounded">
        <!-- 顶部Tab导航 -->
        <div class="block-header block-header-default">
            <ul class="nav nav-tabs nav-tabs-block" role="tablist">
                <?php foreach ($groupConfig as $key => $config): ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $activeTab === $key ? 'active' : ''; ?>" 
                            id="tab-<?php echo $key; ?>-btn"
                            data-bs-toggle="tab" 
                            data-bs-target="#tab-<?php echo $key; ?>" 
                            type="button" 
                            role="tab">
                        <i class="fa <?php echo $config['icon']; ?> me-1 d-none d-sm-inline-block"></i>
                        <?php echo $config['title']; ?>
                    </button>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Tab内容区 -->
        <div class="block-content tab-content">
            <?php foreach ($groupConfig as $groupKey => $config): ?>
            <div class="tab-pane fade <?php echo $activeTab === $groupKey ? 'show active' : ''; ?>" 
                 id="tab-<?php echo $groupKey; ?>" 
                 role="tabpanel">
                
                <form class="settings-form" data-group="<?php echo $groupKey; ?>">
                    <?php if (isset($groups[$groupKey])): ?>
                        <div class="row">
                        <?php foreach ($groups[$groupKey] as $setting): ?>
                            <?php echo renderSettingField($setting); ?>
                        <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">暂无配置项</div>
                    <?php endif; ?>
                    
                    <div class="mt-4 mb-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save me-1"></i> 保存设置
                        </button>
                        <?php if ($groupKey === 'email'): ?>
                        <button type="button" class="btn btn-alt-info ms-2" onclick="testEmail()">
                            <i class="fa fa-paper-plane me-1"></i> 测试邮件
                        </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php
/**
 * 渲染设置字段
 */
function renderSettingField($setting) {
    $key = $setting['key'];
    $value = $setting['value'];
    $type = $setting['type'];
    $title = $setting['title'];
    $desc = $setting['description'];
    
    // 根据类型决定列宽
    $colClass = 'col-md-6';
    if (in_array($type, ['textarea', 'image'])) {
        $colClass = 'col-12';
    }
    
    $html = '<div class="' . $colClass . ' mb-4">';
    $html .= '<label class="form-label" for="setting_' . $key . '">' . htmlspecialchars($title) . '</label>';
    
    switch ($type) {
        case 'text':
        case 'number':
            $inputType = $type === 'number' ? 'number' : 'text';
            $step = $type === 'number' ? ' step="any"' : '';
            $html .= '<input type="' . $inputType . '" class="form-control" id="setting_' . $key . '" name="' . $key . '" value="' . htmlspecialchars($value) . '"' . $step . '>';
            break;
            
        case 'password':
            $html .= '<input type="password" class="form-control" id="setting_' . $key . '" name="' . $key . '" value="' . htmlspecialchars($value) . '" autocomplete="new-password">';
            break;
            
        case 'textarea':
            $html .= '<textarea class="form-control" id="setting_' . $key . '" name="' . $key . '" rows="3">' . htmlspecialchars($value) . '</textarea>';
            break;
            
        case 'boolean':
            $checked = in_array($value, ['1', 'true', 'yes', 'on'], true) ? 'checked' : '';
            $html .= '<div class="form-check form-switch mt-2">';
            $html .= '<input type="checkbox" class="form-check-input" id="setting_' . $key . '" name="' . $key . '" value="1" ' . $checked . '>';
            $html .= '<label class="form-check-label" for="setting_' . $key . '">启用</label>';
            $html .= '</div>';
            break;
            
        case 'select':
            $html .= '<select class="form-select" id="setting_' . $key . '" name="' . $key . '">';
            $presetOptions = getPresetOptions($key);
            foreach ($presetOptions as $optValue => $optLabel) {
                $selected = $value === $optValue ? 'selected' : '';
                $html .= '<option value="' . htmlspecialchars($optValue) . '" ' . $selected . '>' . htmlspecialchars($optLabel) . '</option>';
            }
            $html .= '</select>';
            break;
            
        case 'image':
            $html .= '<div class="row g-3 align-items-end">';
            $html .= '<div class="col">';
            $html .= '<div class="input-group">';
            $html .= '<input type="text" class="form-control" id="setting_' . $key . '" name="' . $key . '" value="' . htmlspecialchars($value) . '" placeholder="输入图片URL或点击上传">';
            $html .= '<label class="btn btn-alt-primary" for="upload_' . $key . '"><i class="fa fa-upload"></i></label>';
            $html .= '<input type="file" id="upload_' . $key . '" class="d-none" accept="image/*" onchange="uploadImage(this, \'' . $key . '\')">';
            $html .= '</div>';
            $html .= '</div>';
            $html .= '<div class="col-auto">';
            $html .= '<div class="image-preview" id="preview_' . $key . '" style="width:80px;height:50px;border:1px dashed #ccc;border-radius:4px;display:flex;align-items:center;justify-content:center;overflow:hidden;background:#f8f9fa;">';
            if ($value) {
                $html .= '<img src="' . htmlspecialchars($value) . '" style="max-width:100%;max-height:100%;" onerror="this.parentElement.innerHTML=\'<i class=\\\'fa fa-image text-muted\\\'></i>\'">';
            } else {
                $html .= '<i class="fa fa-image text-muted"></i>';
            }
            $html .= '</div>';
            $html .= '</div>';
            $html .= '</div>';
            break;
            
        default:
            $html .= '<input type="text" class="form-control" id="setting_' . $key . '" name="' . $key . '" value="' . htmlspecialchars($value) . '">';
    }
    
    if ($desc) {
        $html .= '<div class="form-text text-muted">' . htmlspecialchars($desc) . '</div>';
    }
    
    $html .= '</div>';
    
    return $html;
}

/**
 * 获取预设选项
 */
function getPresetOptions($key) {
    $options = [
        'register_verify' => [
            'none' => '无需验证',
            'email' => '邮箱验证',
            'phone' => '手机验证',
        ],
        'smtp_secure' => [
            'none' => '无',
            'ssl' => 'SSL',
            'tls' => 'TLS',
        ],
    ];
    return $options[$key] ?? [];
}
?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 表单提交
    document.querySelectorAll('.settings-form').forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const group = this.dataset.group;
            const formData = new FormData(this);
            const data = {};
            
            formData.forEach((value, key) => {
                data[key] = value;
            });
            
            // 处理未选中的checkbox
            this.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                if (!cb.checked) {
                    data[cb.name] = '0';
                }
            });
            
            const btn = this.querySelector('button[type="submit"]');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> 保存中...';
            
            try {
                const res = await fetch('/sanyue/api/settings.php?a=save', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ group, data })
                });
                const result = await res.json();
                
                showToast(result.message, result.success ? 'success' : 'danger');
            } catch (e) {
                showToast('保存失败，请重试', 'danger');
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        });
    });
    
    // 更新URL中的tab参数
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', function() {
            const tab = this.dataset.bsTarget.replace('#tab-', '');
            history.replaceState(null, '', '?tab=' + tab);
        });
    });
});

// 图片上传
async function uploadImage(input, key) {
    const file = input.files[0];
    if (!file) return;
    
    // 验证文件类型
    if (!file.type.startsWith('image/')) {
        showToast('请选择图片文件', 'danger');
        return;
    }
    
    // 验证文件大小（最大2MB）
    if (file.size > 2 * 1024 * 1024) {
        showToast('图片大小不能超过2MB', 'danger');
        return;
    }
    
    const formData = new FormData();
    formData.append('file', file);
    formData.append('type', 'setting');
    
    const preview = document.getElementById('preview_' + key);
    preview.innerHTML = '<i class="fa fa-spinner fa-spin text-muted"></i>';
    
    try {
        const res = await fetch('/sanyue/api/upload.php', {
            method: 'POST',
            body: formData
        });
        const result = await res.json();
        
        if (result.success) {
            document.getElementById('setting_' + key).value = result.data.url;
            preview.innerHTML = '<img src="' + result.data.url + '" style="max-width:100%;max-height:100%;">';
            showToast('上传成功', 'success');
        } else {
            preview.innerHTML = '<i class="fa fa-image text-muted"></i>';
            showToast(result.message, 'danger');
        }
    } catch (e) {
        preview.innerHTML = '<i class="fa fa-image text-muted"></i>';
        showToast('上传失败', 'danger');
    }
    
    input.value = '';
}

function showToast(message, type = 'info') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `alert alert-${type} alert-dismissible fade show`;
    toast.style.cssText = 'min-width:250px;box-shadow:0 4px 12px rgba(0,0,0,0.15);';
    toast.innerHTML = `${message}<button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>`;
    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 150);
    }, 3000);
}

// 测试邮件
async function testEmail() {
    const email = prompt('请输入测试收件邮箱：');
    if (!email) return;
    
    // 简单验证邮箱格式
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showToast('请输入有效的邮箱地址', 'danger');
        return;
    }
    
    showToast('正在发送测试邮件...', 'info');
    
    try {
        const res = await fetch('/sanyue/api/settings.php?a=test_email', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email })
        });
        const result = await res.json();
        
        showToast(result.message, result.success ? 'success' : 'danger');
    } catch (e) {
        showToast('发送失败，请检查网络', 'danger');
    }
}
</script>

<?php include 'layout/footer.php'; ?>
