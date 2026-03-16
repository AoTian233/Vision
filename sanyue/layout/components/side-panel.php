<?php
/**
 * 侧边面板组件
 * 
 * 使用方法：
 * <?php include_side_panel('panel-id', '面板标题', 'lg'); ?>
 * 
 * 在页面中调用：
 * SidePanel.open('panel-id') - 打开面板
 * SidePanel.close('panel-id') - 关闭面板
 * SidePanel.setTitle('panel-id', '新标题') - 设置标题
 * SidePanel.setContent('panel-id', 'HTML内容') - 设置内容
 */

/**
 * 渲染侧边面板
 * @param string $id 面板ID
 * @param string $title 面板标题
 * @param string $size 面板大小: sm(300px), md(400px), lg(500px), xl(600px)
 */
function render_side_panel($id, $title = '', $size = 'md') {
    $widthMap = [
        'sm' => '300px',
        'md' => '400px',
        'lg' => '500px',
        'xl' => '600px'
    ];
    $width = $widthMap[$size] ?? '400px';
    ?>
    <!-- Side Panel: <?php echo $id; ?> -->
    <div id="<?php echo $id; ?>" class="side-panel" data-width="<?php echo $width; ?>">
        <div class="side-panel-backdrop"></div>
        <div class="side-panel-container" style="width: <?php echo $width; ?>;">
            <div class="side-panel-header">
                <h4 class="side-panel-title"><?php echo htmlspecialchars($title); ?></h4>
                <button type="button" class="side-panel-close" onclick="SidePanel.close('<?php echo $id; ?>')">
                    <i class="fa fa-times"></i>
                </button>
            </div>
            <div class="side-panel-body">
                <!-- 内容区域 -->
            </div>
        </div>
    </div>
    <?php
}
