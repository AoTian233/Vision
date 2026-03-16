<?php
/**
 * 邮件发送封装类
 */

require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';
require_once __DIR__ . '/PHPMailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class Mailer {
    private $mail;
    private $lastError = '';

    public function __construct() {
        $this->mail = new PHPMailer(true);
        $this->mail->CharSet = 'UTF-8';
    }

    /**
     * 从数据库配置初始化SMTP
     * @return bool
     */
    public function initFromSettings() {
        // 检查是否启用SMTP
        if (!Settings::get('smtp_enabled', false)) {
            $this->lastError = 'SMTP未启用';
            return false;
        }

        $host = Settings::get('smtp_host', '');
        $port = Settings::get('smtp_port', 465);
        $user = Settings::get('smtp_user', '');
        $pass = Settings::get('smtp_pass', '');
        $secure = Settings::get('smtp_secure', 'ssl');
        $fromName = Settings::get('smtp_from_name', '');
        $fromEmail = Settings::get('smtp_from_email', '');

        if (empty($host) || empty($user) || empty($pass)) {
            $this->lastError = 'SMTP配置不完整';
            return false;
        }

        return $this->configure($host, $port, $user, $pass, $secure, $fromEmail ?: $user, $fromName);
    }

    /**
     * 手动配置SMTP
     */
    public function configure($host, $port, $user, $pass, $secure = 'ssl', $fromEmail = '', $fromName = '') {
        try {
            $this->mail->isSMTP();
            $this->mail->Host = $host;
            $this->mail->Port = $port;
            $this->mail->SMTPAuth = true;
            $this->mail->Username = $user;
            $this->mail->Password = $pass;

            // 加密方式
            if ($secure === 'ssl') {
                $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($secure === 'tls') {
                $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $this->mail->SMTPSecure = '';
                $this->mail->SMTPAutoTLS = false;
            }

            // 发件人
            $this->mail->setFrom($fromEmail ?: $user, $fromName ?: '');

            return true;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * 发送邮件
     * @param string|array $to 收件人邮箱（可以是数组）
     * @param string $subject 主题
     * @param string $body 内容（HTML）
     * @param string $altBody 纯文本内容（可选）
     * @return bool
     */
    public function send($to, $subject, $body, $altBody = '') {
        try {
            // 清除之前的收件人
            $this->mail->clearAddresses();
            $this->mail->clearAttachments();

            // 添加收件人
            if (is_array($to)) {
                foreach ($to as $email) {
                    $this->mail->addAddress($email);
                }
            } else {
                $this->mail->addAddress($to);
            }

            // 设置内容
            $this->mail->isHTML(true);
            $this->mail->Subject = $subject;
            $this->mail->Body = $body;
            $this->mail->AltBody = $altBody ?: strip_tags($body);

            $this->mail->send();
            return true;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * 添加附件
     * @param string $path 文件路径
     * @param string $name 文件名（可选）
     * @return bool
     */
    public function addAttachment($path, $name = '') {
        try {
            $this->mail->addAttachment($path, $name);
            return true;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * 添加抄送
     */
    public function addCC($email, $name = '') {
        try {
            $this->mail->addCC($email, $name);
            return true;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * 添加密送
     */
    public function addBCC($email, $name = '') {
        try {
            $this->mail->addBCC($email, $name);
            return true;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * 设置回复地址
     */
    public function setReplyTo($email, $name = '') {
        try {
            $this->mail->addReplyTo($email, $name);
            return true;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * 获取最后的错误信息
     */
    public function getLastError() {
        return $this->lastError;
    }

    /**
     * 开启调试模式
     * @param int $level 0=关闭, 1=客户端, 2=客户端和服务器
     */
    public function setDebug($level = 2) {
        $this->mail->SMTPDebug = $level;
    }
}

/**
 * 快捷发送邮件函数
 * @param string|array $to 收件人
 * @param string $subject 主题
 * @param string $body 内容
 * @return array ['success' => bool, 'message' => string]
 */
function send_mail($to, $subject, $body) {
    $mailer = new Mailer();
    
    if (!$mailer->initFromSettings()) {
        return ['success' => false, 'message' => $mailer->getLastError()];
    }
    
    if ($mailer->send($to, $subject, $body)) {
        return ['success' => true, 'message' => '发送成功'];
    }
    
    return ['success' => false, 'message' => $mailer->getLastError()];
}
