<?php
/**
 * 邀请码管理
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
            <h1 class="h3 fw-bold mb-2">邀请码管理</h1>
            <h2 class="h6 fw-medium text-muted mb-0">管理用户注册邀请码</h2>
        </div>
        <div class="mt-3 mt-md-0">
            <button type="button" class="btn btn-alt-success me-2" onclick="InviteCode.batchCreate()">
                <i class="fa fa-magic me-1"></i> 批量生成
            </button>
            <button type="button" class="btn btn-primary" onclick="InviteCode.showCreate()">
                <i class="fa fa-plus me-1"></i> 添加邀请码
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
                <div class="col-md-3">
                    <input type="text" class="form-control" id="keyword" placeholder="搜索邀请码/备注">
                </div>
                <div class="col-md-2">
                    <select class="form-select" id="status">
                        <option value="">全部状态</option>
                        <option value="1">启用</option>
                        <option value="0">禁用</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" id="type">
                        <option value="">全部类型</option>
                        <option value="1">一次性</option>
                        <option value="2">多次使用</option>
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

    <!-- 列表 -->
    <div class="block block-rounded">
        <div class="block-header block-header-default">
            <h3 class="block-title">邀请码列表</h3>
            <div class="block-options">
                <button type="button" class="btn btn-sm btn-alt-secondary" onclick="InviteCode.refresh()">
                    <i class="fa fa-sync"></i>
                </button>
            </div>
        </div>
        <!-- 批量操作栏 -->
        <div id="batchActions" class="d-none bg-body-light border-bottom px-3 py-2">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="text-muted fs-sm">已选 <span id="selectedCount">0</span> 项</span>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-alt-warning" onclick="InviteCode.batchDisable()">
                        <i class="fa fa-ban me-1"></i> 批量禁用
                    </button>
                    <button type="button" class="btn btn-sm btn-alt-danger" onclick="InviteCode.showBatchDeleteConfirm()">
                        <i class="fa fa-trash me-1"></i> 批量删除
                    </button>
                </div>
            </div>
        </div>
        <div class="block-content">
            <div id="tableContainer">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 text-muted">加载中...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 侧边面板 -->
<?php render_side_panel('codePanel', '邀请码', 'lg'); ?>

<!-- 批量生成模态框 -->
<div class="modal fade" id="modal-batch-create" tabindex="-1" role="dialog" aria-labelledby="modal-batch-create" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-popout" role="document">
        <div class="modal-content">
            <div class="block block-rounded block-transparent mb-0">
                <div class="block-header block-header-default">
                    <h3 class="block-title">批量生成邀请码</h3>
                    <div class="block-options">
                        <button type="button" class="btn-block-option" data-bs-dismiss="modal" aria-label="Close">
                            <i class="fa fa-fw fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="block-content fs-sm">
                    <form id="batchCreateForm" onsubmit="InviteCode.submitBatchCreate(event)">
                        <div class="mb-4">
                            <label class="form-label">生成数量</label>
                            <input type="number" class="form-control" name="count" value="10" min="1" max="100" required>
                            <div class="form-text text-muted">一次最多生成100个邀请码</div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">邀请码类型</label>
                            <select class="form-select" name="type">
                                <option value="1">一次性</option>
                                <option value="2">多次使用</option>
                            </select>
                        </div>
                        <div class="mb-4" id="batchMaxUsesGroup" style="display:none;">
                            <label class="form-label">最大使用次数</label>
                            <div class="input-group">
                                <input type="number" class="form-control" name="max_uses" id="batchMaxUsesInput" value="10" min="1">
                                <button type="button" class="btn btn-alt-secondary" onclick="document.getElementById('batchMaxUsesInput').value=99999;this.innerHTML='已设为无限';">
                                    <i class="fa fa-infinity"></i> 无限
                                </button>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-4">
                                <label class="form-label">奖励积分</label>
                                <input type="number" class="form-control" name="reward_points" value="0" min="0">
                            </div>
                            <div class="col-6 mb-4">
                                <label class="form-label">奖励余额</label>
                                <input type="number" step="0.01" class="form-control" name="reward_balance" value="0" min="0">
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">过期时间</label>
                            <input type="datetime-local" class="form-control" name="expire_at">
                            <div class="form-text text-muted">留空表示永不过期</div>
                        </div>
                    </form>
                </div>
                <div class="block-content block-content-full text-end bg-body">
                    <button type="button" class="btn btn-sm btn-alt-secondary" data-bs-dismiss="modal">取消</button>
                    <button type="submit" form="batchCreateForm" class="btn btn-sm btn-primary">
                        <i class="fa fa-magic me-1"></i> 生成
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 使用记录模态框 -->
<div class="modal fade" id="modal-use-logs" tabindex="-1" role="dialog" aria-labelledby="modal-use-logs" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-popout" role="document">
        <div class="modal-content">
            <div class="block block-rounded block-transparent mb-0">
                <div class="block-header block-header-default">
                    <h3 class="block-title">使用记录 - <span id="useLogsCode"></span></h3>
                    <div class="block-options">
                        <button type="button" class="btn-block-option" data-bs-dismiss="modal" aria-label="Close">
                            <i class="fa fa-fw fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="block-content" id="useLogsContent">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status"></div>
                    </div>
                </div>
                <div class="block-content block-content-full text-end bg-body">
                    <button type="button" class="btn btn-sm btn-alt-secondary" data-bs-dismiss="modal">关闭</button>
                </div>
            </div>
        </div>
    </div>
</div>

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
                    <button type="button" class="btn btn-sm btn-danger" id="deleteConfirmBtn" onclick="InviteCode.confirmDelete()">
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
const InviteCode = {
    currentPage: 1,
    pageSize: 20,
    selectedIds: new Set(),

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

    async loadList() {
        const params = new URLSearchParams({
            a: 'list',
            page: this.currentPage,
            limit: this.pageSize,
            keyword: document.getElementById('keyword').value,
            status: document.getElementById('status').value,
            type: document.getElementById('type').value
        });

        try {
            const res = await fetch(`/sanyue/api/invite_codes.php?${params}`);
            const data = await res.json();
            
            if (data.success) {
                this.renderTable(data.data);
            } else {
                this.showError(data.message);
            }
        } catch (e) {
            this.showError('加载失败');
        }
    },

    renderTable(data) {
        const { list, total, page, pages } = data;
        
        let html = `
            <div class="table-responsive">
            <table class="table table-striped table-vcenter">
                <thead>
                    <tr>
                        <th style="width:40px" class="text-center">
                            <input type="checkbox" class="form-check-input" id="selectAll" onchange="InviteCode.toggleSelectAll(this)">
                        </th>
                        <th>邀请码</th>
                        <th class="text-center">类型</th>
                        <th class="text-center">使用情况</th>
                        <th class="text-center d-none d-md-table-cell">奖励</th>
                        <th class="text-center">状态</th>
                        <th class="d-none d-lg-table-cell">过期时间</th>
                        <th class="d-none d-md-table-cell">使用人</th>
                        <th class="text-center" style="width:120px">操作</th>
                    </tr>
                </thead>
                <tbody>
        `;

        if (list.length === 0) {
            html += `<tr><td colspan="9" class="text-center text-muted py-4">暂无数据</td></tr>`;
        } else {
            list.forEach(item => {
                const typeBadge = item.type == 1 
                    ? '<span class="badge bg-info">一次性</span>'
                    : '<span class="badge bg-primary">多次</span>';
                const statusBadge = item.status == 1 
                    ? '<span class="badge bg-success">启用</span>'
                    : '<span class="badge bg-danger">禁用</span>';
                const isChecked = this.selectedIds.has(item.id) ? 'checked' : '';
                const expireText = item.expire_at ? item.expire_at : '永不过期';
                const isExpired = item.expire_at && new Date(item.expire_at) < new Date();
                
                html += `
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input item-checkbox" value="${item.id}" ${isChecked} onchange="InviteCode.toggleSelect(this)">
                        </td>
                        <td>
                            <div class="fw-semibold font-monospace">${this.escape(item.code)}</div>
                            <div class="text-muted fs-sm">${this.escape(item.remark || '-')}</div>
                        </td>
                        <td class="text-center">${typeBadge}</td>
                        <td class="text-center">
                            ${item.type == 2 && item.max_uses >= 9999 
                                ? `<span>${item.used_count}</span> / <span class="text-muted">∞</span>`
                                : `<span class="${item.used_count >= item.max_uses ? 'text-danger' : ''}">${item.used_count}</span> / ${item.max_uses}`
                            }
                        </td>
                        <td class="text-center d-none d-md-table-cell">
                            <div class="fs-sm">${item.reward_points}积分</div>
                            <div class="fs-sm text-muted">¥${parseFloat(item.reward_balance).toFixed(2)}</div>
                        </td>
                        <td class="text-center">
                            <a href="javascript:void(0)" onclick="InviteCode.toggleStatus(${item.id}, ${item.status})">
                                ${statusBadge}
                            </a>
                            ${isExpired ? '<br><span class="badge bg-secondary">已过期</span>' : ''}
                        </td>
                        <td class="d-none d-lg-table-cell fs-sm">${expireText}</td>
                        <td class="d-none d-md-table-cell">
                            ${item.used_count == 0 
                                ? '<span class="text-muted">-</span>' 
                                : (item.type == 1 
                                    ? `<span class="fs-sm">${this.escape(item.used_by_username || '-')}</span>`
                                    : `<a href="javascript:void(0)" class="text-primary fs-sm" onclick="InviteCode.showUseLogs(${item.id}, '${this.escape(item.code)}')">${item.used_count}人使用 <i class="fa fa-external-link-alt fa-xs"></i></a>`
                                )
                            }
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-sm btn-alt-secondary" onclick="InviteCode.copy('${item.code}')" title="复制">
                                    <i class="fa fa-copy"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-alt-primary" onclick="InviteCode.showEdit(${item.id})" title="编辑">
                                    <i class="fa fa-pencil-alt"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-alt-danger" onclick="InviteCode.delete(${item.id})" title="删除">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
        }

        html += '</tbody></table></div>';
        html += this.renderPagination(page, pages, total);

        document.getElementById('tableContainer').innerHTML = html;
        this.updateSelectAllState();
    },

    renderPagination(current, total, count) {
        let html = `
            <nav class="d-flex flex-wrap justify-content-between align-items-center mt-4 gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="text-muted fs-sm">共 ${count} 条记录</span>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted fs-sm">每页</span>
                        <select class="form-select form-select-sm" style="width:auto" onchange="InviteCode.changePageSize(this.value)">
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
            html += `<li class="page-item ${current <= 1 ? 'disabled' : ''}">
                <a class="page-link" href="javascript:void(0)" onclick="InviteCode.goPage(${current - 1})">上一页</a>
            </li>`;

            const start = Math.max(1, current - 2);
            const end = Math.min(total, current + 2);
            
            if (start > 1) {
                html += `<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="InviteCode.goPage(1)">1</a></li>`;
                if (start > 2) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }

            for (let i = start; i <= end; i++) {
                html += `<li class="page-item ${i === current ? 'active' : ''}">
                    <a class="page-link" href="javascript:void(0)" onclick="InviteCode.goPage(${i})">${i}</a>
                </li>`;
            }

            if (end < total) {
                if (end < total - 1) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                html += `<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="InviteCode.goPage(${total})">${total}</a></li>`;
            }

            html += `<li class="page-item ${current >= total ? 'disabled' : ''}">
                <a class="page-link" href="javascript:void(0)" onclick="InviteCode.goPage(${current + 1})">下一页</a>
            </li>`;
            html += '</ul>';
        }
        
        html += '</nav>';
        return html;
    },

    // 选择相关
    toggleSelectAll(checkbox) {
        document.querySelectorAll('.item-checkbox').forEach(cb => {
            cb.checked = checkbox.checked;
            const id = parseInt(cb.value);
            checkbox.checked ? this.selectedIds.add(id) : this.selectedIds.delete(id);
        });
        this.updateBatchActions();
    },

    toggleSelect(checkbox) {
        const id = parseInt(checkbox.value);
        checkbox.checked ? this.selectedIds.add(id) : this.selectedIds.delete(id);
        this.updateSelectAllState();
        this.updateBatchActions();
    },

    updateSelectAllState() {
        const allCheckbox = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('.item-checkbox');
        if (!allCheckbox || checkboxes.length === 0) return;
        
        const checkedCount = document.querySelectorAll('.item-checkbox:checked').length;
        allCheckbox.checked = checkedCount === checkboxes.length;
        allCheckbox.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
    },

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

    goPage(page) {
        this.currentPage = page;
        this.loadList();
    },

    changePageSize(size) {
        this.pageSize = parseInt(size);
        this.currentPage = 1;
        this.loadList();
    },

    refresh() {
        this.loadList();
    },

    showCreate() {
        SidePanel.setTitle('codePanel', '添加邀请码');
        SidePanel.setContent('codePanel', this.getFormHtml());
        SidePanel.open('codePanel');
    },

    async showEdit(id) {
        SidePanel.setTitle('codePanel', '编辑邀请码');
        SidePanel.showLoading('codePanel');
        SidePanel.open('codePanel');

        try {
            const res = await fetch(`/sanyue/api/invite_codes.php?a=get&id=${id}`);
            const data = await res.json();
            
            if (data.success) {
                SidePanel.setContent('codePanel', this.getFormHtml(data.data));
            } else {
                SidePanel.setContent('codePanel', `<div class="alert alert-danger">${data.message}</div>`);
            }
        } catch (e) {
            SidePanel.setContent('codePanel', '<div class="alert alert-danger">加载失败</div>');
        }
    },

    getFormHtml(item = null) {
        const isEdit = item !== null;
        const expireAt = item?.expire_at ? item.expire_at.slice(0, 16) : '';
        
        return `
            <form id="codeForm" onsubmit="InviteCode.save(event)">
                <input type="hidden" name="id" value="${item?.id || ''}">
                
                <div class="mb-3">
                    <label class="form-label">邀请码 ${isEdit ? '' : '<span class="text-danger">*</span>'}</label>
                    <div class="input-group">
                        <input type="text" class="form-control font-monospace" name="code" id="codeInput" 
                               value="${this.escape(item?.code || '')}" ${isEdit ? 'readonly' : 'required'}
                               placeholder="留空自动生成">
                        ${!isEdit ? '<button type="button" class="btn btn-alt-secondary" onclick="InviteCode.generateCode()"><i class="fa fa-random"></i></button>' : ''}
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">类型</label>
                        <select class="form-select" name="type" id="typeSelect" onchange="InviteCode.onTypeChange()">
                            <option value="1" ${item?.type != 2 ? 'selected' : ''}>一次性</option>
                            <option value="2" ${item?.type == 2 ? 'selected' : ''}>多次使用</option>
                        </select>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label">最大使用次数</label>
                        <div class="input-group">
                            <input type="number" class="form-control" name="max_uses" id="maxUsesInput" 
                                   value="${item?.max_uses || 1}" min="1" ${item?.type != 2 ? 'readonly' : ''}>
                            <button type="button" class="btn btn-alt-secondary ${item?.type != 2 ? 'd-none' : ''}" id="infiniteBtn" 
                                    onclick="document.getElementById('maxUsesInput').value=99999;">
                                <i class="fa fa-infinity"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">奖励积分</label>
                        <input type="number" class="form-control" name="reward_points" value="${item?.reward_points || 0}" min="0">
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label">奖励余额</label>
                        <input type="number" step="0.01" class="form-control" name="reward_balance" value="${item?.reward_balance || '0.00'}" min="0">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">过期时间</label>
                    <input type="datetime-local" class="form-control" name="expire_at" value="${expireAt}">
                    <div class="form-text text-muted">留空表示永不过期</div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">状态</label>
                    <select class="form-select" name="status">
                        <option value="1" ${item?.status != 0 ? 'selected' : ''}>启用</option>
                        <option value="0" ${item?.status == 0 ? 'selected' : ''}>禁用</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">备注</label>
                    <input type="text" class="form-control" name="remark" value="${this.escape(item?.remark || '')}" placeholder="可选">
                </div>
                
                ${isEdit ? `
                <div class="row text-muted fs-sm mb-3">
                    <div class="col-6">已使用：${item?.used_count || 0} 次</div>
                    <div class="col-6">创建时间：${item?.created_at || '-'}</div>
                </div>
                ` : ''}
                
                <div class="side-panel-footer mt-4">
                    <button type="button" class="btn btn-alt-secondary" onclick="SidePanel.close('codePanel')">取消</button>
                    <button type="submit" class="btn btn-primary">保存</button>
                </div>
            </form>
        `;
    },

    onTypeChange() {
        const type = document.getElementById('typeSelect').value;
        const maxUsesInput = document.getElementById('maxUsesInput');
        const infiniteBtn = document.getElementById('infiniteBtn');
        if (type == 1) {
            maxUsesInput.value = 1;
            maxUsesInput.readOnly = true;
            if (infiniteBtn) infiniteBtn.classList.add('d-none');
        } else {
            maxUsesInput.readOnly = false;
            if (infiniteBtn) infiniteBtn.classList.remove('d-none');
        }
    },

    generateCode() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        let code = '';
        for (let i = 0; i < 8; i++) {
            code += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById('codeInput').value = code;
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
            const res = await fetch(`/sanyue/api/invite_codes.php?a=${isEdit ? 'update' : 'create'}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await res.json();

            if (result.success) {
                SidePanel.close('codePanel');
                this.loadList();
                this.showToast(result.message, 'success');
            } else {
                this.showToast(result.message, 'danger');
            }
        } catch (e) {
            this.showToast('操作失败', 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '保存';
        }
    },

    batchCreate() {
        // 打开模态框
        const modal = new bootstrap.Modal(document.getElementById('modal-batch-create'));
        modal.show();
        
        // 绑定类型切换事件
        const typeSelect = document.querySelector('#batchCreateForm select[name="type"]');
        const maxUsesGroup = document.getElementById('batchMaxUsesGroup');
        typeSelect.onchange = function() {
            maxUsesGroup.style.display = this.value == 2 ? 'block' : 'none';
        };
    },

    async submitBatchCreate(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);
        
        const btn = form.closest('.modal-content').querySelector('button[type="submit"]');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> 生成中...';

        try {
            const res = await fetch('/sanyue/api/invite_codes.php?a=batch_create', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await res.json();

            if (result.success) {
                bootstrap.Modal.getInstance(document.getElementById('modal-batch-create')).hide();
                this.loadList();
                this.showToast(result.message, 'success');
            } else {
                this.showToast(result.message, 'danger');
            }
        } catch (e) {
            this.showToast('生成失败', 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    },

    async delete(id) {
        this.pendingDeleteId = id;
        this.pendingDeleteType = 'single';
        document.getElementById('deleteConfirmText').textContent = '确定要删除该邀请码吗？此操作不可恢复！';
        const modal = new bootstrap.Modal(document.getElementById('modal-delete-confirm'));
        modal.show();
    },

    showBatchDeleteConfirm() {
        if (this.selectedIds.size === 0) return;
        this.pendingDeleteType = 'batch';
        document.getElementById('deleteConfirmText').textContent = `确定要删除选中的 ${this.selectedIds.size} 个邀请码吗？此操作不可恢复！`;
        const modal = new bootstrap.Modal(document.getElementById('modal-delete-confirm'));
        modal.show();
    },

    async confirmDelete() {
        const btn = document.getElementById('deleteConfirmBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> 删除中...';

        try {
            let res;
            if (this.pendingDeleteType === 'single') {
                res = await fetch('/sanyue/api/invite_codes.php?a=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: this.pendingDeleteId })
                });
                this.selectedIds.delete(this.pendingDeleteId);
            } else {
                res = await fetch('/sanyue/api/invite_codes.php?a=batch_delete', {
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

    async toggleStatus(id, currentStatus) {
        try {
            const res = await fetch('/sanyue/api/invite_codes.php?a=toggle_status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            });
            const result = await res.json();

            if (result.success) {
                this.loadList();
                this.showToast(result.message, 'success');
            } else {
                this.showToast(result.message, 'danger');
            }
        } catch (e) {
            this.showToast('操作失败', 'danger');
        }
    },

    async batchDisable() {
        if (this.selectedIds.size === 0) return;
        if (!confirm(`确定要禁用选中的 ${this.selectedIds.size} 个邀请码吗？`)) return;

        try {
            const res = await fetch('/sanyue/api/invite_codes.php?a=batch_status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ids: Array.from(this.selectedIds), status: 0 })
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
            this.showToast('操作失败', 'danger');
        }
    },

    copy(code) {
        navigator.clipboard.writeText(code).then(() => {
            this.showToast('已复制到剪贴板', 'success');
        }).catch(() => {
            // 降级方案
            const input = document.createElement('input');
            input.value = code;
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            document.body.removeChild(input);
            this.showToast('已复制到剪贴板', 'success');
        });
    },

    async showUseLogs(id, code) {
        document.getElementById('useLogsCode').textContent = code;
        document.getElementById('useLogsContent').innerHTML = `
            <div class="text-center py-4">
                <div class="spinner-border text-primary" role="status"></div>
            </div>
        `;
        
        const modal = new bootstrap.Modal(document.getElementById('modal-use-logs'));
        modal.show();

        try {
            const res = await fetch(`/sanyue/api/invite_codes.php?a=use_logs&id=${id}`);
            const data = await res.json();
            
            if (data.success && data.data.length > 0) {
                let html = `
                    <div class="table-responsive">
                        <table class="table table-sm table-vcenter">
                            <thead>
                                <tr>
                                    <th>用户</th>
                                    <th>IP</th>
                                    <th>使用时间</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                data.data.forEach(log => {
                    html += `
                        <tr>
                            <td>
                                <span class="fw-semibold">${this.escape(log.username || '-')}</span>
                                <span class="text-muted fs-sm">(ID:${log.user_id})</span>
                            </td>
                            <td class="fs-sm text-muted">${this.escape(log.ip || '-')}</td>
                            <td class="fs-sm">${log.created_at}</td>
                        </tr>
                    `;
                });
                html += '</tbody></table></div>';
                document.getElementById('useLogsContent').innerHTML = html;
            } else {
                document.getElementById('useLogsContent').innerHTML = `
                    <div class="text-center text-muted py-4">暂无使用记录</div>
                `;
            }
        } catch (e) {
            document.getElementById('useLogsContent').innerHTML = `
                <div class="alert alert-danger">加载失败</div>
            `;
        }
    },

    showError(msg) {
        document.getElementById('tableContainer').innerHTML = `<div class="alert alert-danger">${msg}</div>`;
    },

    showToast(message, type = 'info') {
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
    },

    escape(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
};

document.addEventListener('DOMContentLoaded', () => InviteCode.init());
</script>

<?php include 'layout/footer.php'; ?>
