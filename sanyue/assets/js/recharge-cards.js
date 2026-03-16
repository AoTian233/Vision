const RechargeCard = {
    currentPage: 1,
    pageSize: 20,
    selectedIds: new Set(),
    deleteType: null,
    deleteId: null,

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
            card_type: document.getElementById('card_type').value
        });

        try {
            const res = await fetch(`/sanyue/api/recharge_cards.php?${params}`);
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
        const typeLabels = { 1: '余额卡', 2: '积分卡', 3: '混合卡' };
        const typeBadges = { 1: 'bg-success', 2: 'bg-info', 3: 'bg-primary' };
        const useTypeLabels = { 1: '一次性', 2: '多次(每人一次)', 3: '多次(不限)' };
        const statusLabels = { 0: '未使用', 1: '已用完', 2: '已禁用' };
        const statusBadges = { 0: 'bg-success', 1: 'bg-secondary', 2: 'bg-danger' };

        let html = `
            <div class="table-responsive">
            <table class="table table-striped table-vcenter">
                <thead>
                    <tr>
                        <th style="width:40px" class="text-center">
                            <input type="checkbox" class="form-check-input" id="selectAll" onchange="RechargeCard.toggleSelectAll(this)">
                        </th>
                        <th>卡密号</th>
                        <th class="text-center">类型</th>
                        <th class="text-center">面值</th>
                        <th class="text-center">使用次数</th>
                        <th class="text-center">状态</th>
                        <th class="d-none d-lg-table-cell">过期时间</th>
                        <th class="d-none d-md-table-cell">使用者</th>
                        <th class="text-center" style="width:120px">操作</th>
                    </tr>
                </thead>
                <tbody>`;

        if (list.length === 0) {
            html += `<tr><td colspan="9" class="text-center text-muted py-4">暂无数据</td></tr>`;
        } else {
            list.forEach(item => {
                const isChecked = this.selectedIds.has(item.id) ? 'checked' : '';
                const expireText = item.expire_at ? item.expire_at : '永不过期';
                const isExpired = item.expire_at && new Date(item.expire_at) < new Date();
                const usedCount = item.used_count || 0;
                const maxUses = item.max_uses || 1;
                const useType = item.use_type || 1;
                
                let valueText = '';
                if (item.card_type == 1) valueText = `¥${parseFloat(item.balance).toFixed(2)}`;
                else if (item.card_type == 2) valueText = `${item.points}积分`;
                else valueText = `¥${parseFloat(item.balance).toFixed(2)} + ${item.points}积分`;
                
                // 使用者显示
                let usedByHtml = '-';
                if (usedCount > 0) {
                    if (useType == 1) {
                        usedByHtml = `${this.escape(item.used_by_username || '-')}`;
                    } else {
                        usedByHtml = `<a href="javascript:void(0)" onclick="RechargeCard.showUseLogs(${item.id})" class="text-primary">${usedCount}人使用</a>`;
                    }
                }
                
                html += `
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input item-checkbox" value="${item.id}" ${isChecked} onchange="RechargeCard.toggleSelect(this)">
                        </td>
                        <td>
                            <div class="fw-semibold font-monospace">${this.escape(item.card_no)}</div>
                            <div class="text-muted fs-sm">${this.escape(item.remark || '-')}</div>
                        </td>
                        <td class="text-center"><span class="badge ${typeBadges[item.card_type]}">${typeLabels[item.card_type]}</span></td>
                        <td class="text-center fs-sm">${valueText}</td>
                        <td class="text-center fs-sm">
                            <span class="badge bg-light text-dark">${usedCount}/${maxUses}</span>
                            <div class="text-muted" style="font-size:10px">${useTypeLabels[useType]}</div>
                        </td>
                        <td class="text-center">
                            ${item.status == 1 
                                ? `<span class="badge ${statusBadges[item.status]}">${statusLabels[item.status]}</span>`
                                : `<a href="javascript:void(0)" onclick="RechargeCard.toggleStatus(${item.id}, ${item.status})"><span class="badge ${statusBadges[item.status]}">${statusLabels[item.status]}</span></a>`
                            }
                            ${isExpired && item.status == 0 ? '<br><span class="badge bg-warning text-dark">已过期</span>' : ''}
                        </td>
                        <td class="d-none d-lg-table-cell fs-sm">${expireText}</td>
                        <td class="d-none d-md-table-cell fs-sm">${usedByHtml}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-sm btn-alt-secondary" onclick="RechargeCard.copy('${item.card_no}')" title="复制"><i class="fa fa-copy"></i></button>
                                <button type="button" class="btn btn-sm btn-alt-primary" onclick="RechargeCard.showEdit(${item.id})" title="编辑" ${item.status == 1 ? 'disabled' : ''}><i class="fa fa-pencil-alt"></i></button>
                                <button type="button" class="btn btn-sm btn-alt-danger" onclick="RechargeCard.delete(${item.id})" title="删除"><i class="fa fa-trash"></i></button>
                            </div>
                        </td>
                    </tr>`;
            });
        }

        html += '</tbody></table></div>';
        html += this.renderPagination(page, pages, total);
        document.getElementById('tableContainer').innerHTML = html;
        this.updateSelectAllState();
    },

    renderPagination(current, total, count) {
        let html = `<nav class="d-flex flex-wrap justify-content-between align-items-center mt-4 gap-2">
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted fs-sm">共 ${count} 条记录</span>
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted fs-sm">每页</span>
                    <select class="form-select form-select-sm" style="width:auto" onchange="RechargeCard.changePageSize(this.value)">
                        <option value="20" ${this.pageSize == 20 ? 'selected' : ''}>20</option>
                        <option value="50" ${this.pageSize == 50 ? 'selected' : ''}>50</option>
                        <option value="100" ${this.pageSize == 100 ? 'selected' : ''}>100</option>
                    </select>
                    <span class="text-muted fs-sm">条</span>
                </div>
            </div>`;
        
        if (total > 1) {
            html += `<ul class="pagination pagination-sm mb-0">`;
            html += `<li class="page-item ${current <= 1 ? 'disabled' : ''}"><a class="page-link" href="javascript:void(0)" onclick="RechargeCard.goPage(${current - 1})">上一页</a></li>`;
            const start = Math.max(1, current - 2), end = Math.min(total, current + 2);
            if (start > 1) {
                html += `<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="RechargeCard.goPage(1)">1</a></li>`;
                if (start > 2) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }
            for (let i = start; i <= end; i++) {
                html += `<li class="page-item ${i === current ? 'active' : ''}"><a class="page-link" href="javascript:void(0)" onclick="RechargeCard.goPage(${i})">${i}</a></li>`;
            }
            if (end < total) {
                if (end < total - 1) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                html += `<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="RechargeCard.goPage(${total})">${total}</a></li>`;
            }
            html += `<li class="page-item ${current >= total ? 'disabled' : ''}"><a class="page-link" href="javascript:void(0)" onclick="RechargeCard.goPage(${current + 1})">下一页</a></li></ul>`;
        }
        return html + '</nav>';
    },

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

    goPage(page) { this.currentPage = page; this.loadList(); },
    changePageSize(size) { this.pageSize = parseInt(size); this.currentPage = 1; this.loadList(); },
    refresh() { this.loadList(); },
    showError(msg) { document.getElementById('tableContainer').innerHTML = `<div class="alert alert-danger">${msg}</div>`; },
    escape(str) { if (!str) return ''; const div = document.createElement('div'); div.textContent = str; return div.innerHTML; },

    async toggleStatus(id, currentStatus) {
        // 已使用的不能切换
        if (currentStatus == 1) return;
        // 未使用(0) <-> 已禁用(2)
        const newStatus = currentStatus == 0 ? 2 : 0;
        try {
            const res = await fetch('/sanyue/api/recharge_cards.php?a=toggle_status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, status: newStatus })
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

    showCreate() {
        SidePanel.setTitle('cardPanel', '添加卡密');
        SidePanel.setContent('cardPanel', this.getFormHtml());
        SidePanel.open('cardPanel');
    },

    async showEdit(id) {
        SidePanel.setTitle('cardPanel', '编辑卡密');
        SidePanel.showLoading('cardPanel');
        SidePanel.open('cardPanel');
        try {
            const res = await fetch(`/sanyue/api/recharge_cards.php?a=get&id=${id}`);
            const data = await res.json();
            if (data.success) {
                SidePanel.setContent('cardPanel', this.getFormHtml(data.data));
            } else {
                SidePanel.setContent('cardPanel', `<div class="alert alert-danger">${data.message}</div>`);
            }
        } catch (e) {
            SidePanel.setContent('cardPanel', '<div class="alert alert-danger">加载失败</div>');
        }
    },

    getFormHtml(item = null) {
        const isEdit = item !== null;
        const expireAt = item?.expire_at ? item.expire_at.slice(0, 16) : '';
        const isUsed = isEdit && item?.status == 1;
        const useType = item?.use_type || 1;
        const maxUses = item?.max_uses || 1;
        return `
            <form id="cardForm" onsubmit="RechargeCard.save(event)">
                <input type="hidden" name="id" value="${item?.id || ''}">
                <div class="mb-3">
                    <label class="form-label">卡密号 ${isEdit ? '' : '<span class="text-danger">*</span>'}</label>
                    <div class="input-group">
                        <input type="text" class="form-control font-monospace" name="card_no" id="cardNoInput" 
                               value="${this.escape(item?.card_no || '')}" ${isEdit ? 'readonly' : 'required'} placeholder="留空自动生成">
                        ${!isEdit ? '<button type="button" class="btn btn-alt-secondary" onclick="RechargeCard.generateCardNo()"><i class="fa fa-random"></i></button>' : ''}
                    </div>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">卡密类型</label>
                        <select class="form-select" name="card_type" id="cardTypeSelect" onchange="RechargeCard.onTypeChange()" ${isUsed ? 'disabled' : ''}>
                            <option value="1" ${item?.card_type != 2 && item?.card_type != 3 ? 'selected' : ''}>余额卡</option>
                            <option value="2" ${item?.card_type == 2 ? 'selected' : ''}>积分卡</option>
                            <option value="3" ${item?.card_type == 3 ? 'selected' : ''}>混合卡</option>
                        </select>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label">使用类型</label>
                        <select class="form-select" name="use_type" id="useTypeSelect" onchange="RechargeCard.onUseTypeChange()" ${isUsed ? 'disabled' : ''}>
                            <option value="1" ${useType == 1 ? 'selected' : ''}>一次性</option>
                            <option value="2" ${useType == 2 ? 'selected' : ''}>多次使用(每人一次)</option>
                            <option value="3" ${useType == 3 ? 'selected' : ''}>多次使用(每人不限)</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3" id="maxUsesGroup" style="display:${useType == 1 ? 'none' : 'block'};">
                    <label class="form-label">最大使用次数</label>
                    <input type="number" class="form-control" name="max_uses" id="maxUsesInput" value="${maxUses}" min="1" ${isUsed ? 'readonly' : ''}>
                    <div class="form-text text-muted">该卡密最多可被使用的次数</div>
                </div>
                <div class="row">
                    <div class="col-6 mb-3" id="balanceGroup" style="display:${item?.card_type == 2 ? 'none' : 'block'};">
                        <label class="form-label">充值余额</label>
                        <input type="number" step="0.01" class="form-control" name="balance" value="${item?.balance || '0.00'}" min="0" ${isUsed ? 'readonly' : ''}>
                    </div>
                    <div class="col-6 mb-3" id="pointsGroup" style="display:${item?.card_type == 2 || item?.card_type == 3 ? 'block' : 'none'};">
                        <label class="form-label">充值积分</label>
                        <input type="number" class="form-control" name="points" value="${item?.points || 0}" min="0" ${isUsed ? 'readonly' : ''}>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">过期时间</label>
                    <input type="datetime-local" class="form-control" name="expire_at" value="${expireAt}" ${isUsed ? 'readonly' : ''}>
                    <div class="form-text text-muted">留空表示永不过期</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">状态</label>
                    <select class="form-select" name="status" ${isUsed ? 'disabled' : ''}>
                        <option value="0" ${item?.status == 0 ? 'selected' : ''}>未使用</option>
                        <option value="2" ${item?.status == 2 ? 'selected' : ''}>已禁用</option>
                        ${isUsed ? '<option value="1" selected>已用完</option>' : ''}
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">备注</label>
                    <input type="text" class="form-control" name="remark" value="${this.escape(item?.remark || '')}" placeholder="可选">
                </div>
                ${isEdit ? `<div class="row text-muted fs-sm mb-3">
                    <div class="col-6">创建时间：${item?.created_at || '-'}</div>
                    <div class="col-6">已使用：${item?.used_count || 0}/${item?.max_uses || 1}次</div>
                </div>` : ''}
                <div class="side-panel-footer mt-4">
                    <button type="button" class="btn btn-alt-secondary" onclick="SidePanel.close('cardPanel')">取消</button>
                    <button type="submit" class="btn btn-primary" ${isUsed ? 'disabled' : ''}>保存</button>
                </div>
            </form>`;
    },

    onUseTypeChange() {
        const useType = document.getElementById('useTypeSelect').value;
        const maxUsesGroup = document.getElementById('maxUsesGroup');
        if (useType == 1) {
            maxUsesGroup.style.display = 'none';
            document.getElementById('maxUsesInput').value = 1;
        } else {
            maxUsesGroup.style.display = 'block';
        }
    },

    onTypeChange() {
        const type = document.getElementById('cardTypeSelect').value;
        const balanceGroup = document.getElementById('balanceGroup');
        const pointsGroup = document.getElementById('pointsGroup');
        if (type == 1) { balanceGroup.style.display = 'block'; pointsGroup.style.display = 'none'; }
        else if (type == 2) { balanceGroup.style.display = 'none'; pointsGroup.style.display = 'block'; }
        else { balanceGroup.style.display = 'block'; pointsGroup.style.display = 'block'; }
    },

    onBatchTypeChange(type) {
        const balanceGroup = document.getElementById('batchBalanceGroup');
        const pointsGroup = document.getElementById('batchPointsGroup');
        if (type == 1) { balanceGroup.style.display = 'block'; pointsGroup.style.display = 'none'; }
        else if (type == 2) { balanceGroup.style.display = 'none'; pointsGroup.style.display = 'block'; }
        else { balanceGroup.style.display = 'block'; pointsGroup.style.display = 'block'; }
    },

    onBatchUseTypeChange(type) {
        const maxUsesGroup = document.getElementById('batchMaxUsesGroup');
        if (type == 1) {
            maxUsesGroup.style.display = 'none';
        } else {
            maxUsesGroup.style.display = 'block';
        }
    },

    async showUseLogs(id) {
        SidePanel.setTitle('cardPanel', '使用记录');
        SidePanel.showLoading('cardPanel');
        SidePanel.open('cardPanel');
        
        try {
            const res = await fetch(`/sanyue/api/recharge_cards.php?a=use_logs&id=${id}`);
            const data = await res.json();
            if (data.success) {
                let html = '<div class="list-group list-group-flush">';
                if (data.data.length === 0) {
                    html += '<div class="text-center text-muted py-4">暂无使用记录</div>';
                } else {
                    data.data.forEach(log => {
                        let valueText = '';
                        if (parseFloat(log.balance) > 0) valueText += `余额 +¥${parseFloat(log.balance).toFixed(2)}`;
                        if (parseInt(log.points) > 0) valueText += (valueText ? '，' : '') + `积分 +${log.points}`;
                        html += `
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold">${this.escape(log.username || '未知用户')}</div>
                                        <div class="text-muted fs-sm">${valueText}</div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fs-sm">${log.created_at}</div>
                                        <div class="text-muted fs-sm">${log.ip || '-'}</div>
                                    </div>
                                </div>
                            </div>`;
                    });
                }
                html += '</div>';
                SidePanel.setContent('cardPanel', html);
            } else {
                SidePanel.setContent('cardPanel', `<div class="alert alert-danger">${data.message}</div>`);
            }
        } catch (e) {
            SidePanel.setContent('cardPanel', '<div class="alert alert-danger">加载失败</div>');
        }
    },

    generateCardNo() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        let code = '';
        for (let i = 0; i < 16; i++) {
            if (i > 0 && i % 4 === 0) code += '-';
            code += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById('cardNoInput').value = code;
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
            const res = await fetch(`/sanyue/api/recharge_cards.php?a=${isEdit ? 'update' : 'create'}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await res.json();
            if (result.success) {
                SidePanel.close('cardPanel');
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
        const modal = new bootstrap.Modal(document.getElementById('modal-batch-create'));
        modal.show();
    },

    async submitBatchCreate(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);
        const btn = document.querySelector('#modal-batch-create button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> 生成中...';
        try {
            const res = await fetch('/sanyue/api/recharge_cards.php?a=batch_create', {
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
            this.showToast('操作失败', 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-magic me-1"></i> 生成';
        }
    },

    delete(id) {
        this.deleteType = 'single';
        this.deleteId = id;
        document.getElementById('deleteConfirmText').textContent = '确定要删除这张卡密吗？此操作不可恢复！';
        const modal = new bootstrap.Modal(document.getElementById('modal-delete-confirm'));
        modal.show();
    },

    showBatchDeleteConfirm() {
        if (this.selectedIds.size === 0) return;
        this.deleteType = 'batch';
        document.getElementById('deleteConfirmText').textContent = `确定要删除选中的 ${this.selectedIds.size} 张卡密吗？此操作不可恢复！`;
        const modal = new bootstrap.Modal(document.getElementById('modal-delete-confirm'));
        modal.show();
    },

    async confirmDelete() {
        const btn = document.getElementById('deleteConfirmBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> 删除中...';
        
        try {
            let url, body;
            if (this.deleteType === 'single') {
                url = '/sanyue/api/recharge_cards.php?a=delete';
                body = JSON.stringify({ id: this.deleteId });
            } else {
                url = '/sanyue/api/recharge_cards.php?a=batch_delete';
                body = JSON.stringify({ ids: Array.from(this.selectedIds) });
            }
            
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: body
            });
            const result = await res.json();
            
            bootstrap.Modal.getInstance(document.getElementById('modal-delete-confirm')).hide();
            
            if (result.success) {
                if (this.deleteType === 'batch') {
                    this.selectedIds.clear();
                    this.updateBatchActions();
                }
                this.loadList();
                this.showToast(result.message, 'success');
            } else {
                this.showToast(result.message, 'danger');
            }
        } catch (e) {
            this.showToast('操作失败', 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-trash me-1"></i> 删除';
        }
    },

    async batchDisable() {
        if (this.selectedIds.size === 0) return;
        try {
            const res = await fetch('/sanyue/api/recharge_cards.php?a=batch_status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ids: Array.from(this.selectedIds), status: 2 })
            });
            const result = await res.json();
            if (result.success) {
                this.selectedIds.clear();
                this.updateBatchActions();
                this.loadList();
                this.showToast(result.message, 'success');
            } else {
                this.showToast(result.message, 'danger');
            }
        } catch (e) {
            this.showToast('操作失败', 'danger');
        }
    },

    copy(text) {
        navigator.clipboard.writeText(text).then(() => {
            this.showToast('已复制到剪贴板', 'success');
        }).catch(() => {
            this.showToast('复制失败', 'danger');
        });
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
    }
};

document.addEventListener('DOMContentLoaded', () => RechargeCard.init());
