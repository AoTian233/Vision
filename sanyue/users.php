<?php
/**
 * 用户列表
 */
require_once 'common/init.php';
require_login();

include 'layout/header.php';
include 'layout/components/side-panel.php';
?>

<!-- 侧边面板CSS -->
<link rel="stylesheet" href="/sanyue/assets/css/side-panel.css">

<!-- Hero -->
<div class="content">
    <div class="d-flex flex-column flex-md-row justify-content-md-between align-items-md-center py-2 text-center text-md-start">
        <div class="flex-grow-1 mb-1 mb-md-0">
            <h1 class="h3 fw-bold mb-2">用户管理</h1>
            <h2 class="h6 fw-medium text-muted mb-0">管理前台注册用户</h2>
        </div>
        <div class="mt-3 mt-md-0">
            <button type="button" class="btn btn-primary" onclick="UserManager.showCreate()">
                <i class="fa fa-plus me-1"></i> 添加用户
            </button>
        </div>
    </div>
</div>

<!-- Page Content -->
<div class="content">
    <!-- 搜索筛选 -->
    <div class="block block-rounded">
        <div class="block-content block-content-full">
            <form id="searchForm" class="row g-3">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa fa-search"></i></span>
                        <input type="text" class="form-control" id="keyword" name="keyword" placeholder="搜索用户名/昵称/邮箱/手机号">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="status" name="status">
                        <option value="">全部状态</option>
                        <option value="1">正常</option>
                        <option value="0">禁用</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-alt-primary w-100">
                        <i class="fa fa-filter me-1"></i> 筛选
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 用户列表 -->
    <div class="block block-rounded">
        <div class="block-header block-header-default">
            <h3 class="block-title">用户列表</h3>
            <div class="block-options d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-alt-secondary" onclick="UserManager.refresh()">
                    <i class="fa fa-sync"></i>
                </button>
            </div>
        </div>
        <!-- 批量操作栏 -->
        <div id="batchActions" class="d-none bg-body-light border-bottom px-3 py-2">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="text-muted fs-sm">已选 <span id="selectedCount">0</span> 项</span>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-alt-warning" onclick="UserManager.batchDisable()">
                        <i class="fa fa-ban me-1"></i> <span class="d-none d-sm-inline">批量</span>禁用
                    </button>
                    <button type="button" class="btn btn-sm btn-alt-success" onclick="UserManager.batchEnable()">
                        <i class="fa fa-check me-1"></i> <span class="d-none d-sm-inline">批量</span>启用
                    </button>
                    <button type="button" class="btn btn-sm btn-alt-danger" onclick="UserManager.batchDelete()">
                        <i class="fa fa-trash me-1"></i> <span class="d-none d-sm-inline">批量</span>删除
                    </button>
                </div>
            </div>
        </div>
        <div class="block-content">
            <div id="userTableContainer">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 text-muted">加载中...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 用户编辑侧边面板 -->
<?php render_side_panel('userPanel', '用户信息', 'lg'); ?>

<!-- 删除确认模态框 -->
<div class="modal fade" id="modal-delete-confirm" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-popout" role="document">
        <div class="modal-content">
            <div class="block block-rounded block-transparent mb-0">
                <div class="block-header block-header-default">
                    <h3 class="block-title">确认删除</h3>
                    <div class="block-options">
                        <button type="button" class="btn-block-option" data-bs-dismiss="modal" aria-label="Close">
                            <i class="fa fa-fw fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="block-content fs-sm">
                    <p id="deleteConfirmText">确定要删除吗？此操作不可恢复！</p>
                </div>
                <div class="block-content block-content-full text-end bg-body">
                    <button type="button" class="btn btn-sm btn-alt-secondary" data-bs-dismiss="modal">取消</button>
                    <button type="button" class="btn btn-sm btn-danger" id="deleteConfirmBtn" onclick="UserManager.confirmDelete()">
                        <i class="fa fa-trash me-1"></i> 删除
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 侧边面板JS -->
<script src="/sanyue/assets/js/side-panel.js"></script>

<script>
const UserManager = {
    currentPage: 1,
    pageSize: 20,
    selectedIds: new Set(),
    pendingDeleteId: null,
    pendingDeleteType: null, // 'single' or 'batch'

    init() {
        this.bindEvents();
        this.loadList();
    },

    bindEvents() {
        document.getElementById('searchForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.currentPage = 1;
            this.loadList();
        });
    },

    // 更新批量操作按钮显示状态
    updateBatchActions() {
        const batchActions = document.getElementById('batchActions');
        const selectedCount = document.getElementById('selectedCount');
        if (this.selectedIds.size > 0) {
            batchActions.classList.remove('d-none');
            selectedCount.textContent = this.selectedIds.size;
        } else {
            batchActions.classList.add('d-none');
        }
    },

    // 全选/取消全选
    toggleSelectAll(checkbox) {
        const checkboxes = document.querySelectorAll('.user-checkbox');
        checkboxes.forEach(cb => {
            cb.checked = checkbox.checked;
            const id = parseInt(cb.value);
            if (checkbox.checked) {
                this.selectedIds.add(id);
            } else {
                this.selectedIds.delete(id);
            }
        });
        this.updateBatchActions();
    },

    // 单个选择
    toggleSelect(checkbox) {
        const id = parseInt(checkbox.value);
        if (checkbox.checked) {
            this.selectedIds.add(id);
        } else {
            this.selectedIds.delete(id);
        }
        // 更新全选框状态
        const allCheckbox = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('.user-checkbox');
        const checkedCount = document.querySelectorAll('.user-checkbox:checked').length;
        allCheckbox.checked = checkedCount === checkboxes.length && checkboxes.length > 0;
        allCheckbox.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
        this.updateBatchActions();
    },

    // 修改每页条数
    changePageSize(size) {
        this.pageSize = parseInt(size);
        this.currentPage = 1;
        this.loadList();
    },

    async loadList() {
        const keyword = document.getElementById('keyword').value;
        const status = document.getElementById('status').value;
        
        const params = new URLSearchParams({
            a: 'list',
            page: this.currentPage,
            limit: this.pageSize,
            keyword: keyword,
            status: status
        });

        try {
            const res = await fetch(`/sanyue/api/users.php?${params}`);
            const data = await res.json();
            
            if (data.success) {
                this.renderTable(data.data);
            } else {
                this.showError(data.message);
            }
        } catch (e) {
            this.showError('加载失败，请重试');
        }
    },

    renderTable(data) {
        const { list, total, page, pages } = data;
        
        // 清空当前页的选择（保留跨页选择）
        const currentPageIds = list.map(u => u.id);
        
        let html = `
            <div class="table-responsive">
            <table class="table table-striped table-vcenter">
                <thead>
                    <tr>
                        <th style="width:40px" class="text-center">
                            <input type="checkbox" class="form-check-input" id="selectAll" onchange="UserManager.toggleSelectAll(this)">
                        </th>
                        <th style="width:60px">ID</th>
                        <th>用户信息</th>
                        <th class="d-none d-lg-table-cell">联系方式</th>
                        <th class="text-center d-none d-md-table-cell" style="width:100px">余额/积分</th>
                        <th class="text-center" style="width:70px">状态</th>
                        <th class="d-none d-xl-table-cell" style="width:150px">最后登录</th>
                        <th class="text-center" style="width:100px">操作</th>
                    </tr>
                </thead>
                <tbody>
        `;

        if (list.length === 0) {
            html += `<tr><td colspan="8" class="text-center text-muted py-4">暂无数据</td></tr>`;
        } else {
            list.forEach(user => {
                const statusBadge = user.status == 1 
                    ? '<span class="badge bg-success">正常</span>'
                    : '<span class="badge bg-danger">禁用</span>';
                
                const avatar = user.avatar || '/sanyue/assets/media/avatars/avatar0.jpg';
                const isChecked = this.selectedIds.has(user.id) ? 'checked' : '';
                
                html += `
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input user-checkbox" value="${user.id}" ${isChecked} onchange="UserManager.toggleSelect(this)">
                        </td>
                        <td class="fw-semibold">${user.id}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <img class="img-avatar img-avatar32 me-2" src="${avatar}" alt="">
                                <div>
                                    <div class="fw-semibold">${this.escape(user.username)}</div>
                                    <div class="text-muted fs-sm">${this.escape(user.nickname || '-')}</div>
                                    <div class="d-lg-none fs-sm text-muted">${this.escape(user.phone || user.email || '')}</div>
                                </div>
                            </div>
                        </td>
                        <td class="d-none d-lg-table-cell">
                            <div class="fs-sm">${this.escape(user.email || '-')}</div>
                            <div class="fs-sm text-muted">${this.escape(user.phone || '-')}</div>
                        </td>
                        <td class="text-center d-none d-md-table-cell">
                            <div class="fs-sm">¥${parseFloat(user.balance || 0).toFixed(2)}</div>
                            <div class="fs-sm text-muted">${user.points || 0}积分</div>
                        </td>
                        <td class="text-center">
                            <a href="javascript:void(0)" onclick="UserManager.toggleStatus(${user.id})">${statusBadge}</a>
                        </td>
                        <td class="d-none d-xl-table-cell">
                            <div class="fs-sm">${user.last_login || '从未登录'}</div>
                            <div class="fs-sm text-muted">${this.escape(user.last_ip || '-')}</div>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-sm btn-alt-primary" onclick="UserManager.showEdit(${user.id})" title="编辑">
                                    <i class="fa fa-pencil-alt"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-alt-danger d-none d-sm-inline-block" onclick="UserManager.showDeleteConfirm(${user.id})" title="删除">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
        }

        html += '</tbody></table></div>';

        // 分页
        html += this.renderPagination(page, pages, total);

        document.getElementById('userTableContainer').innerHTML = html;
        
        // 更新全选框状态
        this.updateSelectAllState();
    },

    // 更新全选框状态
    updateSelectAllState() {
        const allCheckbox = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('.user-checkbox');
        if (!allCheckbox || checkboxes.length === 0) return;
        
        const checkedCount = document.querySelectorAll('.user-checkbox:checked').length;
        allCheckbox.checked = checkedCount === checkboxes.length;
        allCheckbox.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
        this.updateBatchActions();
    },

    renderPagination(current, total, count) {
        let html = `
            <nav class="d-flex flex-wrap justify-content-between align-items-center mt-4 gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="text-muted fs-sm">共 ${count} 条记录</span>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted fs-sm">每页</span>
                        <select class="form-select form-select-sm" style="width:auto" onchange="UserManager.changePageSize(this.value)">
                            <option value="10" ${this.pageSize == 10 ? 'selected' : ''}>10</option>
                            <option value="20" ${this.pageSize == 20 ? 'selected' : ''}>20</option>
                            <option value="50" ${this.pageSize == 50 ? 'selected' : ''}>50</option>
                            <option value="100" ${this.pageSize == 100 ? 'selected' : ''}>100</option>
                        </select>
                        <span class="text-muted fs-sm">条</span>
                    </div>
                </div>
        `;
        
        if (total > 1) {
            html += `<ul class="pagination pagination-sm mb-0">`;

            // 上一页
            html += `<li class="page-item ${current <= 1 ? 'disabled' : ''}">
                <a class="page-link" href="javascript:void(0)" onclick="UserManager.goPage(${current - 1})">上一页</a>
            </li>`;

            // 页码
            const start = Math.max(1, current - 2);
            const end = Math.min(total, current + 2);
            
            if (start > 1) {
                html += `<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="UserManager.goPage(1)">1</a></li>`;
                if (start > 2) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }

            for (let i = start; i <= end; i++) {
                html += `<li class="page-item ${i === current ? 'active' : ''}">
                    <a class="page-link" href="javascript:void(0)" onclick="UserManager.goPage(${i})">${i}</a>
                </li>`;
            }

            if (end < total) {
                if (end < total - 1) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                html += `<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="UserManager.goPage(${total})">${total}</a></li>`;
            }

            // 下一页
            html += `<li class="page-item ${current >= total ? 'disabled' : ''}">
                <a class="page-link" href="javascript:void(0)" onclick="UserManager.goPage(${current + 1})">下一页</a>
            </li>`;

            html += '</ul>';
        }
        
        html += '</nav>';
        return html;
    },

    goPage(page) {
        this.currentPage = page;
        this.loadList();
    },

    refresh() {
        this.loadList();
    },

    showCreate() {
        SidePanel.setTitle('userPanel', '添加用户');
        SidePanel.setContent('userPanel', this.getFormHtml());
        SidePanel.open('userPanel');
    },

    async showEdit(id) {
        SidePanel.setTitle('userPanel', '编辑用户');
        SidePanel.showLoading('userPanel');
        SidePanel.open('userPanel');

        try {
            const res = await fetch(`/sanyue/api/users.php?a=get&id=${id}`);
            const data = await res.json();
            
            if (data.success) {
                SidePanel.setContent('userPanel', this.getFormHtml(data.data));
            } else {
                SidePanel.setContent('userPanel', `<div class="alert alert-danger">${data.message}</div>`);
            }
        } catch (e) {
            SidePanel.setContent('userPanel', '<div class="alert alert-danger">加载失败</div>');
        }
    },

    getFormHtml(user = null) {
        const isEdit = user !== null;
        return `
            <form id="userForm" onsubmit="UserManager.save(event)">
                <input type="hidden" name="id" value="${user?.id || ''}">
                
                <div class="mb-3">
                    <label class="form-label">用户名 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="username" value="${this.escape(user?.username || '')}" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">密码 ${isEdit ? '' : '<span class="text-danger">*</span>'}</label>
                    <input type="password" class="form-control" name="password" ${isEdit ? '' : 'required'} placeholder="${isEdit ? '留空则不修改' : '请输入密码'}">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">昵称</label>
                    <input type="text" class="form-control" name="nickname" value="${this.escape(user?.nickname || '')}">
                </div>
                
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">邮箱</label>
                        <input type="email" class="form-control" name="email" value="${this.escape(user?.email || '')}">
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label">手机号</label>
                        <input type="text" class="form-control" name="phone" value="${this.escape(user?.phone || '')}">
                    </div>
                </div>
                
                ${isEdit ? `
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">余额</label>
                        <input type="number" step="0.01" class="form-control" name="balance" value="${user?.balance || 0}">
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label">积分</label>
                        <input type="number" class="form-control" name="points" value="${user?.points || 0}">
                    </div>
                </div>
                ` : ''}
                
                <div class="mb-3">
                    <label class="form-label">状态</label>
                    <select class="form-select" name="status">
                        <option value="1" ${user?.status != 0 ? 'selected' : ''}>正常</option>
                        <option value="0" ${user?.status == 0 ? 'selected' : ''}>禁用</option>
                    </select>
                </div>
                
                ${isEdit ? `
                <div class="mb-3">
                    <label class="form-label">邀请码</label>
                    <input type="text" class="form-control" value="${this.escape(user?.invite_code || '')}" readonly>
                </div>
                
                <div class="row text-muted fs-sm">
                    <div class="col-6">注册时间：${user?.created_at || '-'}</div>
                    <div class="col-6">最后登录：${user?.last_login || '从未登录'}</div>
                </div>
                ` : ''}
                
                <div class="side-panel-footer mt-4">
                    <button type="button" class="btn btn-alt-secondary" onclick="SidePanel.close('userPanel')">取消</button>
                    <button type="submit" class="btn btn-primary">保存</button>
                </div>
            </form>
        `;
    },

    async save(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);
        const isEdit = !!data.id;

        const btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> 保存中...';

        try {
            const res = await fetch(`/sanyue/api/users.php?a=${isEdit ? 'update' : 'create'}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await res.json();

            if (result.success) {
                SidePanel.close('userPanel');
                this.loadList();
                this.showToast(result.message, 'success');
            } else {
                this.showToast(result.message, 'danger');
            }
        } catch (e) {
            this.showToast('操作失败，请重试', 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '保存';
        }
    },

    async toggleStatus(id) {
        try {
            const res = await fetch('/sanyue/api/users.php?a=toggle_status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            });
            const data = await res.json();

            if (data.success) {
                this.loadList();
                this.showToast(data.message, 'success');
            } else {
                this.showToast(data.message, 'danger');
            }
        } catch (e) {
            this.showToast('操作失败', 'danger');
        }
    },

    // 显示单个删除确认
    showDeleteConfirm(id) {
        this.pendingDeleteId = id;
        this.pendingDeleteType = 'single';
        document.getElementById('deleteConfirmText').textContent = '确定要删除该用户吗？此操作不可恢复！';
        const modal = new bootstrap.Modal(document.getElementById('modal-delete-confirm'));
        modal.show();
    },

    // 显示批量删除确认
    showBatchDeleteConfirm() {
        if (this.selectedIds.size === 0) return;
        this.pendingDeleteType = 'batch';
        document.getElementById('deleteConfirmText').textContent = `确定要删除选中的 ${this.selectedIds.size} 个用户吗？此操作不可恢复！`;
        const modal = new bootstrap.Modal(document.getElementById('modal-delete-confirm'));
        modal.show();
    },

    // 确认删除
    async confirmDelete() {
        const btn = document.getElementById('deleteConfirmBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> 删除中...';

        try {
            let res;
            if (this.pendingDeleteType === 'single') {
                res = await fetch('/sanyue/api/users.php?a=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: this.pendingDeleteId })
                });
                this.selectedIds.delete(this.pendingDeleteId);
            } else {
                res = await fetch('/sanyue/api/users.php?a=batch_delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ids: Array.from(this.selectedIds) })
                });
                this.selectedIds.clear();
            }
            
            const result = await res.json();
            bootstrap.Modal.getInstance(document.getElementById('modal-delete-confirm')).hide();
            
            if (result.success) {
                this.loadList();
                this.showToast(result.message, 'success');
            } else {
                this.showToast(result.message, 'danger');
            }
        } catch (e) {
            this.showToast('删除失败', 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-trash me-1"></i> 删除';
        }
    },

    // 批量禁用
    async batchDisable() {
        if (this.selectedIds.size === 0) return;
        await this.batchAction('batch_status', { ids: Array.from(this.selectedIds), status: 0 }, '批量禁用');
    },

    // 批量启用
    async batchEnable() {
        if (this.selectedIds.size === 0) return;
        await this.batchAction('batch_status', { ids: Array.from(this.selectedIds), status: 1 }, '批量启用');
    },

    // 批量删除
    batchDelete() {
        this.showBatchDeleteConfirm();
    },

    // 执行批量操作
    async batchAction(action, data, actionName) {
        try {
            const res = await fetch(`/sanyue/api/users.php?a=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await res.json();

            if (result.success) {
                this.selectedIds.clear();
                this.loadList();
                this.showToast(result.message, 'success');
            } else {
                this.showToast(result.message, 'danger');
            }
        } catch (e) {
            this.showToast(`${actionName}失败`, 'danger');
        }
    },

    showError(msg) {
        document.getElementById('userTableContainer').innerHTML = `
            <div class="alert alert-danger">${msg}</div>
        `;
    },

    showToast(message, type = 'info') {
        // 创建 toast 容器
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
        toast.innerHTML = `
            ${message}
            <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
        `;
        container.appendChild(toast);

        // 3秒后自动消失
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 150);
        }, 3000);
    },

    escape(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
};

// 初始化
document.addEventListener('DOMContentLoaded', () => UserManager.init());
</script>

<?php include 'layout/footer.php'; ?>
