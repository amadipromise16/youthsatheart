import fs from 'node:fs';
import net from 'node:net';
import tls from 'node:tls';
import path from 'node:path';
import crypto from 'node:crypto';
import { getConfig } from './config.mjs';

function sanitizeHeader(val) {
  return String(val ?? '').replace(/[\r\n]+/g, ' ').trim();
}

function recordNotification(db, entry) {
  if (!db) return;
  try {
    db.prepare(
      `INSERT INTO notification_logs (event_type, entity_type, entity_id, recipient_email, subject, provider, status, error_summary)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?)`
    ).run(
      entry.eventType || 'notification',
      entry.entityType || null,
      entry.entityId ? String(entry.entityId) : null,
      entry.to,
      entry.subject.slice(0, 200),
      entry.provider,
      entry.status,
      entry.error ? String(entry.error).slice(0, 300) : null
    );
  } catch {
    // Never fail main workflow on notification log write
  }
}

async function sendViaResend({ fromAddress, fromName, to, subject, text, html, replyTo, apiKey }) {
  if (!apiKey) {
    return { sent: false, status: 'unconfigured', error: 'RESEND_API_KEY is not configured.' };
  }
  const payload = {
    from: `${fromName} <${fromAddress}>`,
    to: [to],
    subject,
    text,
  };
  if (html) payload.html = html;
  if (replyTo) payload.reply_to = replyTo;

  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), 15000);
  try {
    const resp = await fetch('https://api.resend.com/emails', {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${apiKey}`,
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(payload),
      signal: controller.signal,
    });
    if (!resp.ok) {
      return { sent: false, status: 'failed', error: `Resend API returned HTTP ${resp.status}` };
    }
    return { sent: true, status: 'sent', error: null };
  } catch (err) {
    return { sent: false, status: 'failed', error: err?.message || 'Resend network error' };
  } finally {
    clearTimeout(timer);
  }
}

function sendViaSmtp({ host, port, encryption, username, password, fromAddress, fromName, to, subject, text, html, replyTo, ehloHost }) {
  if (!host || !username || !password) {
    return Promise.resolve({
      sent: false,
      status: 'unconfigured',
      error: 'SMTP host/username/password not configured.',
    });
  }

  return new Promise((resolve) => {
    let socket = null;
    let settled = false;
    const done = (result) => {
      if (settled) return;
      settled = true;
      try {
        socket?.destroy();
      } catch {}
      resolve(result);
    };

    const connectOpts = { host, port, servername: host };
    const startSocket = () =>
      encryption === 'ssl'
        ? tls.connect({ ...connectOpts, rejectUnauthorized: true })
        : net.connect({ host, port });

    socket = startSocket();
    socket.setTimeout(15000);
    socket.on('timeout', () => done({ sent: false, status: 'failed', error: 'SMTP connection timed out' }));
    socket.on('error', (err) => done({ sent: false, status: 'failed', error: err?.code || 'SMTP socket error' }));

    let buffer = '';
    let lineWaiter = null;

    const attachReader = (sock) => {
      sock.on('data', (chunk) => {
        buffer += chunk.toString('utf8');
        const lines = buffer.split('\r\n');
        buffer = lines.pop() || '';
        for (const line of lines) {
          if (lineWaiter && line.length >= 4 && line[3] === ' ') {
            const w = lineWaiter;
            lineWaiter = null;
            w(line);
          }
        }
      });
    };

    const waitReply = () =>
      new Promise((res) => {
        lineWaiter = res;
      });

    const cmd = async (line, expectPrefix) => {
      const p = waitReply();
      socket.write(line + '\r\n');
      const reply = await p;
      if (!reply.startsWith(expectPrefix)) {
        throw new Error(`SMTP rejected command (${reply.slice(0, 3)})`);
      }
      return reply;
    };

    attachReader(socket);

    (async () => {
      const greeting = await waitReply();
      if (!greeting.startsWith('220')) throw new Error('SMTP greeting invalid');

      await cmd(`EHLO ${ehloHost}`, '250');

      if (encryption === 'tls' || encryption === 'starttls') {
        await cmd('STARTTLS', '220');
        socket.removeAllListeners('data');
        socket = tls.connect({
          socket,
          servername: host,
          rejectUnauthorized: true,
        });
        socket.setTimeout(15000);
        socket.on('timeout', () => done({ sent: false, status: 'failed', error: 'SMTP TLS timed out' }));
        socket.on('error', (err) => done({ sent: false, status: 'failed', error: err?.code || 'SMTP TLS error' }));
        attachReader(socket);
        await cmd(`EHLO ${ehloHost}`, '250');
      }

      await cmd('AUTH LOGIN', '334');
      await cmd(Buffer.from(username, 'utf8').toString('base64'), '334');
      await cmd(Buffer.from(password, 'utf8').toString('base64'), '235');

      await cmd(`MAIL FROM:<${fromAddress}>`, '250');
      await cmd(`RCPT TO:<${to}>`, '250');
      await cmd('DATA', '354');

      const boundary = `yah_${crypto.randomBytes(12).toString('hex')}`;
      const headers = [
        `Date: ${new Date().toUTCString()}`,
        `From: =?UTF-8?B?${Buffer.from(fromName, 'utf8').toString('base64')}?= <${fromAddress}>`,
        `To: <${to}>`,
        `Subject: =?UTF-8?B?${Buffer.from(subject, 'utf8').toString('base64')}?=`,
        'MIME-Version: 1.0',
      ];
      if (replyTo) headers.push(`Reply-To: <${replyTo}>`);

      let body;
      if (html) {
        headers.push(`Content-Type: multipart/alternative; boundary="${boundary}"`);
        body =
          `--${boundary}\r\n` +
          `Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n` +
          `${Buffer.from(text, 'utf8').toString('base64').replace(/.{1,76}/g, '$&\r\n')}\r\n` +
          `--${boundary}\r\n` +
          `Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n` +
          `${Buffer.from(html, 'utf8').toString('base64').replace(/.{1,76}/g, '$&\r\n')}\r\n` +
          `--${boundary}--`;
      } else {
        headers.push('Content-Type: text/plain; charset=UTF-8');
        headers.push('Content-Transfer-Encoding: base64');
        body = Buffer.from(text, 'utf8').toString('base64').replace(/.{1,76}/g, '$&\r\n');
      }

      await cmd(`${headers.join('\r\n')}\r\n\r\n${body}\r\n.`, '250');
      try {
        socket.write('QUIT\r\n');
      } catch {}
      done({ sent: true, status: 'sent', error: null });
    })().catch((err) => {
      done({ sent: false, status: 'failed', error: err?.message || 'SMTP send failed' });
    });
  });
}

export async function sendMail(db, options) {
  const cfg = getConfig();
  const driver = cfg.mail.driver;
  const to = sanitizeHeader(options.to);
  const subject = sanitizeHeader(options.subject);
  const replyTo = options.replyTo ? sanitizeHeader(options.replyTo) : null;
  const text = String(options.text || '');
  const html = options.html ? String(options.html) : null;

  let result;
  if (driver === 'log') {
    try {
      const logPath = cfg.mail.logPath;
      fs.mkdirSync(path.dirname(logPath), { recursive: true });
      // Note: log driver is strictly for local/automated testing
      const entry = `[${new Date().toISOString()}] TO: ${to} | SUBJECT: ${subject}\n${text}\n---\n`;
      fs.appendFileSync(logPath, entry, 'utf8');
      result = { sent: true, status: 'sent', error: null };
    } catch (err) {
      result = { sent: false, status: 'failed', error: err?.message || 'Mail log write failed' };
    }
  } else if (driver === 'resend') {
    result = await sendViaResend({
      fromAddress: cfg.mail.fromAddress,
      fromName: cfg.mail.fromName,
      to,
      subject,
      text,
      html,
      replyTo,
      apiKey: cfg.mail.resendApiKey,
    });
  } else if (driver === 'smtp') {
    let ehloHost = 'localhost';
    try {
      ehloHost = new URL(cfg.appUrl).hostname || 'localhost';
    } catch {}
    result = await sendViaSmtp({
      host: cfg.mail.smtpHost,
      port: cfg.mail.smtpPort,
      encryption: cfg.mail.smtpEncryption,
      username: cfg.mail.smtpUsername,
      password: cfg.mail.smtpPassword,
      fromAddress: cfg.mail.fromAddress,
      fromName: cfg.mail.fromName,
      to,
      subject,
      text,
      html,
      replyTo,
      ehloHost,
    });
  } else {
    result = {
      sent: false,
      status: 'unconfigured',
      error: 'Email service driver is not configured (MAIL_DRIVER=none).',
    };
  }

  recordNotification(db, {
    eventType: options.eventType || 'notification',
    entityType: options.entityType || null,
    entityId: options.entityId || null,
    to,
    subject,
    provider: driver,
    status: result.status,
    error: result.error,
  });

  return result;
}
