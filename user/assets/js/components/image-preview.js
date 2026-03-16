/**
 * 图片预览组件 v2.0
 * 
 * 功能：
 * - 单图/多图预览
 * - 左右滑动切换图片
 * - 双指/滚轮缩放
 * - 双击放大/还原
 * - 键盘左右键切换
 * - 下载图片
 * 
 * 使用方法：
 * 1. 单图预览：ImagePreview.open(url)
 * 2. 多图预览：ImagePreview.open(urlArray, startIndex)
 * 3. 自动绑定：给图片添加 data-preview 和 data-preview-group 属性
 * 
 * 示例：
 * <img src="1.jpg" data-preview data-preview-group="gallery">
 * <img src="2.jpg" data-preview data-preview-group="gallery">
 * ImagePreview.open(['1.jpg', '2.jpg'], 0)
 */

(function(window) {
    'use strict';

    const ImagePreview = {
        modal: null,
        isOpen: false,
        images: [],
        currentIndex: 0,
        scale: 1,
        translateX: 0,
        translateY: 0,
        isDragging: false,
        startX: 0,
        startY: 0,
        lastTap: 0,
        touchStartDistance: 0,
        initialScale: 1,

        // 默认配置
        config: {
            zIndex: 99999,
            bgColor: 'rgba(0, 0, 0, 0.95)',
            animationDuration: 250,
            minScale: 0.5,
            maxScale: 4,
            swipeThreshold: 50
        },

        // 初始化
        init: function() {
            if (this.modal) return;
            this.createModal();
            this.bindEvents();
            this.bindAutoPreview();
        },

        // 创建模态框
        createModal: function() {
            const modal = document.createElement('div');
            modal.id = 'image-preview-modal';
            modal.innerHTML = `
                <style>
                    #image-preview-modal {
                        position: fixed;
                        inset: 0;
                        z-index: ${this.config.zIndex};
                        display: none;
                        opacity: 0;
                        transition: opacity ${this.config.animationDuration}ms ease;
                        background: ${this.config.bgColor};
                        user-select: none;
                        -webkit-user-select: none;
                        touch-action: none;
                    }
                    #image-preview-modal.show { display: block; }
                    #image-preview-modal.visible { opacity: 1; }
                    
                    #image-preview-modal .preview-header {
                        position: absolute;
                        top: 0;
                        left: 0;
                        right: 0;
                        height: 60px;
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        padding: 0 16px;
                        background: linear-gradient(to bottom, rgba(0,0,0,0.5), transparent);
                        z-index: 20;
                    }
                    #image-preview-modal .preview-counter {
                        color: white;
                        font-size: 14px;
                        font-weight: 500;
                    }
                    #image-preview-modal .preview-close {
                        width: 40px;
                        height: 40px;
                        background: rgba(255,255,255,0.15);
                        border: none;
                        border-radius: 50%;
                        color: white;
                        font-size: 18px;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        transition: background 0.2s;
                    }
                    #image-preview-modal .preview-close:hover { background: rgba(255,255,255,0.25); }
                    
                    #image-preview-modal .preview-container {
                        position: absolute;
                        inset: 0;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        overflow: hidden;
                    }
                    #image-preview-modal .preview-image-wrap {
                        position: relative;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        width: 100%;
                        height: 100%;
                        cursor: grab;
                    }
                    #image-preview-modal .preview-image-wrap.dragging { cursor: grabbing; }
                    #image-preview-modal .preview-image {
                        max-width: 90vw;
                        max-height: 85vh;
                        object-fit: contain;
                        border-radius: 4px;
                        transition: transform 0.1s ease;
                        pointer-events: none;
                    }
                    
                    #image-preview-modal .preview-nav {
                        position: absolute;
                        top: 50%;
                        transform: translateY(-50%);
                        width: 50px;
                        height: 50px;
                        background: rgba(255,255,255,0.15);
                        border: none;
                        border-radius: 50%;
                        color: white;
                        font-size: 20px;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        transition: all 0.2s;
                        z-index: 15;
                    }
                    #image-preview-modal .preview-nav:hover { background: rgba(255,255,255,0.25); transform: translateY(-50%) scale(1.1); }
                    #image-preview-modal .preview-nav:disabled { opacity: 0.3; cursor: not-allowed; transform: translateY(-50%); }
                    #image-preview-modal .preview-prev { left: 16px; }
                    #image-preview-modal .preview-next { right: 16px; }
                    @media (max-width: 640px) {
                        #image-preview-modal .preview-nav { display: none; }
                    }
                    
                    #image-preview-modal .preview-footer {
                        position: absolute;
                        bottom: 0;
                        left: 0;
                        right: 0;
                        padding: 16px;
                        background: linear-gradient(to top, rgba(0,0,0,0.5), transparent);
                        z-index: 20;
                    }
                    #image-preview-modal .preview-toolbar {
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        gap: 16px;
                    }
                    #image-preview-modal .preview-btn {
                        padding: 10px 16px;
                        background: rgba(255,255,255,0.15);
                        border: none;
                        border-radius: 8px;
                        color: white;
                        font-size: 13px;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        gap: 6px;
                        transition: background 0.2s;
                        text-decoration: none;
                    }
                    #image-preview-modal .preview-btn:hover { background: rgba(255,255,255,0.25); }
                    #image-preview-modal .preview-btn svg { width: 16px; height: 16px; }
                    
                    #image-preview-modal .preview-dots {
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        gap: 6px;
                        margin-bottom: 12px;
                    }
                    #image-preview-modal .preview-dot {
                        width: 6px;
                        height: 6px;
                        border-radius: 50%;
                        background: rgba(255,255,255,0.4);
                        cursor: pointer;
                        transition: all 0.2s;
                    }
                    #image-preview-modal .preview-dot.active {
                        background: white;
                        width: 18px;
                        border-radius: 3px;
                    }
                    #image-preview-modal .preview-dots.hidden { display: none; }
                    
                    #image-preview-modal .preview-hint {
                        position: absolute;
                        top: 50%;
                        left: 50%;
                        transform: translate(-50%, -50%);
                        background: rgba(0,0,0,0.7);
                        color: white;
                        padding: 8px 16px;
                        border-radius: 20px;
                        font-size: 13px;
                        opacity: 0;
                        transition: opacity 0.3s;
                        pointer-events: none;
                        z-index: 25;
                    }
                    #image-preview-modal .preview-hint.show { opacity: 1; }
                </style>
                
                <div class="preview-header">
                    <span class="preview-counter">1 / 1</span>
                    <button class="preview-close" title="关闭 (ESC)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <path d="M18 6L6 18M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                
                <div class="preview-container">
                    <div class="preview-image-wrap">
                        <img class="preview-image" src="" alt="">
                    </div>
                </div>
                
                <button class="preview-nav preview-prev" title="上一张 (←)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M15 18l-6-6 6-6"/>
                    </svg>
                </button>
                <button class="preview-nav preview-next" title="下一张 (→)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M9 18l6-6-6-6"/>
                    </svg>
                </button>
                
                <div class="preview-footer">
                    <div class="preview-dots"></div>
                    <div class="preview-toolbar">
                        <button class="preview-btn" onclick="ImagePreview.zoomOut()" title="缩小">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35M8 11h6"/>
                            </svg>
                        </button>
                        <button class="preview-btn" onclick="ImagePreview.resetZoom()" title="重置">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/>
                            </svg>
                        </button>
                        <button class="preview-btn" onclick="ImagePreview.zoomIn()" title="放大">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35M11 8v6M8 11h6"/>
                            </svg>
                        </button>
                        <a class="preview-btn preview-download" href="" download title="下载">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/>
                            </svg>
                            <span>下载</span>
                        </a>
                    </div>
                </div>
                
                <div class="preview-hint"></div>
            `;
            
            document.body.appendChild(modal);
            this.modal = modal;
        },

        // 绑定事件
        bindEvents: function() {
            const self = this;
            const wrap = this.modal.querySelector('.preview-image-wrap');
            const img = this.modal.querySelector('.preview-image');
            
            // 关闭按钮
            this.modal.querySelector('.preview-close').addEventListener('click', () => self.close());
            
            // 导航按钮
            this.modal.querySelector('.preview-prev').addEventListener('click', () => self.prev());
            this.modal.querySelector('.preview-next').addEventListener('click', () => self.next());
            
            // 键盘事件
            document.addEventListener('keydown', (e) => {
                if (!self.isOpen) return;
                switch(e.key) {
                    case 'Escape': self.close(); break;
                    case 'ArrowLeft': self.prev(); break;
                    case 'ArrowRight': self.next(); break;
                    case '+': case '=': self.zoomIn(); break;
                    case '-': self.zoomOut(); break;
                    case '0': self.resetZoom(); break;
                }
            });
            
            // 鼠标滚轮缩放
            wrap.addEventListener('wheel', (e) => {
                e.preventDefault();
                const delta = e.deltaY > 0 ? -0.1 : 0.1;
                self.zoom(self.scale + delta, e.clientX, e.clientY);
            }, { passive: false });
            
            // 鼠标拖拽
            wrap.addEventListener('mousedown', (e) => {
                if (e.button !== 0) return;
                self.startDrag(e.clientX, e.clientY);
                wrap.classList.add('dragging');
            });
            
            document.addEventListener('mousemove', (e) => {
                if (!self.isDragging) return;
                self.drag(e.clientX, e.clientY);
            });
            
            document.addEventListener('mouseup', () => {
                if (self.isDragging) {
                    self.endDrag();
                    wrap.classList.remove('dragging');
                }
            });
            
            // 双击放大/还原
            wrap.addEventListener('dblclick', (e) => {
                if (self.scale > 1) {
                    self.resetZoom();
                } else {
                    self.zoom(2, e.clientX, e.clientY);
                }
            });
            
            // 触摸事件
            wrap.addEventListener('touchstart', (e) => {
                if (e.touches.length === 1) {
                    // 单指：检测双击或开始拖拽
                    const now = Date.now();
                    const touch = e.touches[0];
                    
                    if (now - self.lastTap < 300) {
                        // 双击
                        e.preventDefault();
                        if (self.scale > 1) {
                            self.resetZoom();
                        } else {
                            self.zoom(2, touch.clientX, touch.clientY);
                        }
                    } else {
                        // 开始拖拽/滑动
                        self.startDrag(touch.clientX, touch.clientY);
                    }
                    self.lastTap = now;
                } else if (e.touches.length === 2) {
                    // 双指：开始缩放
                    e.preventDefault();
                    self.isDragging = false; // 取消单指拖拽
                    self.touchStartDistance = self.getTouchDistance(e.touches);
                    self.initialScale = self.scale;
                }
            }, { passive: false });
            
            wrap.addEventListener('touchmove', (e) => {
                if (e.touches.length === 1 && self.isDragging) {
                    const touch = e.touches[0];
                    // 更新拖拽位置
                    self.drag(touch.clientX, touch.clientY);
                    
                    // 如果是缩放状态，阻止默认行为
                    if (self.scale > 1) {
                        e.preventDefault();
                    }
                } else if (e.touches.length === 2) {
                    e.preventDefault();
                    const distance = self.getTouchDistance(e.touches);
                    const newScale = self.initialScale * (distance / self.touchStartDistance);
                    const centerX = (e.touches[0].clientX + e.touches[1].clientX) / 2;
                    const centerY = (e.touches[0].clientY + e.touches[1].clientY) / 2;
                    self.zoom(newScale, centerX, centerY);
                }
            }, { passive: false });
            
            wrap.addEventListener('touchend', (e) => {
                if (self.isDragging) {
                    self.endDrag();
                }
            });
            
            // 点击背景关闭（仅在未缩放时）
            wrap.addEventListener('click', (e) => {
                if (e.target === wrap && self.scale <= 1) {
                    self.close();
                }
            });
        },

        // 自动绑定 data-preview 图片
        bindAutoPreview: function() {
            const self = this;
            
            document.addEventListener('click', (e) => {
                const target = e.target;
                if (target.tagName === 'IMG' && target.hasAttribute('data-preview')) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const group = target.getAttribute('data-preview-group');
                    if (group) {
                        // 多图模式：收集同组图片
                        const groupImages = document.querySelectorAll(`img[data-preview-group="${group}"]`);
                        const urls = Array.from(groupImages).map(img => img.src);
                        const index = Array.from(groupImages).indexOf(target);
                        self.open(urls, index);
                    } else {
                        // 单图模式
                        self.open(target.src);
                    }
                }
            });
        },

        // 获取双指距离
        getTouchDistance: function(touches) {
            const dx = touches[0].clientX - touches[1].clientX;
            const dy = touches[0].clientY - touches[1].clientY;
            return Math.sqrt(dx * dx + dy * dy);
        },

        // 开始拖拽
        startDrag: function(x, y) {
            this.isDragging = true;
            this.startX = x - this.translateX;
            this.startY = y - this.translateY;
            this.dragStartX = x;
            this.dragStartY = y;
            this.dragCurrentX = x;
            this.dragCurrentY = y;
        },

        // 拖拽中
        drag: function(x, y) {
            if (!this.isDragging) return;
            
            this.dragCurrentX = x;
            this.dragCurrentY = y;
            
            if (this.scale > 1) {
                // 缩放状态：移动图片
                this.translateX = x - this.startX;
                this.translateY = y - this.startY;
                this.updateTransform();
            }
        },

        // 结束拖拽
        endDrag: function() {
            if (!this.isDragging) return;
            
            // 计算滑动距离：结束位置 - 开始位置
            const deltaX = this.dragCurrentX - this.dragStartX;
            const deltaY = Math.abs(this.dragCurrentY - this.dragStartY);
            
            // 未缩放时，检测水平滑动切换（水平滑动距离要大于垂直滑动距离）
            if (this.scale <= 1 && this.images.length > 1 && Math.abs(deltaX) > deltaY) {
                if (deltaX < -this.config.swipeThreshold) {
                    // 向左滑动 -> 下一张
                    this.next();
                } else if (deltaX > this.config.swipeThreshold) {
                    // 向右滑动 -> 上一张
                    this.prev();
                }
            }
            
            this.isDragging = false;
        },

        // 缩放
        zoom: function(newScale, centerX, centerY) {
            newScale = Math.max(this.config.minScale, Math.min(this.config.maxScale, newScale));
            
            if (newScale === this.scale) return;
            
            // 以鼠标/触摸点为中心缩放
            const wrap = this.modal.querySelector('.preview-image-wrap');
            const rect = wrap.getBoundingClientRect();
            const x = centerX - rect.left - rect.width / 2;
            const y = centerY - rect.top - rect.height / 2;
            
            const ratio = newScale / this.scale;
            this.translateX = x - (x - this.translateX) * ratio;
            this.translateY = y - (y - this.translateY) * ratio;
            
            this.scale = newScale;
            this.updateTransform();
        },

        zoomIn: function() {
            const wrap = this.modal.querySelector('.preview-image-wrap');
            const rect = wrap.getBoundingClientRect();
            this.zoom(this.scale + 0.25, rect.left + rect.width / 2, rect.top + rect.height / 2);
            this.showHint(`${Math.round(this.scale * 100)}%`);
        },

        zoomOut: function() {
            const wrap = this.modal.querySelector('.preview-image-wrap');
            const rect = wrap.getBoundingClientRect();
            this.zoom(this.scale - 0.25, rect.left + rect.width / 2, rect.top + rect.height / 2);
            this.showHint(`${Math.round(this.scale * 100)}%`);
        },

        resetZoom: function() {
            this.scale = 1;
            this.translateX = 0;
            this.translateY = 0;
            this.updateTransform();
            this.showHint('100%');
        },

        updateTransform: function() {
            const img = this.modal.querySelector('.preview-image');
            img.style.transform = `translate(${this.translateX}px, ${this.translateY}px) scale(${this.scale})`;
        },

        // 显示提示
        showHint: function(text) {
            const hint = this.modal.querySelector('.preview-hint');
            hint.textContent = text;
            hint.classList.add('show');
            clearTimeout(this.hintTimer);
            this.hintTimer = setTimeout(() => hint.classList.remove('show'), 800);
        },

        // 上一张
        prev: function() {
            if (this.currentIndex > 0) {
                this.goTo(this.currentIndex - 1);
            }
        },

        // 下一张
        next: function() {
            if (this.currentIndex < this.images.length - 1) {
                this.goTo(this.currentIndex + 1);
            }
        },

        // 跳转到指定图片
        goTo: function(index) {
            if (index < 0 || index >= this.images.length) return;
            
            this.currentIndex = index;
            this.resetZoom();
            this.updateImage();
            this.updateUI();
        },

        // 更新图片
        updateImage: function() {
            const img = this.modal.querySelector('.preview-image');
            const downloadBtn = this.modal.querySelector('.preview-download');
            const url = this.images[this.currentIndex];
            
            img.src = url;
            downloadBtn.href = url;
            downloadBtn.download = url.split('/').pop().split('?')[0] || 'image.jpg';
        },

        // 更新UI
        updateUI: function() {
            const counter = this.modal.querySelector('.preview-counter');
            const prevBtn = this.modal.querySelector('.preview-prev');
            const nextBtn = this.modal.querySelector('.preview-next');
            const dotsContainer = this.modal.querySelector('.preview-dots');
            
            // 计数器
            counter.textContent = `${this.currentIndex + 1} / ${this.images.length}`;
            
            // 导航按钮
            prevBtn.disabled = this.currentIndex === 0;
            nextBtn.disabled = this.currentIndex === this.images.length - 1;
            
            // 圆点指示器
            if (this.images.length > 1 && this.images.length <= 10) {
                dotsContainer.classList.remove('hidden');
                dotsContainer.innerHTML = this.images.map((_, i) => 
                    `<div class="preview-dot ${i === this.currentIndex ? 'active' : ''}" onclick="ImagePreview.goTo(${i})"></div>`
                ).join('');
            } else {
                dotsContainer.classList.add('hidden');
            }
        },

        // 打开预览
        open: function(images, startIndex = 0) {
            if (!images) return;
            
            this.init();
            
            // 支持单图或多图
            this.images = Array.isArray(images) ? images.filter(Boolean) : [images];
            if (this.images.length === 0) return;
            
            this.currentIndex = Math.max(0, Math.min(startIndex, this.images.length - 1));
            this.resetZoom();
            this.updateImage();
            this.updateUI();
            
            // 显示模态框
            this.modal.classList.add('show');
            document.body.style.overflow = 'hidden';
            
            requestAnimationFrame(() => {
                this.modal.classList.add('visible');
            });
            
            this.isOpen = true;
        },

        // 关闭预览
        close: function() {
            if (!this.isOpen) return;
            
            this.modal.classList.remove('visible');
            
            setTimeout(() => {
                this.modal.classList.remove('show');
                document.body.style.overflow = '';
                this.isOpen = false;
            }, this.config.animationDuration);
        }
    };

    // 自动初始化
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => ImagePreview.init());
    } else {
        ImagePreview.init();
    }

    // 暴露全局函数
    window.ImagePreview = ImagePreview;
    window.openImagePreview = function(url) { ImagePreview.open(url); };

})(window);
