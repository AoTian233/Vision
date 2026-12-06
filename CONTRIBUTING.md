# 贡献指南

感谢你对 RedNote AI Panel 项目的关注！我们欢迎任何形式的贡献。

## 如何贡献

### 报告 Bug

如果你发现了 Bug，请通过 GitHub Issues 提交，并包含以下信息：

- Bug 的详细描述
- 复现步骤
- 预期行为和实际行为
- 环境信息（PHP 版本、MySQL 版本、操作系统等）
- 相关的错误日志或截图

### 提出新功能

如果你有新功能的想法，欢迎通过 GitHub Issues 提出，并说明：

- 功能的详细描述
- 使用场景
- 为什么这个功能对项目有价值

### 提交代码

1. **Fork 项目**

点击 GitHub 页面右上角的 Fork 按钮。

2. **克隆到本地**

```bash
git clone https://github.com/AoTian233/rednote-ai-panel.git
cd rednote-ai-panel
```

3. **创建分支**

```bash
git checkout -b feature/your-feature-name
```

分支命名规范：
- 新功能：`feature/功能名称`
- Bug 修复：`fix/bug描述`
- 文档更新：`docs/文档说明`

4. **进行修改**

- 遵循项目的代码风格
- 添加必要的注释
- 确保代码可以正常运行

5. **提交更改**

```bash
git add .
git commit -m "feat: 添加新功能描述"
```

提交信息规范：
- `feat`: 新功能
- `fix`: Bug 修复
- `docs`: 文档更新
- `style`: 代码格式调整
- `refactor`: 代码重构
- `test`: 测试相关
- `chore`: 构建/工具相关

6. **推送到 GitHub**

```bash
git push origin feature/your-feature-name
```

7. **创建 Pull Request**

在 GitHub 上创建 Pull Request，并详细描述你的更改。

## 代码规范

### PHP 代码风格

- 使用 4 个空格缩进
- 类名使用 PascalCase
- 方法名和变量名使用 camelCase
- 常量使用 UPPER_CASE
- 每个文件开头添加文件说明注释

示例：

```php
<?php
/**
 * 用户管理类
 */
class UserManager {
    private $db;

    /**
     * 获取用户信息
     * @param int $userId 用户ID
     * @return array|null
     */
    public function getUserInfo($userId) {
        // 实现代码
    }
}
```

### 数据库规范

- 表名使用小写，单词之间用下划线分隔
- 字段名使用小写，单词之间用下划线分隔
- 主键统一使用 `id`
- 时间字段使用 `created_at`、`updated_at`
- 软删除使用 `deleted_at`

### 前端代码风格

- HTML 使用 2 个空格缩进
- CSS 类名使用 kebab-case 或 Tailwind CSS 工具类
- JavaScript 使用 2 个空格缩进
- 变量名使用 camelCase

## 安全注意事项

- 所有用户输入必须进行验证和过滤
- 使用 PDO 预处理语句防止 SQL 注入
- 使用 `htmlspecialchars()` 防止 XSS 攻击
- 敏感操作需要权限验证
- 不要在代码中硬编码密码或密钥

## 测试

在提交 Pull Request 之前，请确保：

- 代码可以正常运行
- 没有引入新的 Bug
- 不会破坏现有功能
- 在不同浏览器中测试（如适用）

## 文档

如果你的更改涉及到：

- 新功能：请更新 README.md
- API 变更：请更新相关文档
- 配置变更：请更新配置说明

## 许可证

提交代码即表示你同意将代码以 MIT License 开源。

## 联系方式

如有任何问题，欢迎通过 GitHub Issues 联系我们。

感谢你的贡献！🎉
