<?php
/**
 * 小红书配置
 */
require_once '../common/init.php';
require_login();

$db = new Database();

// 获取小红书配置
$configs = $db->fetchAll("SELECT * FROM xhs_config");

// 按分组整理
$groups = [];
foreach ($configs as $item) {
    $groups[$item['group']][$item['key']] = $item['value'];
}

// 当前激活的tab
$activeTab = $_GET['tab'] ?? 'price';

include '../layout/header.php';
?>

<!-- Hero -->
<div class="content">
    <div class="d-flex flex-column flex-md-row justify-content-md-between align-items-md-center py-2 text-center text-md-start">
        <div class="flex-grow-1 mb-1 mb-md-0">
            <h1 class="h3 fw-bold mb-2">小红书配置</h1>
            <h2 class="h6 fw-medium text-muted mb-0">配置小红书相关参数</h2>
        </div>
    </div>
</div>

<!-- Page Content -->
<div class="content">
    <div class="block block-rounded">
        <!-- 顶部Tab导航 -->
        <div class="block-header block-header-default">
            <ul class="nav nav-tabs nav-tabs-block" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $activeTab === 'price' ? 'active' : ''; ?>" 
                            data-bs-toggle="tab" 
                            data-bs-target="#tab-price" 
                            type="button" 
                            role="tab">
                        价格配置
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $activeTab === 'chat' ? 'active' : ''; ?>" 
                            data-bs-toggle="tab" 
                            data-bs-target="#tab-chat" 
                            type="button" 
                            role="tab">
                        AI问答配置
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $activeTab === 'image' ? 'active' : ''; ?>" 
                            data-bs-toggle="tab" 
                            data-bs-target="#tab-image" 
                            type="button" 
                            role="tab">
                        AI生图配置
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $activeTab === 'storage' ? 'active' : ''; ?>" 
                            data-bs-toggle="tab" 
                            data-bs-target="#tab-storage" 
                            type="button" 
                            role="tab">
                        存储管理
                    </button>
                </li>
            </ul>
        </div>

        <!-- Tab内容区 -->
        <div class="block-content tab-content">
            <!-- 价格配置 -->
            <div class="tab-pane fade <?php echo $activeTab === 'price' ? 'show active' : ''; ?>" id="tab-price" role="tabpanel">
                <form class="xhs-form" data-group="price">
                    <div class="mb-4">
                        <label class="form-label">问答调用价格</label>
                        <div class="input-group">
                            <input type="number" step="0.01" class="form-control" name="chat_price" 
                                   value="<?php echo htmlspecialchars($groups['price']['chat_price'] ?? '0.1'); ?>">
                            <span class="input-group-text">元/次</span>
                        </div>
                        <div class="form-text text-muted">每次AI问答调用需要支付的价格</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">生图调用价格</label>
                        <div class="input-group">
                            <input type="number" step="0.01" class="form-control" name="image_price" 
                                   value="<?php echo htmlspecialchars($groups['price']['image_price'] ?? '0.5'); ?>">
                            <span class="input-group-text">元/次</span>
                        </div>
                        <div class="form-text text-muted">每次AI生图调用需要支付的价格</div>
                    </div>
                    
                    <div class="mb-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-check me-1"></i> 保存价格配置
                        </button>
                    </div>
                </form>
            </div>

            <!-- AI问答配置 -->
            <div class="tab-pane fade <?php echo $activeTab === 'chat' ? 'show active' : ''; ?>" id="tab-chat" role="tabpanel">
                <form class="xhs-form" data-group="chat">
                    <div class="mb-4">
                        <label class="form-label">API Key</label>
                        <input type="text" class="form-control" name="api_key" 
                               value="<?php echo htmlspecialchars($groups['chat']['api_key'] ?? ''); ?>">
                        <div class="form-text text-muted">AI问答服务的API密钥</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">API地址</label>
                        <input type="text" class="form-control" name="api_url" 
                               value="<?php echo htmlspecialchars($groups['chat']['api_url'] ?? ''); ?>"
                               placeholder="https://api.ylikli.com/v1/chat/completions">
                        <div class="form-text text-muted">AI问答服务的API地址</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">AI模型</label>
                        <input type="text" class="form-control" name="model" 
                               value="<?php echo htmlspecialchars($groups['chat']['model'] ?? ''); ?>"
                               placeholder="gemini-3-flash-preview">
                        <div class="form-text text-muted">使用的AI问答模型名称</div>
                    </div>
                    
                    <div class="mb-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-check me-1"></i> 保存AI问答配置
                        </button>
                    </div>
                </form>
            </div>

            <!-- AI生图配置 -->
            <div class="tab-pane fade <?php echo $activeTab === 'image' ? 'show active' : ''; ?>" id="tab-image" role="tabpanel">
                <form class="xhs-form" data-group="image">
                    <div class="mb-4">
                        <label class="form-label">API Key</label>
                        <input type="text" class="form-control" name="api_key" 
                               value="<?php echo htmlspecialchars($groups['image']['api_key'] ?? ''); ?>">
                        <div class="form-text text-muted">AI生图服务的API密钥</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">API地址</label>
                        <input type="text" class="form-control" name="api_url" 
                               value="<?php echo htmlspecialchars($groups['image']['api_url'] ?? ''); ?>"
                               placeholder="https://api.ylikli.com/v1/chat/completions">
                        <div class="form-text text-muted">AI生图服务的API地址</div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">AI模型</label>
                        <input type="text" class="form-control" name="model" 
                               value="<?php echo htmlspecialchars($groups['image']['model'] ?? ''); ?>"
                               placeholder="gemini-3-pro-imagen">
                        <div class="form-text text-muted">使用的AI生图模型名称</div>
                    </div>
                    
                    <div class="mb-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-check me-1"></i> 保存AI生图配置
                        </button>
                    </div>
                </form>
            </div>

            <!-- 存储管理 -->
            <div class="tab-pane fade <?php echo $activeTab === 'storage' ? 'show active' : ''; ?>" id="tab-storage" role="tabpanel">
                <div class="row">
                    <!-- 左侧：存储统计和清理 -->
                    <div class="col-lg-7">
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">存储统计</h5>
                                <button type="button" class="btn btn-sm btn-alt-secondary" onclick="loadStorageStats()">
                                    <i class="fa fa-sync-alt me-1"></i> 刷新
                                </button>
                            </div>
                            
                            <!-- 总体统计 -->
                            <div class="row mb-4" id="storage-overview">
                                <div class="col-md-4">
                                    <div class="block block-rounded block-bordered mb-0">
                                        <div class="block-content block-content-full d-flex align-items-center justify-content-between">
                                            <div>
                                                <p class="fs-sm fw-semibold text-muted mb-0">总文件数</p>
                                                <p class="fs-3 fw-bold mb-0" id="stat-total-count">-</p>
                                            </div>
                                            <div class="ms-3">
                                                <i class="fa fa-images fa-2x text-primary"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="block block-rounded block-bordered mb-0">
                                        <div class="block-content block-content-full d-flex align-items-center justify-content-between">
                                            <div>
                                                <p class="fs-sm fw-semibold text-muted mb-0">总存储大小</p>
                                                <p class="fs-3 fw-bold mb-0" id="stat-total-size">-</p>
                                            </div>
                                            <div class="ms-3">
                                                <i class="fa fa-database fa-2x text-success"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="block block-rounded block-bordered mb-0">
                                        <div class="block-content block-content-full d-flex align-items-center justify-content-between">
                                            <div>
                                                <p class="fs-sm fw-semibold text-muted mb-0">临时文件</p>
                                                <p class="fs-3 fw-bold mb-0" id="stat-temp-count">-</p>
                                            </div>
                                            <div class="ms-3">
                                                <i class="fa fa-clock fa-2x text-warning"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 用户存储详情 -->
                            <div class="table-responsive mb-4">
                                <table class="table table-bordered table-striped table-vcenter">
                                    <thead>
                                        <tr>
                                            <th>用户ID</th>
                                            <th>文件数量</th>
                                            <th>存储大小</th>
                                        </tr>
                                    </thead>
                                    <tbody id="user-storage-list">
                                        <tr>
                                            <td colspan="3" class="text-center text-muted">加载中...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <!-- 清理操作 -->
                        <div class="mb-4">
                            <h5 class="mb-3">手动清理</h5>
                            <div class="alert alert-info">
                                <i class="fa fa-info-circle me-1"></i>
                                清理操作会删除以下内容：
                                <ul class="mb-0 mt-2">
                                    <li>超过1小时的临时图片（用户重绘时被替换的旧图片）</li>
                                    <li>数据库中没有引用的孤立图片（超过1小时）</li>
                                </ul>
                            </div>
                            
                            <button type="button" class="btn btn-danger" id="cleanup-btn" onclick="runCleanup()">
                                <i class="fa fa-trash-alt me-1"></i> 一键清理
                            </button>
                            
                            <!-- 清理结果 -->
                            <div id="cleanup-result" class="mt-3" style="display:none;">
                                <div class="alert alert-success">
                                    <i class="fa fa-check-circle me-1"></i>
                                    清理完成！删除了 <strong id="cleanup-temp">0</strong> 个临时文件，<strong id="cleanup-orphan">0</strong> 个孤立文件。
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 右侧：定时任务设置 -->
                    <div class="col-lg-5">
                        <div class="block block-rounded block-bordered">
                            <div class="block-header block-header-default">
                                <h3 class="block-title">
                                    <i class="fa fa-clock me-1"></i> 宝塔计划任务设置
                                </h3>
                            </div>
                            <div class="block-content">
                                <!-- 密钥设置 -->
                                <form class="xhs-form" data-group="system">
                                    <div class="mb-3">
                                        <label class="form-label">定时任务密钥</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" name="cron_key" id="cron-key-input"
                                                   value="<?php echo htmlspecialchars($groups['system']['cron_key'] ?? 'xhs_cleanup_2024'); ?>">
                                            <button type="button" class="btn btn-alt-secondary" onclick="generateRandomKey()">
                                                <i class="fa fa-random"></i>
                                            </button>
                                        </div>
                                        <div class="form-text text-muted">用于验证定时任务请求的密钥</div>
                                    </div>
                                    <div class="mb-3">
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            <i class="fa fa-check me-1"></i> 保存密钥
                                        </button>
                                    </div>
                                </form>
                                
                                <hr>
                                
                                <!-- 设置说明 -->
                                <h6 class="fw-bold mb-3">设置步骤</h6>
                                <ol class="mb-3">
                                    <li class="mb-2">进入宝塔面板 → <strong>计划任务</strong></li>
                                    <li class="mb-2">点击 <strong>添加任务</strong></li>
                                    <li class="mb-2">
                                        任务类型：<code>访问URL</code>
                                    </li>
                                    <li class="mb-2">
                                        任务名称：<code>小红书图片清理</code>
                                    </li>
                                    <li class="mb-2">
                                        执行周期：<strong>每小时</strong>（或你想要的频率）
                                    </li>
                                    <li class="mb-2">
                                        URL地址：
                                        <div class="input-group input-group-sm mt-1">
                                            <input type="text" class="form-control font-monospace" id="cron-url" readonly
                                                   value="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']; ?>/user/api/xiaohongshu/image_cleanup.php?a=cron&key=<?php echo htmlspecialchars($groups['system']['cron_key'] ?? 'xhs_cleanup_2024'); ?>">
                                            <button type="button" class="btn btn-alt-secondary" onclick="copyCronUrl()">
                                                <i class="fa fa-copy"></i>
                                            </button>
                                        </div>
                                    </li>
                                </ol>
                                
                                <div class="alert alert-warning mb-0">
                                    <i class="fa fa-exclamation-triangle me-1"></i>
                                    <strong>注意：</strong>请妥善保管密钥，不要泄露给他人。修改密钥后需要同步更新宝塔计划任务中的URL。
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 表单提交
    document.querySelectorAll('.xhs-form').forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const group = this.dataset.group;
            const formData = new FormData(this);
            const data = {};
            
            formData.forEach((value, key) => {
                data[key] = value;
            });
            
            const btn = this.querySelector('button[type="submit"]');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> 保存中...';
            
            try {
                const res = await fetch('/sanyue/api/xiaohongshu.php?a=save', {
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

// 存储管理功能
async function loadStorageStats() {
    try {
        const res = await fetch('/sanyue/api/xiaohongshu.php?a=storage_stats');
        const result = await res.json();
        
        if (result.success) {
            const data = result.data;
            
            // 更新总体统计
            document.getElementById('stat-total-count').textContent = data.total.count;
            document.getElementById('stat-total-size').textContent = data.total.size_formatted;
            document.getElementById('stat-temp-count').textContent = data.temp.count + ' (' + data.temp.size_formatted + ')';
            
            // 更新用户列表
            const tbody = document.getElementById('user-storage-list');
            if (Object.keys(data.users).length === 0) {
                tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted">暂无用户数据</td></tr>';
            } else {
                let html = '';
                for (const [userId, stats] of Object.entries(data.users)) {
                    html += `<tr>
                        <td>${userId}</td>
                        <td>${stats.count}</td>
                        <td>${stats.size_formatted}</td>
                    </tr>`;
                }
                tbody.innerHTML = html;
            }
        } else {
            showToast(result.message || '获取统计失败', 'danger');
        }
    } catch (e) {
        showToast('获取统计失败', 'danger');
    }
}

async function runCleanup() {
    const btn = document.getElementById('cleanup-btn');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> 清理中...';
    
    try {
        const res = await fetch('/sanyue/api/xiaohongshu.php?a=cleanup', {
            method: 'POST'
        });
        const result = await res.json();
        
        if (result.success) {
            document.getElementById('cleanup-temp').textContent = result.data.temp_deleted;
            document.getElementById('cleanup-orphan').textContent = result.data.orphan_deleted;
            document.getElementById('cleanup-result').style.display = 'block';
            
            showToast('清理完成！', 'success');
            
            // 刷新统计
            loadStorageStats();
        } else {
            showToast(result.message || '清理失败', 'danger');
        }
    } catch (e) {
        showToast('清理失败', 'danger');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

// 页面加载时，如果是存储管理tab，自动加载统计
document.addEventListener('DOMContentLoaded', function() {
    const activeTab = '<?php echo $activeTab; ?>';
    if (activeTab === 'storage') {
        loadStorageStats();
    }
    
    // 切换到存储管理tab时加载统计
    document.querySelector('[data-bs-target="#tab-storage"]')?.addEventListener('shown.bs.tab', function() {
        loadStorageStats();
    });
});

// 生成随机密钥
function generateRandomKey() {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let key = 'xhs_';
    for (let i = 0; i < 16; i++) {
        key += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.getElementById('cron-key-input').value = key;
    updateCronUrl();
}

// 更新定时任务URL
function updateCronUrl() {
    const key = document.getElementById('cron-key-input').value;
    const baseUrl = '<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']; ?>';
    document.getElementById('cron-url').value = baseUrl + '/user/api/xiaohongshu/image_cleanup.php?a=cron&key=' + encodeURIComponent(key);
}

// 监听密钥输入变化
document.getElementById('cron-key-input')?.addEventListener('input', updateCronUrl);

// 复制定时任务URL
function copyCronUrl() {
    const urlInput = document.getElementById('cron-url');
    urlInput.select();
    document.execCommand('copy');
    showToast('URL已复制到剪贴板', 'success');
}
</script>

<?php include '../layout/footer.php'; ?>
