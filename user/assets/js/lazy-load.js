/**
 * 图片懒加载 + 页面切换取消请求
 */

// 存储所有正在加载的图片
const loadingImages = new Set();

// Intersection Observer 实例
let lazyObserver = null;

/**
 * 初始化懒加载
 */
function initLazyLoad() {
    if (lazyObserver) {
        lazyObserver.disconnect();
    }
    
    // 创建 Intersection Observer
    lazyObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                loadImage(img);
                lazyObserver.unobserve(img);
            }
        });
    }, {
        rootMargin: '100px 0px', // 提前 100px 开始加载
        threshold: 0.01
    });
    
    // 观察所有懒加载图片
    observeLazyImages();
}

/**
 * 观察页面中的懒加载图片
 */
function observeLazyImages() {
    if (!lazyObserver) return;
    
    document.querySelectorAll('img[data-src]').forEach(img => {
        if (!img.src || img.src === window.location.href) {
            lazyObserver.observe(img);
        }
    });
}

/**
 * 加载单张图片
 */
function loadImage(img) {
    const src = img.dataset.src;
    if (!src) return;
    
    // 创建新图片对象来加载
    const tempImg = new Image();
    
    // 添加到加载中集合
    loadingImages.add(tempImg);
    
    tempImg.onload = function() {
        loadingImages.delete(tempImg);
        img.src = src;
        img.removeAttribute('data-src');
        img.classList.remove('lazy-loading');
        img.classList.add('lazy-loaded');
    };
    
    tempImg.onerror = function() {
        loadingImages.delete(tempImg);
        img.classList.remove('lazy-loading');
        img.classList.add('lazy-error');
        // 显示错误占位图
        img.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"%3E%3Crect fill="%23f3f4f6" width="100" height="100"/%3E%3Ctext x="50" y="50" text-anchor="middle" dy=".3em" fill="%239ca3af" font-size="12"%3E加载失败%3C/text%3E%3C/svg%3E';
    };
    
    img.classList.add('lazy-loading');
    tempImg.src = src;
}

/**
 * 取消所有正在加载的图片
 */
function cancelAllImageLoading() {
    loadingImages.forEach(img => {
        img.src = '';
        img.onload = null;
        img.onerror = null;
    });
    loadingImages.clear();
}

/**
 * 页面切换前调用 - 取消未完成的请求
 */
function beforePageLeave() {
    cancelAllImageLoading();
    
    // 断开观察器
    if (lazyObserver) {
        lazyObserver.disconnect();
    }
}

/**
 * 生成懒加载图片的 HTML
 * @param {string} src - 图片地址
 * @param {string} alt - 图片描述
 * @param {string} className - CSS 类名
 * @returns {string} HTML 字符串
 */
function lazyImageHtml(src, alt = '', className = '') {
    // 占位图 - 灰色背景
    const placeholder = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"%3E%3Crect fill="%23f3f4f6" width="100" height="100"/%3E%3C/svg%3E';
    return `<img src="${placeholder}" data-src="${src}" alt="${alt}" class="${className} lazy-img">`;
}

/**
 * 刷新懒加载 - 用于动态添加内容后
 */
function refreshLazyLoad() {
    observeLazyImages();
}

// 页面卸载时取消所有加载
window.addEventListener('beforeunload', beforePageLeave);

// 导出到全局
window.LazyLoad = {
    init: initLazyLoad,
    refresh: refreshLazyLoad,
    cancel: cancelAllImageLoading,
    beforeLeave: beforePageLeave,
    imageHtml: lazyImageHtml
};
