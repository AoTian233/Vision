// Email Receiver Worker - 改进版（支持 MIME 多部分邮件解析）
// 将此代码部署到 Cloudflare Workers，并设置环境变量 API_URL 和 API_SECRET

/**
 * 解码 MIME 编码的文本（如 =?UTF-8?B?xxx?= 或 =?UTF-8?Q?xxx?=）
 */
function decodeMimeWord(text) {
  if (!text) return text;
  
  // 匹配所有编码的单词
  return text.replace(/=\?([^?]+)\?([BQ])\?([^?]*)\?=/gi, (match, charset, encoding, encoded) => {
    try {
      if (encoding.toUpperCase() === 'B') {
        // Base64 解码
        return decodeBase64ToString(encoded, charset);
      } else if (encoding.toUpperCase() === 'Q') {
        // Quoted-Printable 解码
        const decoded = encoded
          .replace(/_/g, ' ')
          .replace(/=([0-9A-F]{2})/gi, (_, hex) => String.fromCharCode(parseInt(hex, 16)));
        return decoded;
      }
    } catch (e) {
      console.error('MIME 解码失败:', e);
    }
    return match;
  });
}

/**
 * Base64 解码为字符串
 */
function decodeBase64ToString(base64, charset = 'utf-8') {
  try {
    // 清理 base64 字符串
    const cleanBase64 = base64.replace(/\s/g, '');
    
    // 解码 base64 为二进制
    const binaryString = atob(cleanBase64);
    
    // 转换为 Uint8Array
    const bytes = new Uint8Array(binaryString.length);
    for (let i = 0; i < binaryString.length; i++) {
      bytes[i] = binaryString.charCodeAt(i);
    }
    
    // 使用 TextDecoder 解码
    const decoder = new TextDecoder(charset.toLowerCase() || 'utf-8');
    return decoder.decode(bytes);
  } catch (e) {
    console.error('Base64 解码失败:', e);
    // 降级处理
    try {
      return atob(base64.replace(/\s/g, ''));
    } catch {
      return base64;
    }
  }
}

/**
 * 解码 Quoted-Printable 内容
 */
function decodeQuotedPrintable(text, charset = 'utf-8') {
  try {
    // 移除软换行
    let decoded = text.replace(/=\r?\n/g, '');
    
    // 收集所有字节
    const bytes = [];
    let i = 0;
    while (i < decoded.length) {
      if (decoded[i] === '=' && i + 2 < decoded.length) {
        const hex = decoded.substring(i + 1, i + 3);
        if (/^[0-9A-Fa-f]{2}$/.test(hex)) {
          bytes.push(parseInt(hex, 16));
          i += 3;
          continue;
        }
      }
      bytes.push(decoded.charCodeAt(i));
      i++;
    }
    
    // 使用 TextDecoder 解码
    const decoder = new TextDecoder(charset.toLowerCase() || 'utf-8');
    return decoder.decode(new Uint8Array(bytes));
  } catch (e) {
    console.error('Quoted-Printable 解码失败:', e);
    return text;
  }
}

/**
 * 解码 Base64 内容
 */
function decodeBase64(text, charset = 'utf-8') {
  return decodeBase64ToString(text, charset);
}

/**
 * 解析邮件头部
 */
function parseHeaders(headerText) {
  const headers = {};
  const lines = headerText.split(/\r?\n/);
  let currentKey = '';
  let currentValue = '';
  
  for (const line of lines) {
    if (line.startsWith(' ') || line.startsWith('\t')) {
      // 续行
      currentValue += ' ' + line.trim();
    } else {
      // 保存上一个头部
      if (currentKey) {
        headers[currentKey.toLowerCase()] = currentValue;
      }
      // 解析新头部
      const colonIndex = line.indexOf(':');
      if (colonIndex > 0) {
        currentKey = line.substring(0, colonIndex);
        currentValue = line.substring(colonIndex + 1).trim();
      }
    }
  }
  // 保存最后一个头部
  if (currentKey) {
    headers[currentKey.toLowerCase()] = currentValue;
  }
  
  return headers;
}

/**
 * 从 Content-Type 中提取 boundary
 */
function getBoundary(contentType) {
  if (!contentType) return null;
  const match = contentType.match(/boundary=["']?([^"';\s]+)["']?/i);
  return match ? match[1] : null;
}

/**
 * 解析 MIME 多部分内容
 */
function parseMimeParts(body, boundary) {
  const parts = [];
  const delimiter = '--' + boundary;
  const endDelimiter = '--' + boundary + '--';
  
  // 分割各部分
  const sections = body.split(delimiter);
  
  for (let i = 1; i < sections.length; i++) {
    let section = sections[i];
    
    // 跳过结束标记
    if (section.trim().startsWith('--') || section.trim() === '') continue;
    
    // 移除结束标记
    if (section.includes(endDelimiter)) {
      section = section.split(endDelimiter)[0];
    }
    
    // 分离头部和内容
    const headerEndIndex = section.indexOf('\r\n\r\n');
    if (headerEndIndex === -1) continue;
    
    const partHeaders = parseHeaders(section.substring(0, headerEndIndex));
    let partContent = section.substring(headerEndIndex + 4);
    
    // 移除尾部换行
    partContent = partContent.replace(/\r?\n$/, '');
    
    const contentType = partHeaders['content-type'] || 'text/plain';
    const contentTransferEncoding = partHeaders['content-transfer-encoding'] || '';
    
    // 提取 charset
    const charsetMatch = contentType.match(/charset=["']?([^"';\s]+)["']?/i);
    const charset = charsetMatch ? charsetMatch[1] : 'utf-8';
    
    // 解码内容
    if (contentTransferEncoding.toLowerCase() === 'base64') {
      partContent = decodeBase64(partContent, charset);
    } else if (contentTransferEncoding.toLowerCase() === 'quoted-printable') {
      partContent = decodeQuotedPrintable(partContent, charset);
    }
    
    parts.push({
      contentType,
      content: partContent,
      headers: partHeaders
    });
  }
  
  return parts;
}

/**
 * 解析邮件
 */
function parseEmail(rawEmail) {
  const text = typeof rawEmail === 'string' ? rawEmail : new TextDecoder().decode(rawEmail);
  
  // 分离头部和正文
  let headerEndIndex = text.indexOf('\r\n\r\n');
  if (headerEndIndex === -1) {
    headerEndIndex = text.indexOf('\n\n');
  }
  
  const headerPart = headerEndIndex > 0 ? text.substring(0, headerEndIndex) : text;
  const bodyPart = headerEndIndex > 0 ? text.substring(headerEndIndex + (text.charAt(headerEndIndex + 1) === '\n' ? 2 : 4)) : '';
  
  // 解析头部
  const headers = parseHeaders(headerPart);
  
  // 解码主题
  const subject = decodeMimeWord(headers['subject'] || '(无主题)');
  
  // 获取 Content-Type 和 boundary
  const contentType = headers['content-type'] || 'text/plain';
  const boundary = getBoundary(contentType);
  const contentTransferEncoding = headers['content-transfer-encoding'] || '';
  
  let textContent = '';
  let htmlContent = '';
  
  if (boundary) {
    // 多部分邮件
    const parts = parseMimeParts(bodyPart, boundary);
    
    for (const part of parts) {
      const partType = part.contentType.toLowerCase();
      
      // 检查是否是嵌套的多部分
      const nestedBoundary = getBoundary(part.contentType);
      if (nestedBoundary) {
        const nestedParts = parseMimeParts(part.content, nestedBoundary);
        for (const nestedPart of nestedParts) {
          const nestedType = nestedPart.contentType.toLowerCase();
          if (nestedType.includes('text/plain') && !textContent) {
            textContent = nestedPart.content;
          } else if (nestedType.includes('text/html') && !htmlContent) {
            htmlContent = nestedPart.content;
          }
        }
      } else if (partType.includes('text/plain') && !textContent) {
        textContent = part.content;
      } else if (partType.includes('text/html') && !htmlContent) {
        htmlContent = part.content;
      }
    }
  } else {
    // 单部分邮件
    let content = bodyPart;
    
    // 提取 charset
    const charsetMatch = contentType.match(/charset=["']?([^"';\s]+)["']?/i);
    const charset = charsetMatch ? charsetMatch[1] : 'utf-8';
    
    // 解码内容
    if (contentTransferEncoding.toLowerCase() === 'base64') {
      content = decodeBase64(content, charset);
    } else if (contentTransferEncoding.toLowerCase() === 'quoted-printable') {
      content = decodeQuotedPrintable(content, charset);
    }
    
    if (contentType.toLowerCase().includes('text/html')) {
      htmlContent = content;
    } else {
      textContent = content;
    }
  }
  
  return {
    subject,
    text: textContent,
    html: htmlContent,
    from: decodeMimeWord(headers['from'] || ''),
    to: headers['to'] || ''
  };
}

export default {
  async email(message, env) {
    try {
      // 检查环境变量
      if (!env.API_URL) {
        console.error('错误: 未设置 API_URL 环境变量');
        return;
      }
      if (!env.API_SECRET) {
        console.error('错误: 未设置 API_SECRET 环境变量');
        return;
      }

      // 读取原始邮件内容
      const rawEmail = await new Response(message.raw).text();
      
      console.log('原始邮件长度:', rawEmail.length);
      
      // 解析邮件
      const parsed = parseEmail(rawEmail);
      
      // 构造要发送的数据
      const emailData = {
        to: message.to,
        from: message.from,
        subject: parsed.subject,
        text: parsed.text,
        html: parsed.html,
        receivedAt: new Date().toISOString(),
      };

      console.log(`收到邮件: ${emailData.from} -> ${emailData.to}`);
      console.log(`主题: ${emailData.subject}`);

      // 调用你网站的 API
      const response = await fetch(env.API_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-API-Secret': env.API_SECRET,
        },
        body: JSON.stringify(emailData),
      });

      const responseText = await response.text();
      console.log(`API 响应: ${response.status} - ${responseText}`);

      if (!response.ok) {
        console.error(`API 调用失败: ${response.status}`);
        return;
      }

      console.log(`邮件处理成功: ${emailData.to}`);
    } catch (error) {
      console.error('处理邮件出错:', error.message);
    }
  },
};
