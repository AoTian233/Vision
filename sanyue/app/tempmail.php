<?php
/**
 * 临时邮箱配置
 */
require_once '../common/init.php';
require_login();

$db = new Database();

// 获取临时邮箱配置
$configs = $db->fetchAll("SELECT * FROM tempmail_config");
$settings = [];
foreach ($configs as $item) {
    $settings[$item['key']] = $item['value'];
}

// 获取域名列表
$domains = $db->fetchAll("SELECT * FROM tempmail_domains ORDER BY id ASC");

// 当前激活的tab
$activeTab = $_GET['tab'] ?? 'price';

include '../layout/header.php';
?>

<!-- Hero -->
<div class="content">
    <div class="d-flex flex-column flex-md-row justify-content-md-between align-items-md-center py-2 text-center text-md-start">
        <div class="flex-grow-1 mb-1 mb-md-0">
            <h1 class="h3 fw-bold mb-2">临时邮箱配置</h1>
            <h2 class="h6 fw-medium text-muted mb-0">配置临时邮箱相关参数</h2>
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
                        价格设置
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $activeTab === 'domain' ? 'active' : ''; ?>" 
                            data-bs-toggle="tab" 
                            data-bs-target="#tab-domain" 
                            type="button" 
                            role="tab">
                        域名邮箱后缀
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $activeTab === 'api' ? 'active' : ''; ?>" 
                            data-bs-toggle="tab" 
                            data-bs-target="#tab-api" 
                            type="button" 
                            role="tab">
                        API 设置
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $activeTab === 'worker' ? 'active' : ''; ?>" 
                            data-bs-toggle="tab" 
                            data-bs-target="#tab-worker" 
                            type="button" 
                            role="tab">
                        Worker 代码
                    </button>
                </li>
            </ul>
        </div>

        <!-- Tab内容区 -->
        <div class="block-content tab-content">
            <!-- 价格设置 -->
            <div class="tab-pane fade <?php echo $activeTab === 'price' ? 'show active' : ''; ?>" id="tab-price" role="tabpanel">
                <form id="price-form">
                    <div class="row">
                        <div class="col-lg-8">
                            <h5 class="mb-3">邮箱价格设置</h5>
                            <p class="text-muted mb-4">根据邮箱有效期设置不同的价格，用户创建邮箱时直接从余额扣费</p>
                            
                            <div class="row g-3">
                                <div class="col-md-6 col-lg-3">
                                    <div class="card border">
                                        <div class="card-body text-center">
                                            <div class="fs-sm text-muted mb-2">1小时</div>
                                            <div class="input-group">
                                                <span class="input-group-text">¥</span>
                                                <input type="number" step="0.01" min="0" class="form-control text-center" name="price_1h" 
                                                       value="<?php echo htmlspecialchars($settings['price_1h'] ?? '0.05'); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 col-lg-3">
                                    <div class="card border">
                                        <div class="card-body text-center">
                                            <div class="fs-sm text-muted mb-2">24小时</div>
                                            <div class="input-group">
                                                <span class="input-group-text">¥</span>
                                                <input type="number" step="0.01" min="0" class="form-control text-center" name="price_24h" 
                                                       value="<?php echo htmlspecialchars($settings['price_24h'] ?? '0.1'); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 col-lg-3">
                                    <div class="card border">
                                        <div class="card-body text-center">
                                            <div class="fs-sm text-muted mb-2">3天</div>
                                            <div class="input-group">
                                                <span class="input-group-text">¥</span>
                                                <input type="number" step="0.01" min="0" class="form-control text-center" name="price_3d" 
                                                       value="<?php echo htmlspecialchars($settings['price_3d'] ?? '0.2'); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 col-lg-3">
                                    <div class="card border">
                                        <div class="card-body text-center">
                                            <div class="fs-sm text-muted mb-2">永久</div>
                                            <div class="input-group">
                                                <span class="input-group-text">¥</span>
                                                <input type="number" step="0.01" min="0" class="form-control text-center" name="price_forever" 
                                                       value="<?php echo htmlspecialchars($settings['price_forever'] ?? '0.5'); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 mb-4 pb-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-check me-1"></i> 保存设置
                        </button>
                    </div>
                </form>
            </div>

            <!-- 域名邮箱后缀 -->
            <div class="tab-pane fade <?php echo $activeTab === 'domain' ? 'show active' : ''; ?>" id="tab-domain" role="tabpanel">
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="mb-1">域名邮箱后缀管理</h5>
                            <p class="text-muted mb-0 fs-sm">用户可以使用这些域名创建临时邮箱，如：user@example.com</p>
                        </div>
                        <button type="button" class="btn btn-primary" onclick="showAddDomainModal()">
                            <i class="fa fa-plus me-1"></i> 添加域名
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-vcenter">
                            <thead>
                                <tr>
                                    <th style="width:60px;">ID</th>
                                    <th>域名后缀</th>
                                    <th style="width:100px;">状态</th>
                                    <th style="width:160px;">添加时间</th>
                                    <th style="width:120px;">操作</th>
                                </tr>
                            </thead>
                            <tbody id="domain-list">
                                <?php if (empty($domains)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">暂无域名后缀</td>
                                </tr>
                                <?php else: foreach ($domains as $d): ?>
                                <tr data-id="<?php echo $d['id']; ?>">
                                    <td><?php echo $d['id']; ?></td>
                                    <td><code>@<?php echo htmlspecialchars($d['domain']); ?></code></td>
                                    <td>
                                        <span class="badge bg-<?php echo $d['status'] == 1 ? 'success' : 'secondary'; ?>" 
                                              style="cursor:pointer;" 
                                              onclick="toggleDomainStatus(<?php echo $d['id']; ?>, <?php echo $d['status'] == 1 ? 0 : 1; ?>)">
                                            <?php echo $d['status'] == 1 ? '启用' : '禁用'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $d['created_at']; ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-alt-danger" onclick="deleteDomain(<?php echo $d['id']; ?>)">
                                            删除
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- API 设置 -->
            <div class="tab-pane fade <?php echo $activeTab === 'api' ? 'show active' : ''; ?>" id="tab-api" role="tabpanel">
                <form id="api-form">
                    <div class="row">
                        <div class="col-lg-8">
                            <h5 class="mb-3">邮件接收 API 配置</h5>
                            <p class="text-muted mb-4">配置 Cloudflare Email Worker 转发邮件时使用的 API 地址和密钥</p>
                            
                            <!-- API 接收地址 -->
                            <div class="mb-4">
                                <label class="form-label">邮件接收地址</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="api-url" 
                                           value="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']; ?>/sanyue/api/email/receive" 
                                           readonly>
                                    <button type="button" class="btn btn-alt-primary" onclick="copyApiUrl()">
                                        <i class="fa fa-copy me-1"></i> 复制
                                    </button>
                                </div>
                                <div class="form-text text-muted">将此地址填入 Cloudflare Email Worker 的 API_URL 环境变量</div>
                            </div>
                            
                            <!-- API 密钥 -->
                            <div class="mb-4">
                                <label class="form-label">API 密钥</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" name="api_secret" id="api-secret"
                                           value="<?php echo htmlspecialchars($settings['api_secret'] ?? ''); ?>"
                                           placeholder="请输入 API 密钥">
                                    <button type="button" class="btn btn-alt-secondary" onclick="generateApiSecret()">
                                        <i class="fa fa-refresh me-1"></i> 随机生成
                                    </button>
                                    <button type="button" class="btn btn-alt-primary" onclick="copyApiSecret()">
                                        <i class="fa fa-copy me-1"></i> 复制
                                    </button>
                                </div>
                                <div class="form-text text-muted">将此密钥填入 Cloudflare Email Worker 的 API_SECRET 环境变量</div>
                            </div>
                            
                            <!-- 配置说明 -->
                            <div class="alert alert-info d-flex align-items-start">
                                <i class="fa fa-info-circle me-2 mt-1"></i>
                                <div>
                                    <strong>配置说明：</strong><br>
                                    1. 在 Cloudflare Email Worker 中设置环境变量 <code>API_URL</code> 为上方的邮件接收地址<br>
                                    2. 设置环境变量 <code>API_SECRET</code> 为上方的 API 密钥<br>
                                    3. 保存设置后，Worker 转发的邮件将自动存入系统
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 mb-4 pb-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-check me-1"></i> 保存设置
                        </button>
                    </div>
                </form>
            </div>

            <!-- Worker 代码 -->
            <div class="tab-pane fade <?php echo $activeTab === 'worker' ? 'show active' : ''; ?>" id="tab-worker" role="tabpanel">
                <div class="row">
                    <div class="col-lg-10">
                        <h5 class="mb-3">Cloudflare Email Worker 代码</h5>
                        <p class="text-muted mb-4">将以下代码部署到 Cloudflare Workers，用于接收和转发邮件到你的网站</p>
                        
                        <!-- 部署步骤 -->
                        <div class="alert alert-info mb-4">
                            <h6 class="alert-heading"><i class="fa fa-info-circle me-1"></i> 部署步骤</h6>
                            <ol class="mb-0 ps-3">
                                <li>登录 <a href="https://dash.cloudflare.com" target="_blank">Cloudflare Dashboard</a></li>
                                <li>进入 Workers & Pages → 创建 Worker</li>
                                <li>将下方代码复制粘贴到编辑器中</li>
                                <li>在 Settings → Variables 中添加环境变量：
                                    <ul class="mt-1">
                                        <li><code>API_URL</code> = 你的邮件接收地址（在 API 设置中查看）</li>
                                        <li><code>API_SECRET</code> = 你的 API 密钥（在 API 设置中查看）</li>
                                    </ul>
                                </li>
                                <li>在 Email Routing 中配置邮件路由到此 Worker</li>
                            </ol>
                        </div>
                        
                        <!-- 代码展示区 -->
                        <div class="position-relative">
                            <button type="button" class="btn btn-sm btn-primary position-absolute" 
                                    style="top: 10px; right: 10px; z-index: 10;"
                                    onclick="copyWorkerCode()">
                                <i class="fa fa-copy me-1"></i> 复制代码
                            </button>
                            <pre id="worker-code" class="bg-dark text-light p-4 rounded" style="max-height: 500px; overflow-y: auto; font-size: 13px; line-height: 1.5;"><code><?php 
                                $workerFile = __DIR__ . '/../api/email/receive/worker.js';
                                if (file_exists($workerFile)) {
                                    echo htmlspecialchars(file_get_contents($workerFile));
                                } else {
                                    echo '// Worker 代码文件不存在';
                                }
                            ?></code></pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 添加域名模态框 -->
<div class="modal fade" id="add-domain-modal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">添加域名后缀</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="add-domain-form">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">邮箱后缀</label>
                        <div class="input-group">
                            <span class="input-group-text">@</span>
                            <input type="text" class="form-control" name="domain" id="domain-input" 
                                   placeholder="example.com" required>
                        </div>
                        <div class="form-text text-muted">请输入域名，不需要包含@符号</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-alt-secondary" data-bs-dismiss="modal">取消</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-check me-1"></i> 添加
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let addDomainModal;

document.addEventListener('DOMContentLoaded', function() {
    addDomainModal = new bootstrap.Modal(document.getElementById('add-domain-modal'));
    
    // 价格表单提交
    document.getElementById('price-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = {};
        formData.forEach((value, key) => data[key] = value);
        
        const btn = this.querySelector('button[type="submit"]');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> 保存中...';
        
        try {
            const res = await fetch('/sanyue/api/tempmail.php?a=save_settings', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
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
    
    // API 设置表单提交
    document.getElementById('api-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const apiSecret = document.getElementById('api-secret').value.trim();
        
        if (!apiSecret) {
            showToast('请输入 API 密钥', 'warning');
            return;
        }
        
        const btn = this.querySelector('button[type="submit"]');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> 保存中...';
        
        try {
            const res = await fetch('/sanyue/api/tempmail.php?a=save_settings', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ api_secret: apiSecret })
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
    
    // 添加域名表单提交
    document.getElementById('add-domain-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const domain = document.getElementById('domain-input').value.trim();
        
        if (!domain) {
            showToast('请输入域名后缀', 'warning');
            return;
        }
        
        try {
            const res = await fetch('/sanyue/api/tempmail.php?a=add_domain', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ domain })
            });
            const result = await res.json();
            
            if (result.success) {
                showToast('添加成功', 'success');
                addDomainModal.hide();
                location.reload();
            } else {
                showToast(result.message, 'danger');
            }
        } catch (e) {
            showToast('添加失败，请重试', 'danger');
        }
    });
    
    // 更新URL中的tab参数
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', function() {
            const tab = this.dataset.bsTarget.replace('#tab-', '');
            history.replaceState(null, '', '?tab=' + tab);
        });
    });
});

function showAddDomainModal() {
    document.getElementById('domain-input').value = '';
    addDomainModal.show();
}

// 复制 API 地址
function copyApiUrl() {
    const url = document.getElementById('api-url').value;
    navigator.clipboard.writeText(url).then(() => {
        showToast('API 地址已复制', 'success');
    }).catch(() => {
        // 降级方案
        const input = document.getElementById('api-url');
        input.select();
        document.execCommand('copy');
        showToast('API 地址已复制', 'success');
    });
}

// 复制 API 密钥
function copyApiSecret() {
    const secret = document.getElementById('api-secret').value;
    if (!secret) {
        showToast('请先输入 API 密钥', 'warning');
        return;
    }
    navigator.clipboard.writeText(secret).then(() => {
        showToast('API 密钥已复制', 'success');
    }).catch(() => {
        const input = document.getElementById('api-secret');
        input.select();
        document.execCommand('copy');
        showToast('API 密钥已复制', 'success');
    });
}

// 随机生成 API 密钥
function generateApiSecret() {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let secret = '';
    for (let i = 0; i < 32; i++) {
        secret += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.getElementById('api-secret').value = secret;
    showToast('已生成新密钥，请保存后更新 Worker 配置', 'info');
}

// 复制 Worker 代码
function copyWorkerCode() {
    const codeEl = document.getElementById('worker-code');
    const code = codeEl.textContent || codeEl.innerText;
    
    navigator.clipboard.writeText(code).then(() => {
        showToast('Worker 代码已复制', 'success');
    }).catch(() => {
        // 降级方案
        const textarea = document.createElement('textarea');
        textarea.value = code;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        showToast('Worker 代码已复制', 'success');
    });
}

async function toggleDomainStatus(id, status) {
    try {
        const res = await fetch('/sanyue/api/tempmail.php?a=toggle_domain', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, status })
        });
        const result = await res.json();
        
        if (result.success) {
            showToast(status == 1 ? '已启用' : '已禁用', 'success');
            location.reload();
        } else {
            showToast(result.message, 'danger');
        }
    } catch (e) {
        showToast('操作失败', 'danger');
    }
}

async function deleteDomain(id) {
    if (!confirm('确定要删除这个域名后缀吗？')) return;
    
    try {
        const res = await fetch('/sanyue/api/tempmail.php?a=delete_domain', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const result = await res.json();
        
        if (result.success) {
            showToast('删除成功', 'success');
            location.reload();
        } else {
            showToast(result.message, 'danger');
        }
    } catch (e) {
        showToast('删除失败', 'danger');
    }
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
</script>

<?php include '../layout/footer.php'; ?>
