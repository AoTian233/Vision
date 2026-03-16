/**
 * 侧边面板 JavaScript 组件
 */
const SidePanel = {
    /**
     * 打开面板
     * @param {string} id 面板ID
     */
    open(id) {
        const panel = document.getElementById(id);
        if (panel) {
            panel.classList.add('open');
            document.body.style.overflow = 'hidden';
            
            // 绑定ESC关闭
            this._bindEscClose(id);
            
            // 绑定背景点击关闭
            const backdrop = panel.querySelector('.side-panel-backdrop');
            if (backdrop) {
                backdrop.onclick = () => this.close(id);
            }
        }
    },

    /**
     * 关闭面板
     * @param {string} id 面板ID
     */
    close(id) {
        const panel = document.getElementById(id);
        if (panel) {
            panel.classList.remove('open');
            document.body.style.overflow = '';
            this._unbindEscClose();
        }
    },

    /**
     * 设置面板标题
     * @param {string} id 面板ID
     * @param {string} title 标题
     */
    setTitle(id, title) {
        const panel = document.getElementById(id);
        if (panel) {
            const titleEl = panel.querySelector('.side-panel-title');
            if (titleEl) {
                titleEl.textContent = title;
            }
        }
    },

    /**
     * 设置面板内容
     * @param {string} id 面板ID
     * @param {string} html HTML内容
     */
    setContent(id, html) {
        const panel = document.getElementById(id);
        if (panel) {
            const body = panel.querySelector('.side-panel-body');
            if (body) {
                body.innerHTML = html;
            }
        }
    },

    /**
     * 获取面板内容容器
     * @param {string} id 面板ID
     * @returns {HTMLElement|null}
     */
    getBody(id) {
        const panel = document.getElementById(id);
        return panel ? panel.querySelector('.side-panel-body') : null;
    },

    /**
     * 显示加载状态
     * @param {string} id 面板ID
     */
    showLoading(id) {
        this.setContent(id, `
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">加载中...</span>
                </div>
                <p class="mt-3 text-muted">加载中...</p>
            </div>
        `);
    },

    // 私有方法
    _escHandler: null,

    _bindEscClose(id) {
        this._escHandler = (e) => {
            if (e.key === 'Escape') {
                this.close(id);
            }
        };
        document.addEventListener('keydown', this._escHandler);
    },

    _unbindEscClose() {
        if (this._escHandler) {
            document.removeEventListener('keydown', this._escHandler);
            this._escHandler = null;
        }
    }
};
