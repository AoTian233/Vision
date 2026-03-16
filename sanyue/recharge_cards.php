<?php
/**
 * 卡密管理
 */
require_once 'common/init.php';
require_login();

include 'layout/header.php';
include 'layout/components/side-panel.php';
?>

<link rel="stylesheet" href="/sanyue/assets/css/side-panel.css">

<!-- Hero -->
<div class="content">
    <div class="d-flex flex-column flex-md-row justify-content-md-between align-items-md-center py-2 text-center text-md-start">
        <div class="flex-grow-1 mb-1 mb-md-0">
            <h1 class="h3 fw-bold mb-2">卡密管理</h1>
            <h2 class="h6 fw-medium text-muted mb-0">管理充值卡密</h2>
        </div>
        <div class="mt-3 mt-md-0">
            <button type="button" class="btn btn-alt-success me-2" onclick="RechargeCard.batchCreate()">
                <i class="fa fa-magic me-1"></i> 批量生成
            </button>
            <button type="button" class="btn btn-primary" onclick="RechargeCard.showCreate()">
                <i class="fa fa-plus me-1"></i> 添加卡密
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
                    <input type="text" class="form-control" id="keyword" placeholder="搜索卡密号/备注">
                </div>
                <div class="col-md-2">
                    <select class="form-select" id="status">
                        <option value="">全部状态</option>
                        <option value="0">未使用</option>
                        <option value="1">已使用</option>
                        <option value="2">已禁用</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" id="card_type">
                        <option value="">全部类型</option>
                        <option value="1">余额卡</option>
                        <option value="2">积分卡</option>
                        <option value="3">混合卡</option>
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
            <h3 class="block-title">卡密列表</h3>
            <div class="block-options">
                <button type="button" class="btn btn-sm btn-alt-secondary" onclick="RechargeCard.refresh()">
                    <i class="fa fa-sync"></i>
                </button>
            </div>
        </div>
        <div id="batchActions" class="d-none bg-body-light border-bottom px-3 py-2">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="text-muted fs-sm">已选 <span id="selectedCount">0</span> 项</span>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-alt-warning" onclick="RechargeCard.batchDisable()">
                        <i class="fa fa-ban me-1"></i> 批量禁用
                    </button>
                    <button type="button" class="btn btn-sm btn-alt-danger" onclick="RechargeCard.showBatchDeleteConfirm()">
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

<?php render_side_panel('cardPanel', '卡密', 'lg'); ?>

<!-- 批量生成模态框 -->
<div class="modal fade" id="modal-batch-create" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-popout" role="document">
        <div class="modal-content">
            <div class="block block-rounded block-transparent mb-0">
                <div class="block-header block-header-default">
                    <h3 class="block-title">批量生成卡密</h3>
                    <div class="block-options">
                        <button type="button" class="btn-block-option" data-bs-dismiss="modal" aria-label="Close">
                            <i class="fa fa-fw fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="block-content fs-sm">
                    <form id="batchCreateForm" onsubmit="RechargeCard.submitBatchCreate(event)">
                        <div class="mb-4">
                            <label class="form-label">生成数量</label>
                            <input type="number" class="form-control" name="count" value="10" min="1" max="100" required>
                            <div class="form-text text-muted">一次最多生成100张卡密</div>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-4">
                                <label class="form-label">卡密类型</label>
                                <select class="form-select" name="card_type" onchange="RechargeCard.onBatchTypeChange(this.value)">
                                    <option value="1">余额卡</option>
                                    <option value="2">积分卡</option>
                                    <option value="3">混合卡</option>
                                </select>
                            </div>
                            <div class="col-6 mb-4">
                                <label class="form-label">使用类型</label>
                                <select class="form-select" name="use_type" onchange="RechargeCard.onBatchUseTypeChange(this.value)">
                                    <option value="1">一次性</option>
                                    <option value="2">多次(每人一次)</option>
                                    <option value="3">多次(每人不限)</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-4" id="batchMaxUsesGroup" style="display:none;">
                            <label class="form-label">最大使用次数</label>
                            <input type="number" class="form-control" name="max_uses" value="10" min="1">
                        </div>
                        <div class="row">
                            <div class="col-6 mb-4" id="batchBalanceGroup">
                                <label class="form-label">充值余额</label>
                                <input type="number" step="0.01" class="form-control" name="balance" value="10" min="0">
                            </div>
                            <div class="col-6 mb-4" id="batchPointsGroup" style="display:none;">
                                <label class="form-label">充值积分</label>
                                <input type="number" class="form-control" name="points" value="100" min="0">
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
                    <button type="button" class="btn btn-sm btn-danger" id="deleteConfirmBtn" onclick="RechargeCard.confirmDelete()">
                        <i class="fa fa-trash me-1"></i> 删除
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/sanyue/assets/js/side-panel.js"></script>
<script src="/sanyue/assets/js/recharge-cards.js"></script>

<?php include 'layout/footer.php'; ?>
