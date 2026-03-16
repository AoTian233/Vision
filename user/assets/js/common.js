/**
 * 用户端公共 JS 模块
 * 包含：Toast提示、侧边栏、联系客服、退出登录等通用功能
 */

// ==================== Toast 提示 ====================

function showToast(message, type = 'info') {
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        info: 'bg-blue-500',
        warning: 'bg-yellow-500'
    };
    
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 ${colors[type] || colors.info} text-white px-4 py-2 rounded-lg shadow-lg z-[100] text-sm`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s';
        setTimeout(() => toast.remove(), 300);
    }, 2000);
}

// ==================== 侧边栏 ====================

// 移动端菜单
function initMobileMenu() {
    document.getElementById('mobile-menu-btn')?.addEventListener('click', function() {
        document.getElementById('mobile-sidebar')?.classList.remove('-translate-x-full');
        document.getElementById('mobile-overlay')?.classList.remove('hidden');
    });
}

function closeMobileMenu() {
    document.getElementById('mobile-sidebar')?.classList.add('-translate-x-full');
    document.getElementById('mobile-overlay')?.classList.add('hidden');
}

// 侧边栏折叠
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (sidebar) {
        sidebar.classList.toggle('collapsed');
        localStorage.setItem('sidebar_collapsed', sidebar.classList.contains('collapsed'));
    }
}

// 恢复侧边栏状态
function restoreSidebarState() {
    const collapsed = localStorage.getItem('sidebar_collapsed') === 'true';
    if (collapsed) {
        document.getElementById('sidebar')?.classList.add('collapsed');
    }
}

// ==================== 联系客服模态框 ====================

function openContactModal() {
    const modal = document.getElementById('contact-modal');
    if (modal) {
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
}

function closeContactModal() {
    const modal = document.getElementById('contact-modal');
    if (modal) {
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }
}

// 复制微信号
function copyWechat(wechat) {
    navigator.clipboard.writeText(wechat).then(() => {
        showToast('微信号已复制', 'success');
    }).catch(() => {
        showToast('复制失败', 'error');
    });
}

// ==================== 退出登录 ====================

async function logout() {
    if (!confirm('确定要退出登录吗？')) return;
    
    try {
        const res = await fetch('/user/api/auth.php?a=logout', { method: 'POST' });
        const data = await res.json();
        if (data.success) {
            window.location.href = '/user/login.php';
        }
    } catch (e) {
        window.location.href = '/user/login.php';
    }
}

// ==================== 工具函数 ====================

// 数字动画效果
function animateNumber(el, from, to, isDecimal = false) {
    const duration = 500;
    const startTime = performance.now();
    
    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        // 缓动函数
        const easeOut = 1 - Math.pow(1 - progress, 3);
        const current = from + (to - from) * easeOut;
        
        if (isDecimal) {
            el.textContent = current.toLocaleString('zh-CN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        } else {
            el.textContent = Math.round(current).toLocaleString('zh-CN');
        }
        
        if (progress < 1) {
            requestAnimationFrame(update);
        }
    }
    
    requestAnimationFrame(update);
}

// HTML 转义
function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// 格式化时间
function formatTime(dateStr) {
    const date = new Date(dateStr);
    const now = new Date();
    const diff = now - date;
    
    if (diff < 60000) return '刚刚';
    if (diff < 3600000) return Math.floor(diff / 60000) + '分钟前';
    if (diff < 86400000) return Math.floor(diff / 3600000) + '小时前';
    if (diff < 2592000000) return Math.floor(diff / 86400000) + '天前';
    
    return date.toLocaleDateString('zh-CN');
}

// ==================== 键盘事件 ====================

// ESC 关闭模态框
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeContactModal();
        // 关闭其他可能的模态框
        document.querySelectorAll('[id$="-modal"]').forEach(modal => {
            if (!modal.classList.contains('hidden')) {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }
        });
    }
});

// ==================== 初始化 ====================

document.addEventListener('DOMContentLoaded', function() {
    initMobileMenu();
    restoreSidebarState();
});
