<?php
/**
 * 小红书 - 我的作品
 */
session_start();
require_once __DIR__ . '/../../../core/config.php';
require_once __DIR__ . '/../../../core/db.php';
require_once __DIR__ . '/../../../sanyue/config.php';

// 检查登录
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header('Location: ../../login.php');
    exit;
}

$db = new Database();
$userId = $_SESSION['user_id'];

// 获取用户信息
$user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
if (!$user) {
    session_destroy();
    header('Location: ../../login.php');
    exit;
}

// 获取网站设置
$siteName = Settings::get('basic.site_name', '用户中心');
$siteLogo = Settings::get('basic.site_logo', '');

// 获取客服设置
$contactWechat = Settings::get('basic.contact_wechat', '');
$contactQrcode = Settings::get('basic.contact_qrcode', '');
$contactWorkTime = Settings::get('basic.contact_work_time', '9:00-21:00');

// 设置侧边栏参数
$currentPage = 'xiaohongshu';
$baseUrl = '../../';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>我的作品 - 小红书助手 - <?php echo htmlspecialchars($siteName); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/sidebar.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+SC:wght@400;500;700&display=swap');
        body { font-family: 'Inter', 'Noto Sans SC', -apple-system, BlinkMacSystemFont, sans-serif; background-color: #f8fafc; }
        
        /* 作品卡片样式 */
        .work-card { transition: all 0.2s ease; }
        .work-card:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        
        /* 图片轮播 */
        .image-slider { position: relative; overflow: hidden; touch-action: pan-y pinch-zoom; }
        .image-slider .slides { display: flex; transition: transform 0.3s ease; }
        .image-slider .slide { flex-shrink: 0; width: 100%; }
        .image-slider .dots { position: absolute; bottom: 8px; left: 50%; transform: translateX(-50%); display: flex; gap: 4px; }
        .image-slider .dot { width: 6px; height: 6px; border-radius: 50%; background: rgba(255,255,255,0.5); cursor: pointer; transition: all 0.2s; }
        .image-slider .dot.active { background: white; width: 16px; border-radius: 3px; }
        .image-slider.dragging .slides { transition: none; }
        
        /* 话题标签 */
        .topic-tag { display: inline-flex; align-items: center; padding: 2px 8px; background: #fef2f2; color: #ef4444; border-radius: 4px; font-size: 11px; max-width: 100%; }
        
        /* 比例选择 */
        .ratio-option { cursor: pointer; transition: all 0.2s ease; }
        .ratio-option:hover { border-color: #ef4444; }
        .ratio-option.selected { border-color: #ef4444; background-color: #fef2f2; }
        .ratio-option.selected .ratio-icon { color: #ef4444; }
        
        /* 画质选择 */
        .quality-option { cursor: pointer; transition: all 0.2s ease; }
        .quality-option:hover { border-color: #ef4444; }
        .quality-option.selected { border-color: #ef4444; background-color: #fef2f2; color: #ef4444; }
        
        /* 内容区域过渡 */
        #main-content { transition: opacity 0.2s ease; }
        #main-content.loading { opacity: 0.5; pointer-events: none; }
        
        /* 图片生成卡片 */
        .image-card { background: white; border-radius: 12px; border: 1px solid #e5e7eb; overflow: hidden; }
        .image-card .card-header { display: flex; align-items: center; justify-content: space-between; padding: 8px 12px; border-bottom: 1px solid #f3f4f6; }
        .image-card .card-header .font-bold { font-size: 13px; }
        .image-card .card-image { aspect-ratio: 3/4; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative; }
        .image-card .card-image img { width: 100%; height: 100%; object-fit: cover; }
        .image-card .card-image .placeholder { text-align: center; color: #9ca3af; padding: 10px; }
        .image-card .card-image .placeholder i { font-size: 24px; }
        .image-card .card-image .placeholder p { font-size: 11px; margin-top: 6px; line-height: 1.3; }
        .image-card .card-image .generating { position: absolute; inset: 0; background: rgba(0,0,0,0.5); display: flex; flex-direction: column; align-items: center; justify-content: center; color: white; }
        .image-card .card-image .generating i { font-size: 24px; }
        .image-card .card-image .generating p { font-size: 11px; }
        .image-card .card-body { padding: 10px; }
        .image-card .prompt-box { background: #f8fafc; border-radius: 6px; padding: 8px; font-size: 11px; color: #4b5563; max-height: 60px; overflow-y: auto; line-height: 1.4; }
        .image-card .ref-selector { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 8px; }
        .image-card .ref-item { width: 32px; height: 32px; border-radius: 6px; border: 2px solid #e5e7eb; cursor: pointer; overflow: hidden; transition: all 0.2s; }
        .image-card .ref-item:hover { border-color: #f87171; }
        .image-card .ref-item.selected { border-color: #ef4444; box-shadow: 0 0 0 2px rgba(239,68,68,0.2); }
        .image-card .ref-item img { width: 100%; height: 100%; object-fit: cover; }
        
        /* 状态标签 */
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 500; }
        .status-badge.pending { background: #fef3c7; color: #d97706; }
        .status-badge.generating { background: #dbeafe; color: #2563eb; }
        .status-badge.completed { background: #d1fae5; color: #059669; }
        .status-badge.failed { background: #fee2e2; color: #dc2626; }
        
        /* 移动端按钮修复 */
        @media (max-width: 640px) {
            .mobile-btn-fix {
                flex-direction: column !important;
                gap: 12px !important;
            }
            .mobile-btn-fix button {
                width: 100% !important;
                flex: none !important;
            }
        }
        
        /* 分镜卡片折叠样式 */
        .storyboard-card .storyboard-content {
            max-height: 1000px;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        .storyboard-card.collapsed .storyboard-content {
            max-height: 0;
        }
        .storyboard-card .collapse-icon {
            transition: transform 0.3s ease;
        }
        .storyboard-card.collapsed .collapse-icon {
            transform: rotate(-90deg);
        }
        
        /* 懒加载样式 */
        .lazy-img {
            background: linear-gradient(90deg, #f3f4f6 25%, #e5e7eb 50%, #f3f4f6 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
        }
        .lazy-img.lazy-loaded {
            background: none;
            animation: none;
        }
        .lazy-img.lazy-loading {
            opacity: 0.7;
        }
        @keyframes shimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-sm text-gray-600 bg-[#f8fafc]">

    <?php include '../../layout/sidebar.php'; ?>

    <!-- 右侧内容 -->
    <div class="flex-1 flex flex-col min-w-0 h-full relative">
        
        <!-- 顶部 Header -->
        <header class="h-16 bg-white border-b border-gray-200 flex items-center flex-shrink-0 z-20 sticky top-0 w-full">
            <div class="w-full px-6 md:px-10 flex items-center justify-between">
                <!-- 移动端菜单按钮 -->
                <button id="mobile-menu-btn" class="md:hidden text-gray-500 hover:text-blue-600 mr-4">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>

                <!-- 页面标题 -->
                <div id="breadcrumb" class="flex items-center gap-2 text-gray-500 text-sm">
                    <span class="hover:text-gray-700 cursor-pointer" onclick="showListView()">小红书</span>
                    <i class="fa-solid fa-chevron-right text-xs text-gray-300"></i>
                    <span id="breadcrumb-title" class="font-bold text-gray-800">我的作品</span>
                </div>
                
                <!-- 右侧工具 -->
                <div class="flex items-center gap-3 md:gap-5">
                    <span class="text-gray-500 text-xs hidden sm:inline"><?php echo date('Y年m月d日'); ?></span>
                </div>
            </div>
        </header>

        <!-- 主内容滚动区 -->
        <main id="main-content" class="flex-1 overflow-y-auto scroll-smooth custom-scrollbar bg-[#f8fafc] p-6 md:p-10">
            
            <!-- 作品列表视图 -->
            <div id="list-view">
                <!-- 页面标题和操作 -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-800">我的作品</h1>
                        <p class="text-gray-500 text-xs mt-1">管理您创建的小红书内容</p>
                    </div>
                    <button onclick="showCreateView()" class="inline-flex items-center gap-2 bg-gradient-to-r from-red-500 to-pink-500 text-white px-5 py-2.5 rounded-lg text-sm font-medium hover:from-red-600 hover:to-pink-600 transition-all shadow-sm">
                        <i class="fa-solid fa-plus"></i>
                        <span>创建作品</span>
                    </button>
                </div>

                <!-- 作品列表 -->
                <div id="works-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4"></div>

                <!-- 空状态 -->
                <div id="empty-state" class="hidden text-center py-20">
                    <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-images text-4xl text-gray-300"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-800 mb-2">暂无作品</h3>
                    <p class="text-gray-500 text-sm mb-6">点击上方按钮创建您的第一个作品</p>
                    <button onclick="showCreateView()" class="inline-flex items-center gap-2 bg-gradient-to-r from-red-500 to-pink-500 text-white px-5 py-2.5 rounded-lg text-sm font-medium hover:from-red-600 hover:to-pink-600 transition-all">
                        <i class="fa-solid fa-plus"></i>
                        <span>创建作品</span>
                    </button>
                </div>

                <!-- 加载状态 -->
                <div id="loading-state" class="text-center py-20">
                    <i class="fa-solid fa-spinner fa-spin text-3xl text-gray-400 mb-4"></i>
                    <p class="text-gray-500">加载中...</p>
                </div>
            </div>

            <!-- 创建作品视图 -->
            <div id="create-view" class="hidden">
                <!-- 返回按钮和标题 -->
                <div class="flex items-center gap-4 mb-6">
                    <button onclick="showListView()" class="w-10 h-10 flex items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50 hover:text-gray-700 transition-colors">
                        <i class="fa-solid fa-arrow-left"></i>
                    </button>
                    <div>
                        <h1 id="create-view-title" class="text-2xl font-bold text-gray-800">创建作品</h1>
                        <p class="text-gray-500 text-xs mt-1">使用AI生成小红书创作方案</p>
                    </div>
                </div>

                <!-- 创建表单 -->
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 md:p-8">
                    <form id="create-form" class="space-y-6">
                        <input type="hidden" id="work-id" name="id" value="">
                        
                        <!-- 生成图片数量 -->
                        <div>
                            <label class="block text-gray-700 font-medium mb-3">生成图片数量</label>
                            <select id="image-count" name="image_count" class="w-full sm:w-48 border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-red-500 focus:ring-1 focus:ring-red-500 bg-white cursor-pointer">
                                <option value="1">1 张</option>
                                <option value="2">2 张</option>
                                <option value="3">3 张</option>
                                <option value="4" selected>4 张</option>
                                <option value="5">5 张</option>
                                <option value="6">6 张</option>
                                <option value="7">7 张</option>
                                <option value="8">8 张</option>
                                <option value="9">9 张</option>
                            </select>
                            <p class="text-gray-400 text-xs mt-2">建议生成4-6张图片效果最佳</p>
                        </div>

                        <!-- 图片比例 -->
                        <div>
                            <label class="block text-gray-700 font-medium mb-3">图片比例</label>
                            <div class="flex flex-wrap gap-2">
                                <div class="ratio-option border-2 border-gray-200 rounded-lg px-4 py-2 flex items-center gap-2 cursor-pointer" data-ratio="1:1" onclick="selectRatio(this)">
                                    <div class="w-5 h-5 border-2 border-current rounded text-gray-400"></div>
                                    <span class="text-gray-700 text-sm">1:1 正方形</span>
                                </div>
                                <div class="ratio-option selected border-2 border-gray-200 rounded-lg px-4 py-2 flex items-center gap-2 cursor-pointer" data-ratio="3:4" onclick="selectRatio(this)">
                                    <div class="w-4 h-5 border-2 border-current rounded text-gray-400"></div>
                                    <span class="text-gray-700 text-sm">3:4 竖版</span>
                                    <span class="bg-red-500 text-white text-xs px-1.5 py-0.5 rounded">推荐</span>
                                </div>
                                <div class="ratio-option border-2 border-gray-200 rounded-lg px-4 py-2 flex items-center gap-2 cursor-pointer" data-ratio="4:3" onclick="selectRatio(this)">
                                    <div class="w-5 h-4 border-2 border-current rounded text-gray-400"></div>
                                    <span class="text-gray-700 text-sm">4:3 横版</span>
                                </div>
                                <div class="ratio-option border-2 border-gray-200 rounded-lg px-4 py-2 flex items-center gap-2 cursor-pointer" data-ratio="9:16" onclick="selectRatio(this)">
                                    <div class="w-3 h-5 border-2 border-current rounded text-gray-400"></div>
                                    <span class="text-gray-700 text-sm">9:16 全屏</span>
                                </div>
                            </div>
                            <input type="hidden" id="image-ratio" name="image_ratio" value="3:4">
                        </div>

                        <!-- 图片画质 -->
                        <div>
                            <label class="block text-gray-700 font-medium mb-3">图片画质</label>
                            <div class="flex flex-wrap gap-2">
                                <div class="quality-option selected border-2 border-gray-200 rounded-lg px-4 py-2 flex items-center gap-2 cursor-pointer" data-quality="1k" onclick="selectQuality(this)">
                                    <i class="fa-solid fa-image text-gray-400"></i>
                                    <span class="text-gray-700 text-sm">1K</span>
                                    <span class="text-gray-400 text-xs">1024px</span>
                                </div>
                                <div class="quality-option border-2 border-gray-200 rounded-lg px-4 py-2 flex items-center gap-2 cursor-pointer" data-quality="2k" onclick="selectQuality(this)">
                                    <i class="fa-solid fa-star text-gray-400"></i>
                                    <span class="text-gray-700 text-sm">2K</span>
                                    <span class="text-gray-400 text-xs">2048px</span>
                                </div>
                            </div>
                            <input type="hidden" id="image-quality" name="image_quality" value="1k">
                        </div>

                        <!-- 上传参考图 -->
                        <div>
                            <label class="block text-gray-700 font-medium mb-3">上传参考图 <span class="text-gray-400 font-normal">(可选，最多5张)</span></label>
                            <input type="file" id="ref-input" accept="image/*" multiple class="hidden" onchange="handleRefUpload(this)">
                            <div id="ref-container" class="flex flex-wrap gap-3">
                                <!-- 上传按钮 -->
                                <div id="ref-upload-btn" class="w-28 h-28 border-2 border-dashed border-gray-200 rounded-xl flex flex-col items-center justify-center hover:border-red-400 transition-colors cursor-pointer" onclick="document.getElementById('ref-input').click()">
                                    <i class="fa-solid fa-plus text-2xl text-gray-300 mb-1"></i>
                                    <span class="text-gray-400 text-xs">添加图片</span>
                                </div>
                            </div>
                            <p class="text-gray-400 text-xs mt-2">支持 JPG、PNG、WEBP 格式</p>
                        </div>

                        <!-- 创作需求描述 -->
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <label class="text-gray-700 font-medium">创作需求描述 <span class="text-red-500">*</span></label>
                                <span class="text-xs text-gray-400"><span id="desc-count">0</span>/500</span>
                            </div>
                            <textarea id="work-description" name="description" rows="8" maxlength="500"
                                      class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-red-500 focus:ring-1 focus:ring-red-500 resize-y min-h-[180px]" 
                                      placeholder="请详细描述您的创作需求，例如：&#10;- 主题：美食探店/穿搭分享/旅行攻略&#10;- 风格：清新/复古/高级感&#10;- 内容要点：想要突出的重点&#10;- 其他要求：配色、氛围等"
                                      oninput="updateDescCount()"></textarea>
                            <p class="text-gray-400 text-xs mt-2">描述越详细，生成效果越好</p>
                        </div>

                        <!-- 提交按钮 -->
                        <div class="flex flex-col sm:flex-row gap-3 pt-4 mobile-btn-fix">
                            <button type="button" onclick="showListView()" class="px-6 py-3.5 border border-gray-200 text-gray-600 rounded-xl text-sm font-medium hover:bg-gray-50 transition-colors whitespace-nowrap">
                                取消
                            </button>
                            <button type="submit" id="submit-btn" class="flex-1 px-6 py-3.5 bg-gradient-to-r from-red-500 to-pink-500 text-white rounded-xl text-sm font-medium hover:from-red-600 hover:to-pink-600 transition-all shadow-lg shadow-red-500/25 whitespace-nowrap">
                                <i class="fa-solid fa-wand-magic-sparkles mr-2"></i>生成创作方案
                            </button>
                            <button type="button" id="next-step-btn" onclick="goToNextStep()" class="hidden flex-1 px-6 py-3.5 bg-gradient-to-r from-blue-500 to-indigo-500 text-white rounded-xl text-sm font-medium hover:from-blue-600 hover:to-indigo-600 transition-all shadow-lg shadow-blue-500/25 whitespace-nowrap">
                                下一步<i class="fa-solid fa-arrow-right ml-2"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- 第二步：创作方案视图 -->
            <div id="plan-view" class="hidden">
                <!-- 返回按钮和标题 -->
                <div class="flex items-center gap-4 mb-6">
                    <button onclick="backToStep1()" class="w-10 h-10 flex items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50 hover:text-gray-700 transition-colors">
                        <i class="fa-solid fa-arrow-left"></i>
                    </button>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-800">创作方案</h1>
                        <p class="text-gray-500 text-xs mt-1">编辑小红书标题、文案和分镜方案</p>
                    </div>
                </div>

                <!-- 方案表单 -->
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 md:p-8">
                    <form id="plan-form" class="space-y-6">
                        <input type="hidden" id="plan-work-id" value="">
                        
                        <!-- 小红书标题 -->
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <label class="text-gray-700 font-medium">小红书标题 <span class="text-red-500">*</span></label>
                                <span class="text-xs text-gray-400"><span id="title-count">0</span>/20</span>
                            </div>
                            <input type="text" id="plan-title" maxlength="20" 
                                   class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-red-500 focus:ring-1 focus:ring-red-500"
                                   placeholder="输入吸引人的标题，建议15字以内"
                                   oninput="updateTitleCount()">
                        </div>

                        <!-- 文案内容 -->
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <label class="text-gray-700 font-medium">文案内容 <span class="text-red-500">*</span></label>
                                <span class="text-xs text-gray-400"><span id="content-count">0</span>/1000</span>
                            </div>
                            <textarea id="plan-content" rows="6" maxlength="1000"
                                      class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-red-500 focus:ring-1 focus:ring-red-500 resize-y min-h-[150px]"
                                      placeholder="输入小红书正文内容..."
                                      oninput="updateContentCount()"></textarea>
                        </div>

                        <!-- 话题标签 -->
                        <div>
                            <label class="block text-gray-700 font-medium mb-3">话题标签</label>
                            <div id="topics-container" class="flex flex-wrap gap-2 mb-3"></div>
                            <div class="flex gap-2">
                                <input type="text" id="topic-input" 
                                       class="flex-1 border border-gray-200 rounded-lg px-4 py-2 text-sm focus:outline-none focus:border-red-500"
                                       placeholder="输入话题，按回车添加"
                                       onkeypress="if(event.key==='Enter'){event.preventDefault();addTopic();}">
                                <button type="button" onclick="addTopic()" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-lg text-sm hover:bg-gray-200 transition-colors">
                                    <i class="fa-solid fa-plus"></i> 添加
                                </button>
                            </div>
                            <p class="text-gray-400 text-xs mt-2">建议添加3-5个相关话题标签</p>
                        </div>

                        <!-- 分镜方案 -->
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <label class="text-gray-700 font-medium">分镜方案 <span class="text-red-500">*</span></label>
                                <button type="button" onclick="toggleAllStoryboards()" id="toggle-all-btn" class="text-sm text-blue-500 hover:text-blue-600 flex items-center gap-1">
                                    <i class="fa-solid fa-compress-alt" id="toggle-all-icon"></i>
                                    <span id="toggle-all-text">收起全部</span>
                                </button>
                            </div>
                            <p class="text-gray-400 text-xs mb-4">根据您选择的图片数量，为每张图片设计分镜描述</p>
                            <div id="storyboards-container" class="space-y-4"></div>
                        </div>

                        <!-- 提交按钮 -->
                        <div class="flex flex-col sm:flex-row gap-3 pt-4 mobile-btn-fix">
                            <button type="button" onclick="backToStep1()" class="px-6 py-3.5 border border-gray-200 text-gray-600 rounded-xl text-sm font-medium hover:bg-gray-50 transition-colors whitespace-nowrap">
                                <i class="fa-solid fa-arrow-left mr-2"></i>上一步
                            </button>
                            <button type="submit" id="plan-submit-btn" class="flex-1 px-6 py-3.5 bg-gradient-to-r from-red-500 to-pink-500 text-white rounded-xl text-sm font-medium hover:from-red-600 hover:to-pink-600 transition-all shadow-lg shadow-red-500/25 whitespace-nowrap">
                                <i class="fa-solid fa-images mr-2"></i>保存并生成图片
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- 第三步：生成图片视图 -->
            <div id="generate-view" class="hidden">
                <!-- 返回按钮和标题 -->
                <div class="flex items-center justify-between mb-6 flex-wrap gap-4">
                    <div class="flex items-center gap-4">
                        <button onclick="backToStep2()" class="w-10 h-10 flex items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-50 hover:text-gray-700 transition-colors">
                            <i class="fa-solid fa-arrow-left"></i>
                        </button>
                        <div>
                            <h1 class="text-2xl font-bold text-gray-800">生成图片</h1>
                            <p class="text-gray-500 text-xs mt-1">根据分镜方案生成小红书配图</p>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-3">
                        <!-- 下载全部按钮 -->
                        <button onclick="downloadAllImages()" id="download-all-btn" class="px-4 py-2 border border-gray-200 text-gray-600 rounded-lg text-sm font-medium hover:bg-gray-50 transition-colors flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                            <i class="fa-solid fa-download"></i>
                            <span>下载全部</span>
                            <span id="download-count" class="bg-gray-100 text-gray-500 text-xs px-1.5 py-0.5 rounded">0</span>
                        </button>
                        
                        <!-- 生成模式切换 -->
                        <div class="flex items-center gap-2 bg-gray-100 rounded-lg p-1">
                            <button id="mode-manual" onclick="setGenerateMode('manual')" class="px-4 py-2 rounded-md text-sm font-medium transition-colors bg-white text-gray-800 shadow-sm">
                                <i class="fa-solid fa-hand-pointer mr-1"></i>手动生成
                            </button>
                            <button id="mode-auto" onclick="setGenerateMode('auto')" class="px-4 py-2 rounded-md text-sm font-medium transition-colors text-gray-500 hover:text-gray-700">
                                <i class="fa-solid fa-robot mr-1"></i>自动生成
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 自动生成提示 -->
                <div id="auto-mode-tip" class="hidden bg-blue-50 border border-blue-200 rounded-xl p-4 mb-6">
                    <div class="flex items-start gap-3">
                        <i class="fa-solid fa-circle-info text-blue-500 mt-0.5"></i>
                        <div>
                            <div class="font-medium text-blue-800 mb-1">自动生成模式</div>
                            <p class="text-blue-600 text-sm">第1张图使用上传的参考图，后续每张图自动使用前一张生成的图作为参考，实现风格连贯。</p>
                        </div>
                    </div>
                    <button onclick="startAutoGenerate()" id="auto-generate-btn" class="mt-4 w-full px-6 py-3 bg-gradient-to-r from-blue-500 to-indigo-500 text-white rounded-xl text-sm font-medium hover:from-blue-600 hover:to-indigo-600 transition-all shadow-lg shadow-blue-500/25">
                        <i class="fa-solid fa-play mr-2"></i>开始自动生成全部图片
                    </button>
                </div>

                <!-- 图片卡片列表 -->
                <div id="image-cards-container" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                    <!-- 动态生成 -->
                </div>

                <!-- 底部操作 -->
                <div class="mt-8 flex flex-col sm:flex-row gap-3 mobile-btn-fix">
                    <button onclick="backToStep2()" class="px-6 py-3.5 border border-gray-200 text-gray-600 rounded-xl text-sm font-medium hover:bg-gray-50 transition-colors whitespace-nowrap">
                        <i class="fa-solid fa-arrow-left mr-2"></i>返回编辑方案
                    </button>
                    <button onclick="completeWork()" id="complete-btn" class="flex-1 px-6 py-3.5 bg-gradient-to-r from-green-500 to-emerald-500 text-white rounded-xl text-sm font-medium hover:from-green-600 hover:to-emerald-600 transition-all shadow-lg shadow-green-500/25 disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap" disabled>
                        <i class="fa-solid fa-check mr-2"></i>完成作品
                    </button>
                </div>
            </div>

        </main>
    </div>

    <!-- 删除确认模态框 -->
    <div id="delete-modal" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="closeDeleteModal()"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-sm">
            <div class="bg-white rounded-2xl shadow-2xl overflow-hidden mx-4">
                <div class="p-6 text-center">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-trash text-2xl text-red-500"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">确认删除</h3>
                    <p class="text-gray-500 text-sm mb-6">删除后将无法恢复，确定要删除这个作品吗？</p>
                    <div class="flex gap-3">
                        <button onclick="closeDeleteModal()" class="flex-1 px-4 py-2.5 border border-gray-200 text-gray-600 rounded-lg text-sm font-medium hover:bg-gray-50 transition-colors">
                            取消
                        </button>
                        <button onclick="confirmDelete()" id="confirm-delete-btn" class="flex-1 px-4 py-2.5 bg-red-500 text-white rounded-lg text-sm font-medium hover:bg-red-600 transition-colors">
                            确认删除
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 图片预览组件 -->
    <script src="../../assets/js/components/image-preview.js"></script>
    
    <!-- 懒加载 -->
    <script src="../../assets/js/lazy-load.js"></script>

    <!-- 小红书 JS 模块 -->
    <script src="../../assets/js/xiaohongshu-core.js"></script>
    <script src="../../assets/js/xiaohongshu-works.js"></script>
    <script src="../../assets/js/xiaohongshu-generate.js"></script>
    <script src="../../assets/js/xiaohongshu-auto-generate.js"></script>
</body>
</html>
