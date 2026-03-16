/**
 * 小红书 - 核心模块
 * 包含：全局变量、视图切换、表单控件、工具函数、侧边栏、Toast等
 */

// ==================== 全局变量 ====================

let works = [];
let refImages = [];
let topics = [];
let storyboards = [];
let deleteWorkId = null;
let currentView = 'list'; // list | create | plan | generate
let currentWorkId = null;
let currentImageCount = 4;
let currentWork = null;
let generateMode = 'manual'; // manual | auto
let generatedImages = [];

// 轮询相关
let pollingTimers = {};
let pollingRetryCount = {};
let pollingStartTime = {};
let imageCheckTimers = {};
let imageCheckStartTime = {};
let storyboardPollingTimer = null;

// 参考图选择状态
let refSelections = {};

// ==================== 页面初始化 ====================

document.addEventListener('DOMContentLoaded', function() {
    loadWorks();
    document.getElementById('create-form')?.addEventListener('submit', handleStep1Submit);
    document.getElementById('plan-form')?.addEventListener('submit', handleStep2Submit);
});

window.addEventListener('beforeunload', function() {
    if (typeof stopAllPolling === 'function') {
        stopAllPolling();
    }
});

// ==================== 视图切换 ====================

function stopAllPolling() {
    for (const key in pollingTimers) {
        clearInterval(pollingTimers[key]);
        delete pollingTimers[key];
    }
    for (const key in imageCheckTimers) {
        clearInterval(imageCheckTimers[key]);
        delete imageCheckTimers[key];
    }
    if (storyboardPollingTimer) {
        clearInterval(storyboardPollingTimer);
        storyboardPollingTimer = null;
    }
    pollingRetryCount = {};
    pollingStartTime = {};
    imageCheckStartTime = {};
}

function showListView() {
    stopAllPolling();
    currentView = 'list';
    currentWorkId = null;
    document.getElementById('list-view').classList.remove('hidden');
    document.getElementById('create-view').classList.add('hidden');
    document.getElementById('plan-view')?.classList.add('hidden');
    document.getElementById('generate-view')?.classList.add('hidden');
    document.getElementById('breadcrumb-title').textContent = '我的作品';
    resetCreateForm();
}

function showCreateView(workId = null) {
    stopAllPolling();
    currentView = 'create';
    currentWorkId = workId;
    document.getElementById('list-view').classList.add('hidden');
    document.getElementById('create-view').classList.remove('hidden');
    document.getElementById('plan-view')?.classList.add('hidden');
    document.getElementById('generate-view')?.classList.add('hidden');
    
    if (workId) {
        document.getElementById('breadcrumb-title').textContent = '编辑作品';
        document.getElementById('create-view-title').textContent = '编辑作品';
        loadWorkForEdit(workId);
    } else {
        document.getElementById('breadcrumb-title').textContent = '创建作品';
        document.getElementById('create-view-title').textContent = '创建作品';
        resetCreateForm();
    }
}

function showPlanView(workId) {
    stopAllPolling();
    currentView = 'plan';
    currentWorkId = workId;
    document.getElementById('list-view').classList.add('hidden');
    document.getElementById('create-view').classList.add('hidden');
    document.getElementById('plan-view')?.classList.remove('hidden');
    document.getElementById('generate-view')?.classList.add('hidden');
    document.getElementById('breadcrumb-title').textContent = '创作方案';
    loadWorkForPlan(workId);
}

async function showGenerateView(workId) {
    currentView = 'generate';
    currentWorkId = workId;
    document.getElementById('list-view').classList.add('hidden');
    document.getElementById('create-view').classList.add('hidden');
    document.getElementById('plan-view')?.classList.add('hidden');
    document.getElementById('generate-view')?.classList.remove('hidden');
    document.getElementById('breadcrumb-title').textContent = '生成图片';
    
    // 重置 storyboards 和 generatedImages，确保从数据库加载最新数据
    storyboards = [];
    generatedImages = [];
    refSelections = {};
    
    await loadWorkForGenerate(workId);
}

function backToStep2() {
    if (currentWorkId) {
        showPlanView(currentWorkId);
    }
}

function backToStep1() {
    if (currentWorkId) {
        showCreateView(currentWorkId);
    } else {
        showListView();
    }
}

function goToNextStep() {
    const workId = document.getElementById('work-id').value;
    if (workId) {
        const work = works.find(w => w.id == workId);
        if (work && work.step >= 3) {
            showGenerateView(workId);
        } else {
            showPlanView(workId);
        }
    }
}

// ==================== 表单控件 ====================

function selectRatio(el) {
    document.querySelectorAll('.ratio-option').forEach(opt => opt.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('image-ratio').value = el.dataset.ratio;
}

function selectQuality(el) {
    document.querySelectorAll('.quality-option').forEach(opt => opt.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('image-quality').value = el.dataset.quality;
}

function updateDescCount() {
    const textarea = document.getElementById('work-description');
    const countEl = document.getElementById('desc-count');
    if (textarea && countEl) {
        countEl.textContent = textarea.value.length;
    }
}

function updateTitleCount() {
    const input = document.getElementById('plan-title');
    const countEl = document.getElementById('title-count');
    if (input && countEl) {
        countEl.textContent = input.value.length;
    }
}

function updateContentCount() {
    const textarea = document.getElementById('plan-content');
    const countEl = document.getElementById('content-count');
    if (textarea && countEl) {
        countEl.textContent = textarea.value.length;
    }
}

function resetCreateForm() {
    document.getElementById('work-id').value = '';
    document.getElementById('image-count').value = 4;
    document.getElementById('work-description').value = '';
    document.getElementById('desc-count').textContent = '0';
    refImages = [];
    renderRefPreview();
    
    document.querySelectorAll('.ratio-option').forEach(el => el.classList.remove('selected'));
    document.querySelector('.ratio-option[data-ratio="3:4"]')?.classList.add('selected');
    document.getElementById('image-ratio').value = '3:4';
    
    document.querySelectorAll('.quality-option').forEach(el => el.classList.remove('selected'));
    document.querySelector('.quality-option[data-quality="1k"]')?.classList.add('selected');
    document.getElementById('image-quality').value = '1k';
    
    const nextStepBtn = document.getElementById('next-step-btn');
    if (nextStepBtn) {
        nextStepBtn.classList.add('hidden');
    }
}

// ==================== 工具函数 ====================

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

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// ==================== 侧边栏和菜单 ====================

document.getElementById('mobile-menu-btn')?.addEventListener('click', function() {
    document.getElementById('mobile-sidebar').classList.remove('-translate-x-full');
    document.getElementById('mobile-overlay').classList.remove('hidden');
});

function closeMobileMenu() {
    document.getElementById('mobile-sidebar').classList.add('-translate-x-full');
    document.getElementById('mobile-overlay').classList.add('hidden');
}

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('collapsed');
    localStorage.setItem('sidebar_collapsed', sidebar.classList.contains('collapsed'));
}

(function() {
    const collapsed = localStorage.getItem('sidebar_collapsed') === 'true';
    if (collapsed) {
        document.getElementById('sidebar')?.classList.add('collapsed');
    }
})();

// ==================== 联系客服 ====================

function openContactModal() {
    document.getElementById('contact-modal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeContactModal() {
    document.getElementById('contact-modal').classList.add('hidden');
    document.body.style.overflow = '';
}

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
        const res = await fetch('../../api/auth.php?a=logout', { method: 'POST' });
        const data = await res.json();
        if (data.success) {
            window.location.href = '../../login.php';
        }
    } catch (e) {
        window.location.href = '../../login.php';
    }
}

// ==================== Toast 提示 ====================

function showToast(message, type = 'info') {
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        info: 'bg-blue-500'
    };
    
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 ${colors[type]} text-white px-4 py-2 rounded-lg shadow-lg z-[100] text-sm`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s';
        setTimeout(() => toast.remove(), 300);
    }, 2000);
}

// ==================== 键盘事件 ====================

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeContactModal();
        closeDeleteModal();
        closeImagePreview();
    }
});

// ==================== 图片预览 ====================

function openImagePreview(imageUrl, index) {
    // 使用图片预览组件
    if (window.ImagePreview) {
        // 如果有 generatedImages 数组且有多张图片，使用多图模式
        if (typeof generatedImages !== 'undefined' && generatedImages.filter(Boolean).length > 1) {
            const validImages = generatedImages.filter(img => img && img !== 'null');
            const currentIndex = typeof index === 'number' ? index : validImages.indexOf(imageUrl);
            ImagePreview.open(validImages, Math.max(0, currentIndex));
        } else {
            ImagePreview.open(imageUrl);
        }
    }
}

function closeImagePreview() {
    if (window.ImagePreview) {
        ImagePreview.close();
    }
}

// ==================== 图片轮播滑动 ====================

// 存储每个轮播的当前索引
const sliderStates = {};

function initSliders() {
    document.querySelectorAll('.image-slider').forEach(slider => {
        const workId = slider.dataset.id;
        if (!workId) return;
        
        const slides = slider.querySelector('.slides');
        const slideCount = slides.children.length;
        if (slideCount <= 1) return;
        
        // 初始化状态
        sliderStates[workId] = { currentIndex: 0, slideCount };
        
        let startX = 0;
        let currentX = 0;
        let isDragging = false;
        
        // 触摸事件
        slider.addEventListener('touchstart', (e) => {
            startX = e.touches[0].clientX;
            isDragging = true;
            slider.classList.add('dragging');
        }, { passive: true });
        
        slider.addEventListener('touchmove', (e) => {
            if (!isDragging) return;
            currentX = e.touches[0].clientX;
            const diff = currentX - startX;
            const state = sliderStates[workId];
            const offset = -state.currentIndex * 100 + (diff / slider.offsetWidth) * 100;
            slides.style.transform = `translateX(${offset}%)`;
        }, { passive: true });
        
        slider.addEventListener('touchend', () => {
            if (!isDragging) return;
            isDragging = false;
            slider.classList.remove('dragging');
            
            const diff = currentX - startX;
            const threshold = slider.offsetWidth * 0.2; // 20% 阈值
            const state = sliderStates[workId];
            
            if (diff > threshold && state.currentIndex > 0) {
                // 向右滑，显示上一张
                slideToImage(workId, state.currentIndex - 1);
            } else if (diff < -threshold && state.currentIndex < state.slideCount - 1) {
                // 向左滑，显示下一张
                slideToImage(workId, state.currentIndex + 1);
            } else {
                // 回弹
                slideToImage(workId, state.currentIndex);
            }
        });
        
        // 鼠标事件（PC端）
        slider.addEventListener('mousedown', (e) => {
            startX = e.clientX;
            isDragging = true;
            slider.classList.add('dragging');
            e.preventDefault();
        });
        
        document.addEventListener('mousemove', (e) => {
            if (!isDragging || !slider.classList.contains('dragging')) return;
            currentX = e.clientX;
            const diff = currentX - startX;
            const state = sliderStates[workId];
            const offset = -state.currentIndex * 100 + (diff / slider.offsetWidth) * 100;
            slides.style.transform = `translateX(${offset}%)`;
        });
        
        document.addEventListener('mouseup', () => {
            if (!isDragging || !slider.classList.contains('dragging')) return;
            isDragging = false;
            slider.classList.remove('dragging');
            
            const diff = currentX - startX;
            const threshold = slider.offsetWidth * 0.2;
            const state = sliderStates[workId];
            
            if (diff > threshold && state.currentIndex > 0) {
                slideToImage(workId, state.currentIndex - 1);
            } else if (diff < -threshold && state.currentIndex < state.slideCount - 1) {
                slideToImage(workId, state.currentIndex + 1);
            } else {
                slideToImage(workId, state.currentIndex);
            }
        });
    });
}

// 在作品列表渲染后初始化滑动
const originalRenderWorks = typeof renderWorks === 'function' ? renderWorks : null;
if (originalRenderWorks) {
    window._originalRenderWorks = originalRenderWorks;
}
