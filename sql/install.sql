-- MySQL dump 10.13  Distrib 5.7.44, for Linux (x86_64)
--
-- Vision 数据库安装脚本
-- ------------------------------------------------------
-- Server version	5.7.44-log

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL COMMENT '用户名',
  `password` varchar(255) NOT NULL COMMENT '密码（加密）',
  `email` varchar(100) DEFAULT NULL COMMENT '邮箱',
  `avatar` varchar(255) DEFAULT NULL COMMENT '头像路径',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1=启用，0=禁用',
  `last_login` datetime DEFAULT NULL COMMENT '最后登录时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COMMENT='管理员表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `invite_code_logs`
--

DROP TABLE IF EXISTS `invite_code_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invite_code_logs` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `invite_code_id` int(11) unsigned NOT NULL COMMENT '邀请码ID',
  `user_id` int(11) unsigned NOT NULL COMMENT '使用用户ID',
  `ip` varchar(45) DEFAULT NULL COMMENT '使用时IP',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '使用时间',
  PRIMARY KEY (`id`),
  KEY `code_id` (`invite_code_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COMMENT='邀请码使用记录';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `invite_codes`
--

DROP TABLE IF EXISTS `invite_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invite_codes` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(32) NOT NULL COMMENT '邀请码',
  `type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '类型：1=一次性，2=多次使用',
  `max_uses` int(11) NOT NULL DEFAULT '1' COMMENT '最大使用次数',
  `used_count` int(11) NOT NULL DEFAULT '0' COMMENT '已使用次数',
  `reward_points` int(11) NOT NULL DEFAULT '0' COMMENT '奖励积分',
  `reward_balance` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '奖励余额',
  `expire_at` datetime DEFAULT NULL COMMENT '过期时间，NULL表示永不过期',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1=启用，0=禁用',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `created_by` int(11) unsigned DEFAULT NULL COMMENT '创建人ID',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `status` (`status`),
  KEY `expire_at` (`expire_at`)
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COMMENT='邀请码表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `recharge_card_logs`
--

DROP TABLE IF EXISTS `recharge_card_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recharge_card_logs` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `card_id` int(11) unsigned NOT NULL COMMENT '卡密ID',
  `user_id` int(11) unsigned NOT NULL COMMENT '使用用户ID',
  `balance` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '充值余额',
  `points` int(11) NOT NULL DEFAULT '0' COMMENT '充值积分',
  `ip` varchar(45) DEFAULT NULL COMMENT '使用时IP',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '使用时间',
  PRIMARY KEY (`id`),
  KEY `card_id` (`card_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COMMENT='卡密使用记录表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `recharge_cards`
--

DROP TABLE IF EXISTS `recharge_cards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recharge_cards` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `card_no` varchar(32) NOT NULL COMMENT '卡密号',
  `card_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '类型：1=余额卡，2=积分卡，3=混合卡',
  `use_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '使用类型：1=一次性，2=多次使用(每人一次)，3=多次使用(每人不限)',
  `max_uses` int(11) NOT NULL DEFAULT '1' COMMENT '最大使用次数',
  `used_count` int(11) NOT NULL DEFAULT '0' COMMENT '已使用次数',
  `balance` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '充值余额',
  `points` int(11) NOT NULL DEFAULT '0' COMMENT '充值积分',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '状态：0=未使用，1=已使用，2=已禁用',
  `used_by` int(11) unsigned DEFAULT NULL COMMENT '使用者用户ID',
  `used_at` datetime DEFAULT NULL COMMENT '使用时间',
  `used_ip` varchar(45) DEFAULT NULL COMMENT '使用时IP',
  `expire_at` datetime DEFAULT NULL COMMENT '过期时间，NULL表示永不过期',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `batch_no` varchar(32) DEFAULT NULL COMMENT '批次号（批量生成时使用）',
  `created_by` int(11) unsigned DEFAULT NULL COMMENT '创建人ID',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `card_no` (`card_no`),
  KEY `status` (`status`),
  KEY `used_by` (`used_by`),
  KEY `batch_no` (`batch_no`),
  KEY `expire_at` (`expire_at`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COMMENT='充值卡密表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `group` varchar(50) NOT NULL DEFAULT 'basic' COMMENT '设置分组',
  `key` varchar(100) NOT NULL COMMENT '设置键名',
  `value` text COMMENT '设置值',
  `type` varchar(20) NOT NULL DEFAULT 'text' COMMENT '值类型：text/number/boolean/json/image',
  `title` varchar(100) DEFAULT NULL COMMENT '设置标题',
  `description` varchar(255) DEFAULT NULL COMMENT '设置说明',
  `options` text COMMENT '选项配置（JSON格式，用于select/radio等）',
  `sort` int(11) NOT NULL DEFAULT '0' COMMENT '排序',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `group_key` (`group`,`key`),
  KEY `group` (`group`),
  KEY `sort` (`sort`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COMMENT='系统设置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `tempmail_config`
--

DROP TABLE IF EXISTS `tempmail_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tempmail_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `key` varchar(50) NOT NULL COMMENT '配置键',
  `value` text COMMENT '配置值',
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COMMENT='临时邮箱配置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `tempmail_domains`
--

DROP TABLE IF EXISTS `tempmail_domains`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tempmail_domains` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `domain` varchar(100) NOT NULL COMMENT '域名后缀',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：0=禁用，1=启用',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `domain` (`domain`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COMMENT='临时邮箱域名表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `tempmail_emails`
--

DROP TABLE IF EXISTS `tempmail_emails`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tempmail_emails` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `email` varchar(100) NOT NULL COMMENT '邮箱地址',
  `expire_time` varchar(20) DEFAULT 'forever' COMMENT '过期时间类型：1h/24h/3d/forever',
  `expire_at` datetime DEFAULT NULL COMMENT '过期时间',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `user_id` (`user_id`),
  KEY `expire_at` (`expire_at`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COMMENT='用户临时邮箱表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `tempmail_mails`
--

DROP TABLE IF EXISTS `tempmail_mails`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tempmail_mails` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email_id` int(11) NOT NULL COMMENT '邮箱ID',
  `from_email` varchar(255) NOT NULL COMMENT '发件人邮箱',
  `from_name` varchar(100) DEFAULT NULL COMMENT '发件人名称',
  `subject` varchar(500) DEFAULT NULL COMMENT '邮件主题',
  `body_text` mediumtext COMMENT '纯文本内容',
  `body_html` mediumtext COMMENT 'HTML内容',
  `is_read` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否已读',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '接收时间',
  PRIMARY KEY (`id`),
  KEY `email_id` (`email_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COMMENT='临时邮箱邮件表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL COMMENT '用户名',
  `password` varchar(255) NOT NULL COMMENT '密码',
  `nickname` varchar(50) DEFAULT NULL COMMENT '昵称',
  `email` varchar(100) DEFAULT NULL COMMENT '邮箱',
  `phone` varchar(20) DEFAULT NULL COMMENT '手机号',
  `avatar` varchar(255) DEFAULT NULL COMMENT '头像',
  `invite_code` varchar(20) DEFAULT NULL COMMENT '邀请码',
  `inviter_id` int(11) unsigned DEFAULT NULL COMMENT '推荐人ID',
  `balance` decimal(10,2) DEFAULT '0.00' COMMENT '余额',
  `points` int(11) DEFAULT '0' COMMENT '积分',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1=正常，0=禁用',
  `remember_token` varchar(100) DEFAULT NULL COMMENT '记住登录token',
  `remember_expire` datetime DEFAULT NULL COMMENT '记住登录过期时间',
  `reset_code` varchar(10) DEFAULT NULL COMMENT '密码重置验证码',
  `reset_code_expire` datetime DEFAULT NULL COMMENT '验证码过期时间',
  `last_login` datetime DEFAULT NULL COMMENT '最后登录时间',
  `last_ip` varchar(45) DEFAULT NULL COMMENT '最后登录IP',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '注册时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `phone` (`phone`),
  UNIQUE KEY `invite_code` (`invite_code`),
  KEY `inviter_id` (`inviter_id`),
  KEY `status` (`status`),
  KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=124 DEFAULT CHARSET=utf8mb4 COMMENT='用户表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `xhs_auto_generate`
--

DROP TABLE IF EXISTS `xhs_auto_generate`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `xhs_auto_generate` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `work_id` int(11) NOT NULL COMMENT '作品ID',
  `total_count` int(11) NOT NULL DEFAULT '0' COMMENT '总图片数',
  `need_generate` int(11) NOT NULL DEFAULT '0' COMMENT '需要生成的数量',
  `completed_count` int(11) NOT NULL DEFAULT '0' COMMENT '已完成数量',
  `failed_count` int(11) NOT NULL DEFAULT '0' COMMENT '失败数量',
  `current_index` int(11) NOT NULL DEFAULT '0' COMMENT '当前处理的索引',
  `status` enum('pending','processing','completed','failed','stopped') NOT NULL DEFAULT 'pending' COMMENT '状态',
  `error_message` varchar(500) DEFAULT NULL COMMENT '错误信息',
  `created_at` datetime NOT NULL COMMENT '创建时间',
  `started_at` datetime DEFAULT NULL COMMENT '开始执行时间',
  `completed_at` datetime DEFAULT NULL COMMENT '完成时间',
  PRIMARY KEY (`id`),
  KEY `idx_user_work` (`user_id`,`work_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COMMENT='自动生成任务表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `xhs_cleanup_logs`
--

DROP TABLE IF EXISTS `xhs_cleanup_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `xhs_cleanup_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `temp_deleted` int(11) NOT NULL DEFAULT '0' COMMENT '临时图片删除数量',
  `orphan_deleted` int(11) NOT NULL DEFAULT '0' COMMENT '孤立图片删除数量',
  `executed_at` datetime NOT NULL COMMENT '执行时间',
  PRIMARY KEY (`id`),
  KEY `idx_executed_at` (`executed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='图片清理日志表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `xhs_config`
--

DROP TABLE IF EXISTS `xhs_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `xhs_config` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `group` varchar(50) NOT NULL COMMENT '配置分组：price/chat/image',
  `key` varchar(100) NOT NULL COMMENT '配置键名',
  `value` text COMMENT '配置值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `group_key` (`group`,`key`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COMMENT='小红书配置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `xhs_tasks`
--

DROP TABLE IF EXISTS `xhs_tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `xhs_tasks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `work_id` int(10) unsigned NOT NULL,
  `task_type` enum('storyboard','image') DEFAULT 'image' COMMENT '任务类型：storyboard=分镜生成，image=图片生成',
  `image_index` tinyint(3) unsigned DEFAULT NULL COMMENT '图片索引（仅图片生成任务）',
  `prompt` text COMMENT '生成提示词（仅图片生成任务）',
  `ref_images` json DEFAULT NULL COMMENT '参考图片',
  `ratio` varchar(10) DEFAULT '3:4' COMMENT '图片比例',
  `quality` varchar(10) DEFAULT '1k' COMMENT '图片质量',
  `status` enum('pending','processing','completed','failed') DEFAULT 'pending' COMMENT '任务状态',
  `result_image` varchar(500) DEFAULT NULL COMMENT '生成的图片URL（仅图片生成任务）',
  `result_data` json DEFAULT NULL COMMENT '生成结果数据（分镜生成任务）',
  `error_message` varchar(500) DEFAULT NULL COMMENT '错误信息',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `started_at` datetime DEFAULT NULL COMMENT '开始执行时间',
  `completed_at` datetime DEFAULT NULL COMMENT '完成时间',
  PRIMARY KEY (`id`),
  KEY `idx_user_work` (`user_id`,`work_id`),
  KEY `idx_type_status` (`task_type`,`status`),
  KEY `idx_status` (`status`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=134 DEFAULT CHARSET=utf8mb4 COMMENT='任务队列';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `xhs_works`
--

DROP TABLE IF EXISTS `xhs_works`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `xhs_works` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `title` varchar(255) DEFAULT '' COMMENT '小红书标题',
  `description` text COMMENT '创作需求描述（第一步）',
  `content` text COMMENT '文案内容（第二步）',
  `image_count` int(11) DEFAULT '4' COMMENT '生成图片数量',
  `image_ratio` varchar(10) DEFAULT '3:4' COMMENT '图片比例',
  `image_quality` varchar(20) DEFAULT '1k' COMMENT '图片画质: 1k/2k',
  `ref_images` text COMMENT '参考图片JSON数组',
  `images` text COMMENT '生成的图片JSON数组',
  `topics` text COMMENT '话题标签JSON数组',
  `storyboards` text COMMENT '分镜方案JSON数组',
  `step` tinyint(1) DEFAULT '1' COMMENT '当前步骤: 1=创建, 2=方案编辑, 3=完成',
  `status` varchar(20) DEFAULT 'draft' COMMENT '状态: draft/generating/completed/failed',
  `created_at` datetime NOT NULL COMMENT '创建时间',
  `updated_at` datetime NOT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COMMENT='小红书作品表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Dumping events for database 'vision'
--

--
-- Dumping routines for database 'vision'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed

-- ========================================
-- 默认初始数据
-- ========================================

-- 默认管理员账号: admin / admin123 (请登录后立即修改密码)
INSERT INTO `admins` (`username`, `password`, `email`, `status`) VALUES
('admin', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'admin@example.com', 1);

-- 默认系统设置
INSERT INTO `settings` (`group`, `key`, `value`, `type`, `title`, `description`, `sort`) VALUES
('basic', 'site_name', 'Vision', 'text', '网站名称', '显示在浏览器标题和后台顶部', 1),
('basic', 'site_logo', '', 'image', '网站Logo', '建议尺寸：200x50px', 2),
('basic', 'site_favicon', '', 'image', '网站图标', 'favicon.ico，建议尺寸：32x32px', 3),
('basic', 'site_description', '', 'textarea', '网站描述', 'SEO描述信息', 4),
('basic', 'site_keywords', '', 'text', '网站关键词', 'SEO关键词，多个用逗号分隔', 5),
('basic', 'site_icp', '', 'text', 'ICP备案号', '网站底部显示的备案号', 6),
('basic', 'site_copyright', '', 'text', '版权信息', '网站底部版权文字', 7),
('basic', 'contact_wechat', '', 'text', '客服微信号', '客服的微信号码', 10),
('basic', 'contact_qrcode', '', 'image', '客服微信二维码', '客服微信二维码图片，建议尺寸：300x300px', 11),
('basic', 'contact_work_time', '9:00-21:00', 'text', '客服工作时间', '显示在联系客服弹窗底部', 12),
('user', 'register_enabled', '1', 'boolean', '开放注册', '是否允许新用户注册', 1),
('user', 'register_verify', 'none', 'select', '注册验证方式', '新用户注册时的验证方式', 2),
('user', 'register_invite_only', '0', 'boolean', '仅邀请注册', '是否只允许通过邀请码注册', 3),
('user', 'register_default_points', '0', 'number', '注册赠送积分', '新用户注册时赠送的积分数量', 4),
('user', 'register_default_balance', '0.00', 'number', '注册赠送余额', '新用户注册时赠送的余额', 5),
('user', 'password_min_length', '6', 'number', '密码最小长度', '用户密码的最小长度要求', 6),
('upload', 'upload_max_size', '10', 'number', '最大上传大小', '单位：MB', 1),
('upload', 'upload_allowed_types', 'jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx', 'text', '允许的文件类型', '多个类型用逗号分隔', 2),
('upload', 'upload_image_types', 'jpg,jpeg,png,gif,webp', 'text', '允许的图片类型', '多个类型用逗号分隔', 3),
('upload', 'upload_path', '/uploads', 'text', '上传目录', '文件上传保存的目录路径', 4),
('email', 'smtp_enabled', '0', 'boolean', '启用SMTP', '是否启用SMTP发送邮件', 1),
('email', 'smtp_host', '', 'text', 'SMTP服务器', 'SMTP服务器地址', 2),
('email', 'smtp_port', '465', 'number', 'SMTP端口', 'SMTP服务器端口', 3),
('email', 'smtp_user', '', 'text', 'SMTP用户名', 'SMTP登录用户名', 4),
('email', 'smtp_pass', '', 'password', 'SMTP密码', 'SMTP登录密码', 5),
('email', 'smtp_secure', 'ssl', 'select', '加密方式', 'SMTP加密方式', 6),
('email', 'smtp_from_name', 'Vision', 'text', '发件人名称', '邮件显示的发件人名称', 7),
('email', 'smtp_from_email', '', 'text', '发件人邮箱', '邮件显示的发件人邮箱', 8),
('security', 'admin_login_limit', '5', 'number', '登录失败限制', '连续登录失败次数限制', 1),
('security', 'admin_lock_time', '30', 'number', '锁定时间', '超过失败次数后锁定的分钟数', 2),
('security', 'api_rate_limit', '60', 'number', 'API请求限制', '每分钟最大API请求次数', 3),
('security', 'allowed_ips', '', 'textarea', 'IP白名单', '允许访问后台的IP地址，每行一个，留空不限制', 4),
('login', 'login_bg_image', '', 'image', '登录页背景图', '用户端登录页面左侧背景图片', 1),
('login', 'register_bg_image', '', 'image', '注册页背景图', '用户端注册页面左侧背景图片', 2),
('login', 'forgot_bg_image', '', 'image', '找回密码页背景图', '用户端找回密码页面左侧背景图片', 3);
