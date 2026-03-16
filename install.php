<?php
/**
 * Vision 安装向导
 * 单文件安装程序 - 通过浏览器完成系统部署
 */

// 检查是否已安装
$lockFile = __DIR__ . '/core/install.lock';
if (file_exists($lockFile)) {
    die('
    <!DOCTYPE html>
    <html lang="zh-CN">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>已安装 - Vision</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="bg-gray-50 flex items-center justify-center min-h-screen">
        <div class="bg-white p-8 rounded-xl shadow-lg max-w-md text-center">
            <div class="text-red-500 text-5xl mb-4">⚠️</div>
            <h1 class="text-2xl font-bold text-gray-900 mb-2">系统已安装</h1>
            <p class="text-gray-600 mb-4">检测到系统已经安装完成，无法重复安装。</p>
            <p class="text-sm text-gray-500">如需重新安装，请删除 <code class="bg-gray-100 px-2 py-1 rounded">core/install.lock</code> 文件</p>
            <a href="index.php" class="inline-block mt-6 px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">返回首页</a>
        </div>
    </body>
    </html>
    ');
}

// 处理 POST 请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'check_env':
            echo json_encode(checkEnvironment());
            exit;

        case 'test_db':
            echo json_encode(testDatabase($_POST));
            exit;

        case 'do_install':
            echo json_encode(doInstall($_POST));
            exit;

        default:
            echo json_encode(['success' => false, 'message' => '无效的操作']);
            exit;
    }
}

/**
 * 检查运行环境
 */
function checkEnvironment() {
    $checks = [];
    $allPassed = true;

    // PHP 版本检查
    $phpVersion = PHP_VERSION;
    $checks[] = [
        'name' => 'PHP 版本',
        'required' => 'PHP >= 7.0',
        'current' => $phpVersion,
        'passed' => version_compare($phpVersion, '7.0.0', '>=')
    ];
    if (!$checks[count($checks) - 1]['passed']) $allPassed = false;

    // PDO 扩展
    $checks[] = [
        'name' => 'PDO 扩展',
        'required' => '必须安装',
        'current' => extension_loaded('pdo') ? '已安装' : '未安装',
        'passed' => extension_loaded('pdo')
    ];
    if (!$checks[count($checks) - 1]['passed']) $allPassed = false;

    // PDO MySQL 驱动
    $checks[] = [
        'name' => 'PDO MySQL 驱动',
        'required' => '必须安装',
        'current' => extension_loaded('pdo_mysql') ? '已安装' : '未安装',
        'passed' => extension_loaded('pdo_mysql')
    ];
    if (!$checks[count($checks) - 1]['passed']) $allPassed = false;

    // mbstring 扩展
    $checks[] = [
        'name' => 'mbstring 扩展',
        'required' => '必须安装',
        'current' => extension_loaded('mbstring') ? '已安装' : '未安装',
        'passed' => extension_loaded('mbstring')
    ];
    if (!$checks[count($checks) - 1]['passed']) $allPassed = false;

    // core 目录可写
    $coreDir = __DIR__ . '/core';
    $coreWritable = is_dir($coreDir) && is_writable($coreDir);
    $checks[] = [
        'name' => 'core/ 目录可写',
        'required' => '需要写入权限',
        'current' => $coreWritable ? '可写' : '不可写',
        'passed' => $coreWritable
    ];
    if (!$checks[count($checks) - 1]['passed']) $allPassed = false;

    // user/uploads 目录可写
    $userUploadsDir = __DIR__ . '/user/uploads';
    $userUploadsWritable = is_dir($userUploadsDir) && is_writable($userUploadsDir);
    $checks[] = [
        'name' => 'user/uploads/ 目录可写',
        'required' => '需要写入权限',
        'current' => $userUploadsWritable ? '可写' : '不可写',
        'passed' => $userUploadsWritable
    ];
    if (!$checks[count($checks) - 1]['passed']) $allPassed = false;

    // sanyue/uploads 目录可写
    $sanyueUploadsDir = __DIR__ . '/sanyue/uploads';
    $sanyueUploadsWritable = is_dir($sanyueUploadsDir) && is_writable($sanyueUploadsDir);
    $checks[] = [
        'name' => 'sanyue/uploads/ 目录可写',
        'required' => '需要写入权限',
        'current' => $sanyueUploadsWritable ? '可写' : '不可写',
        'passed' => $sanyueUploadsWritable
    ];
    if (!$checks[count($checks) - 1]['passed']) $allPassed = false;

    return [
        'success' => true,
        'allPassed' => $allPassed,
        'checks' => $checks
    ];
}

/**
 * 测试数据库连接
 */
function testDatabase($data) {
    $host = $data['db_host'] ?? '';
    $name = $data['db_name'] ?? '';
    $user = $data['db_user'] ?? '';
    $pass = $data['db_pass'] ?? '';

    if (empty($host) || empty($name) || empty($user)) {
        return ['success' => false, 'message' => '请填写完整的数据库信息'];
    }

    try {
        $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        return ['success' => true, 'message' => '数据库连接成功'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => '数据库连接失败：' . $e->getMessage()];
    }
}

/**
 * 执行安装
 */
function doInstall($data) {
    $dbHost = $data['db_host'] ?? '';
    $dbName = $data['db_name'] ?? '';
    $dbUser = $data['db_user'] ?? '';
    $dbPass = $data['db_pass'] ?? '';
    $siteName = $data['site_name'] ?? 'Vision';
    $siteUrl = $data['site_url'] ?? '';
    $adminUser = $data['admin_user'] ?? '';
    $adminPass = $data['admin_pass'] ?? '';

    // 验证必填项
    if (empty($dbHost) || empty($dbName) || empty($dbUser) || empty($adminUser) || empty($adminPass)) {
        return ['success' => false, 'message' => '请填写所有必填项'];
    }

    try {
        // 1. 测试数据库连接
        $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);

        // 2. 导入 SQL 文件
        $sqlFile = __DIR__ . '/sql/install.sql';
        if (!file_exists($sqlFile)) {
            return ['success' => false, 'message' => 'SQL 文件不存在'];
        }

        $sql = file_get_contents($sqlFile);

        // 移除注释和空行，分割 SQL 语句
        $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);
        $sql = preg_replace('/^--.*$/m', '', $sql);
        $sql = preg_replace('/^#.*$/m', '', $sql);

        // 按分号分割，但保留存储过程等
        $statements = [];
        $buffer = '';
        $lines = explode("\n", $sql);

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            $buffer .= $line . "\n";

            if (substr($line, -1) === ';') {
                $stmt = trim($buffer);
                if (!empty($stmt)) {
                    $statements[] = $stmt;
                }
                $buffer = '';
            }
        }

        // 执行 SQL 语句
        foreach ($statements as $statement) {
            if (!empty(trim($statement))) {
                $pdo->exec($statement);
            }
        }

        // 3. 更新管理员账号
        $hashedPassword = password_hash($adminPass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE admins SET username = ?, password = ? WHERE id = 1");
        $stmt->execute([$adminUser, $hashedPassword]);

        // 4. 更新站点设置
        $stmt = $pdo->prepare("UPDATE settings SET value = ? WHERE `group` = 'basic' AND `key` = 'site_name'");
        $stmt->execute([$siteName]);

        // 5. 生成 config.php
        $configContent = "<?php\n";
        $configContent .= "/**\n";
        $configContent .= " * 全局配置文件\n";
        $configContent .= " * 由安装程序自动生成于 " . date('Y-m-d H:i:s') . "\n";
        $configContent .= " */\n\n";
        $configContent .= "// 数据库配置\n";
        $configContent .= "define('DB_HOST', '" . addslashes($dbHost) . "');\n";
        $configContent .= "define('DB_NAME', '" . addslashes($dbName) . "');\n";
        $configContent .= "define('DB_USER', '" . addslashes($dbUser) . "');\n";
        $configContent .= "define('DB_PASS', '" . addslashes($dbPass) . "');\n\n";
        $configContent .= "// 全局配置\n";
        $configContent .= "define('SITE_URL', '" . addslashes($siteUrl) . "');\n";
        $configContent .= "define('SITE_NAME', '" . addslashes($siteName) . "');\n\n";
        $configContent .= "// 时区设置\n";
        $configContent .= "date_default_timezone_set('Asia/Shanghai');\n\n";
        $configContent .= "// 错误报告（生产环境请设为 0）\n";
        $configContent .= "error_reporting(0);\n";
        $configContent .= "ini_set('display_errors', 0);\n";

        $configFile = __DIR__ . '/core/config.php';
        if (file_put_contents($configFile, $configContent) === false) {
            return ['success' => false, 'message' => '无法写入配置文件'];
        }

        // 6. 创建安装锁文件
        $lockFile = __DIR__ . '/core/install.lock';
        $lockContent = "安装时间: " . date('Y-m-d H:i:s') . "\n";
        $lockContent .= "安装版本: Vision 1.0\n";
        file_put_contents($lockFile, $lockContent);

        return [
            'success' => true,
            'message' => '安装成功',
            'data' => [
                'admin_user' => $adminUser,
                'site_name' => $siteName
            ]
        ];

    } catch (PDOException $e) {
        return ['success' => false, 'message' => '数据库错误：' . $e->getMessage()];
    } catch (Exception $e) {
        return ['success' => false, 'message' => '安装失败：' . $e->getMessage()];
    }
}

// 如果不是 POST 请求，显示安装界面
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vision 安装向导</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+SC:wght@400;500;700&display=swap');
        body { font-family: 'Inter', 'Noto Sans SC', -apple-system, BlinkMacSystemFont, sans-serif; }
        .step-indicator { transition: all 0.3s ease; }
        .step-indicator.active { background: #2563eb; color: white; }
        .step-indicator.completed { background: #10b981; color: white; }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen py-8 px-4">

    <div class="max-w-4xl mx-auto">

        <!-- 头部 -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-gray-900 mb-2">Vision 安装向导</h1>
            <p class="text-gray-600">欢迎使用 Vision，请按照步骤完成系统安装</p>
        </div>

        <!-- 步骤指示器 -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center flex-1">
                    <div class="step-indicator active flex items-center justify-center w-10 h-10 rounded-full bg-gray-200 text-gray-600 font-bold" id="step-1-indicator">1</div>
                    <div class="flex-1 h-1 bg-gray-200 mx-2" id="line-1"></div>
                </div>
                <div class="flex items-center flex-1">
                    <div class="step-indicator flex items-center justify-center w-10 h-10 rounded-full bg-gray-200 text-gray-600 font-bold" id="step-2-indicator">2</div>
                    <div class="flex-1 h-1 bg-gray-200 mx-2" id="line-2"></div>
                </div>
                <div class="flex items-center flex-1">
                    <div class="step-indicator flex items-center justify-center w-10 h-10 rounded-full bg-gray-200 text-gray-600 font-bold" id="step-3-indicator">3</div>
                    <div class="flex-1 h-1 bg-gray-200 mx-2" id="line-3"></div>
                </div>
                <div class="step-indicator flex items-center justify-center w-10 h-10 rounded-full bg-gray-200 text-gray-600 font-bold" id="step-4-indicator">4</div>
            </div>
            <div class="flex justify-between mt-3 text-sm">
                <span class="text-gray-600 flex-1 text-center">环境检测</span>
                <span class="text-gray-600 flex-1 text-center">数据库配置</span>
                <span class="text-gray-600 flex-1 text-center">站点配置</span>
                <span class="text-gray-600 flex-1 text-center">完成安装</span>
            </div>
        </div>

        <!-- 主内容区 -->
        <div class="bg-white rounded-xl shadow-lg p-8">

            <!-- 步骤 1: 环境检测 -->
            <div id="step-1" class="step-content">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">
                    <i class="fa-solid fa-server text-blue-600 mr-2"></i>环境检测
                </h2>
                <div id="env-check-results" class="space-y-3 mb-6">
                    <div class="text-center py-8">
                        <i class="fa-solid fa-spinner fa-spin text-4xl text-blue-600 mb-4"></i>
                        <p class="text-gray-600">正在检测运行环境...</p>
                    </div>
                </div>
                <div class="flex justify-end">
                    <button onclick="nextStep(2)" id="step-1-next" class="px-6 py-3 bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700 transition-all disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                        下一步 <i class="fa-solid fa-arrow-right ml-2"></i>
                    </button>
                </div>
            </div>

            <!-- 步骤 2: 数据库配置 -->
            <div id="step-2" class="step-content hidden">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">
                    <i class="fa-solid fa-database text-blue-600 mr-2"></i>数据库配置
                </h2>

                <div id="db-alert" class="hidden rounded-xl p-4 text-sm mb-4"></div>

                <form id="db-form" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">数据库主机 <span class="text-red-500">*</span></label>
                        <input type="text" name="db_host" value="localhost" required
                               class="block w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">数据库名称 <span class="text-red-500">*</span></label>
                        <input type="text" name="db_name" value="vision" required
                               class="block w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">数据库用户名 <span class="text-red-500">*</span></label>
                        <input type="text" name="db_user" required
                               class="block w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">数据库密码</label>
                        <input type="password" name="db_pass"
                               class="block w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all">
                    </div>
                    <div class="pt-2">
                        <button type="button" onclick="testDbConnection()" id="test-db-btn"
                                class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-bold hover:bg-green-700 transition-all">
                            <i class="fa-solid fa-plug mr-2"></i>测试连接
                        </button>
                    </div>
                </form>

                <div class="flex justify-between mt-8">
                    <button onclick="prevStep(1)" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-xl font-bold hover:bg-gray-300 transition-all">
                        <i class="fa-solid fa-arrow-left mr-2"></i>上一步
                    </button>
                    <button onclick="nextStep(3)" id="step-2-next" class="px-6 py-3 bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700 transition-all disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                        下一步 <i class="fa-solid fa-arrow-right ml-2"></i>
                    </button>
                </div>
            </div>

            <!-- 步骤 3: 站点配置 -->
            <div id="step-3" class="step-content hidden">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">
                    <i class="fa-solid fa-globe text-blue-600 mr-2"></i>站点配置
                </h2>

                <form id="site-form" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">站点名称 <span class="text-red-500">*</span></label>
                        <input type="text" name="site_name" value="Vision" required
                               class="block w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">站点 URL</label>
                        <input type="url" name="site_url" placeholder="http://localhost/"
                               class="block w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all">
                        <p class="text-xs text-gray-500 mt-1">例如: http://localhost/ 或 https://yourdomain.com/</p>
                    </div>
                    <div class="border-t pt-4 mt-6">
                        <h3 class="text-lg font-bold text-gray-900 mb-4">管理员账号</h3>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">管理员用户名 <span class="text-red-500">*</span></label>
                                <input type="text" name="admin_user" required
                                       class="block w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">管理员密码 <span class="text-red-500">*</span></label>
                                <input type="password" name="admin_pass" required minlength="6"
                                       class="block w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all">
                                <p class="text-xs text-gray-500 mt-1">密码长度至少 6 位</p>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="flex justify-between mt-8">
                    <button onclick="prevStep(2)" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-xl font-bold hover:bg-gray-300 transition-all">
                        <i class="fa-solid fa-arrow-left mr-2"></i>上一步
                    </button>
                    <button onclick="startInstall()" id="install-btn" class="px-6 py-3 bg-green-600 text-white rounded-xl font-bold hover:bg-green-700 transition-all">
                        <i class="fa-solid fa-rocket mr-2"></i>开始安装
                    </button>
                </div>
            </div>

            <!-- 步骤 4: 完成安装 -->
            <div id="step-4" class="step-content hidden">
                <div id="install-progress" class="text-center py-8">
                    <i class="fa-solid fa-spinner fa-spin text-6xl text-blue-600 mb-6"></i>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">正在安装...</h2>
                    <p class="text-gray-600">请稍候，系统正在配置中</p>
                </div>

                <div id="install-success" class="hidden text-center py-8">
                    <div class="text-green-500 text-6xl mb-6">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <h2 class="text-3xl font-bold text-gray-900 mb-4">安装成功！</h2>
                    <p class="text-gray-600 mb-2">恭喜，Vision 已成功安装到您的服务器</p>
                    <div class="bg-blue-50 border border-blue-200 rounded-xl p-6 my-6 text-left max-w-md mx-auto">
                        <h3 class="font-bold text-gray-900 mb-3">登录信息</h3>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">管理员账号:</span>
                                <span class="font-bold" id="final-admin-user"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">站点名称:</span>
                                <span class="font-bold" id="final-site-name"></span>
                            </div>
                        </div>
                    </div>
                    <div class="space-x-4">
                        <a href="user/" class="inline-block px-6 py-3 bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700 transition-all">
                            <i class="fa-solid fa-user mr-2"></i>访问用户端
                        </a>
                        <a href="sanyue/" class="inline-block px-6 py-3 bg-purple-600 text-white rounded-xl font-bold hover:bg-purple-700 transition-all">
                            <i class="fa-solid fa-shield-halved mr-2"></i>访问管理后台
                        </a>
                    </div>
                </div>

                <div id="install-error" class="hidden text-center py-8">
                    <div class="text-red-500 text-6xl mb-6">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </div>
                    <h2 class="text-3xl font-bold text-gray-900 mb-4">安装失败</h2>
                    <p class="text-red-600 mb-6" id="error-message"></p>
                    <button onclick="prevStep(3)" class="px-6 py-3 bg-gray-600 text-white rounded-xl font-bold hover:bg-gray-700 transition-all">
                        <i class="fa-solid fa-arrow-left mr-2"></i>返回重试
                    </button>
                </div>
            </div>

        </div>

        <!-- 版权 -->
        <p class="text-center text-sm text-gray-600 mt-6">
            &copy; <?php echo date('Y'); ?> Vision. All rights reserved.
        </p>
    </div>

    <script>
        let currentStep = 1;
        let dbConfig = {};

        // 页面加载时检查环境
        window.addEventListener('DOMContentLoaded', function() {
            checkEnvironment();
        });

        // 检查环境
        async function checkEnvironment() {
            try {
                const formData = new FormData();
                formData.append('action', 'check_env');

                const response = await fetch('install.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    displayEnvResults(data.checks, data.allPassed);
                    if (data.allPassed) {
                        document.getElementById('step-1-next').disabled = false;
                    }
                }
            } catch (error) {
                document.getElementById('env-check-results').innerHTML =
                    '<div class="bg-red-50 text-red-600 p-4 rounded-xl">检测失败: ' + error.message + '</div>';
            }
        }

        // 显示环境检测结果
        function displayEnvResults(checks, allPassed) {
            let html = '<div class="space-y-3">';
            checks.forEach(check => {
                const icon = check.passed ?
                    '<i class="fa-solid fa-circle-check text-green-500"></i>' :
                    '<i class="fa-solid fa-circle-xmark text-red-500"></i>';
                const bgColor = check.passed ? 'bg-green-50' : 'bg-red-50';

                html += `
                    <div class="${bgColor} p-4 rounded-xl flex items-center justify-between">
                        <div class="flex items-center">
                            <span class="text-2xl mr-3">${icon}</span>
                            <div>
                                <div class="font-bold text-gray-900">${check.name}</div>
                                <div class="text-sm text-gray-600">要求: ${check.required} | 当前: ${check.current}</div>
                            </div>
                        </div>
                    </div>
                `;
            });
            html += '</div>';

            if (!allPassed) {
                html += '<div class="bg-yellow-50 border border-yellow-200 text-yellow-800 p-4 rounded-xl mt-4">';
                html += '<i class="fa-solid fa-triangle-exclamation mr-2"></i>';
                html += '部分检测项未通过，请先解决环境问题后再继续安装';
                html += '</div>';
            }

            document.getElementById('env-check-results').innerHTML = html;
        }

        // 测试数据库连接
        async function testDbConnection() {
            const form = document.getElementById('db-form');
            const formData = new FormData(form);
            formData.append('action', 'test_db');

            const btn = document.getElementById('test-db-btn');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>测试中...';

            try {
                const response = await fetch('install.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                showDbAlert(data.message, data.success ? 'success' : 'error');

                if (data.success) {
                    // 保存数据库配置
                    dbConfig = {
                        db_host: formData.get('db_host'),
                        db_name: formData.get('db_name'),
                        db_user: formData.get('db_user'),
                        db_pass: formData.get('db_pass')
                    };
                    document.getElementById('step-2-next').disabled = false;
                }
            } catch (error) {
                showDbAlert('测试失败: ' + error.message, 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }

        // 显示数据库提示
        function showDbAlert(message, type) {
            const alert = document.getElementById('db-alert');
            alert.className = 'rounded-xl p-4 text-sm mb-4 ' +
                (type === 'success' ? 'bg-green-50 text-green-600' : 'bg-red-50 text-red-600');
            alert.textContent = message;
            alert.classList.remove('hidden');
        }

        // 开始安装
        async function startInstall() {
            const siteForm = document.getElementById('site-form');
            if (!siteForm.checkValidity()) {
                siteForm.reportValidity();
                return;
            }

            // 切换到步骤 4
            nextStep(4);

            const formData = new FormData(siteForm);
            formData.append('action', 'do_install');

            // 添加数据库配置
            Object.keys(dbConfig).forEach(key => {
                formData.append(key, dbConfig[key]);
            });

            try {
                const response = await fetch('install.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                document.getElementById('install-progress').classList.add('hidden');

                if (data.success) {
                    document.getElementById('final-admin-user').textContent = data.data.admin_user;
                    document.getElementById('final-site-name').textContent = data.data.site_name;
                    document.getElementById('install-success').classList.remove('hidden');
                } else {
                    document.getElementById('error-message').textContent = data.message;
                    document.getElementById('install-error').classList.remove('hidden');
                }
            } catch (error) {
                document.getElementById('install-progress').classList.add('hidden');
                document.getElementById('error-message').textContent = '安装失败: ' + error.message;
                document.getElementById('install-error').classList.remove('hidden');
            }
        }

        // 切换步骤
        function nextStep(step) {
            document.getElementById('step-' + currentStep).classList.add('hidden');
            document.getElementById('step-' + step).classList.remove('hidden');

            // 更新指示器
            document.getElementById('step-' + currentStep + '-indicator').classList.remove('active');
            document.getElementById('step-' + currentStep + '-indicator').classList.add('completed');
            document.getElementById('step-' + step + '-indicator').classList.add('active');

            currentStep = step;
        }

        function prevStep(step) {
            document.getElementById('step-' + currentStep).classList.add('hidden');
            document.getElementById('step-' + step).classList.remove('hidden');

            // 更新指示器
            document.getElementById('step-' + currentStep + '-indicator').classList.remove('active');
            document.getElementById('step-' + step + '-indicator').classList.remove('completed');
            document.getElementById('step-' + step + '-indicator').classList.add('active');

            currentStep = step;
        }
    </script>
</body>
</html>
