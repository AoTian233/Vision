# RedNote AI Panel - 快速开始指南

## 🎯 5 分钟快速部署

### 前置要求

- PHP >= 7.0
- MySQL >= 5.7
- Web 服务器（Apache/Nginx）

### 安装步骤

1. **下载项目**

```bash
git clone https://github.com/AoTian233/rednote-ai-panel.git
cd rednote-ai-panel
```

2. **创建数据库**

```sql
CREATE DATABASE rednote_ai_panel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

3. **配置 Web 服务器**

将网站根目录指向 `rednote-ai-panel` 项目目录。

4. **访问安装向导**

在浏览器中访问：`http://your-domain.com/`

系统会自动跳转到安装向导，按照提示完成 4 个步骤：

- ✅ 环境检测
- 🗄️ 数据库配置
- ⚙️ 站点配置
- 🎉 完成安装

5. **开始使用**

- 用户前台：`http://your-domain.com/user/`
- 管理后台：`http://your-domain.com/sanyue/`

## 📸 功能预览

### 用户前台

- 用户注册/登录
- 个人资料管理
- 小红书 AI 创作
- 临时邮箱
- 充值卡使用

### 管理后台

- 用户管理
- 邀请码管理
- 充值卡管理
- 系统设置
- 数据统计

## 🔧 常见问题

### 安装时提示"目录不可写"

```bash
chmod -R 755 core/ user/uploads/ sanyue/uploads/
chown -R www-data:www-data core/ user/uploads/ sanyue/uploads/
```

### 如何重新安装

删除以下文件后重新访问网站：

```bash
rm core/config.php
rm core/install.lock
```

### 忘记管理员密码

在数据库中执行：

```sql
UPDATE admins SET password = '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy' WHERE id = 1;
```

密码将重置为：`admin123`

## 📚 更多文档

- [完整文档](README.md)
- [贡献指南](CONTRIBUTING.md)
- [安全策略](SECURITY.md)
- [更新日志](CHANGELOG.md)

## 💬 获取帮助

- [提交 Issue](https://github.com/AoTian233/rednote-ai-panel/issues)
- [查看文档](https://github.com/AoTian233/rednote-ai-panel/wiki)

## ⭐ 支持项目

如果这个项目对你有帮助，请给我们一个 Star！
