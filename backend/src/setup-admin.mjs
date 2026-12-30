#!/usr/bin/env node
/**
 * Youths at Heart Corporation — CLI Administrator Account Setup / Recovery
 *
 * Usage:
 *   node src/setup-admin.mjs "Full Name" "youthatheart@gmail.com"
 * (Prompts securely without echoing password, OR reads ADMIN_CLI_PASSWORD env var)
 *
 * Add --reset-password to securely reset an existing administrator's password
 * and revoke all active sessions.
 */

import readline from 'node:readline';
import { openDatabase } from './db.mjs';
import { hashPassword, isValidEmail, validatePasswordStrength } from './security.mjs';

function promptHidden(question) {
  return new Promise((resolve) => {
    const rl = readline.createInterface({ input: process.stdin, output: process.stdout });
    process.stdout.write(question);
    if (process.stdin.isTTY) {
      process.stdin.setRawMode(true);
      let value = '';
      const onData = (buf) => {
        const ch = buf.toString('utf8');
        if (ch === '\r' || ch === '\n') {
          process.stdin.setRawMode(false);
          process.stdin.removeListener('data', onData);
          process.stdout.write('\n');
          rl.close();
          resolve(value);
        } else if (ch === '\u0003') {
          process.exit(1);
        } else if (ch === '\u007f' || ch === '\b') {
          value = value.slice(0, -1);
        } else {
          value += ch;
        }
      };
      process.stdin.on('data', onData);
    } else {
      rl.question('', (ans) => {
        rl.close();
        resolve(ans.trim());
      });
    }
  });
}

async function main() {
  const args = process.argv.slice(2);
  const resetFlag = args.includes('--reset-password');
  const positional = args.filter((a) => !a.startsWith('--'));

  const name = resetFlag ? positional[0] || 'Administrator' : positional[0] || '';
  const email = (resetFlag ? positional[0] && positional[0].includes('@') ? positional[0] : positional[1] : positional[1] || '').toLowerCase().trim();

  if (!isValidEmail(email) || (!resetFlag && name.trim().length < 2)) {
    console.error('Usage:');
    console.error('  Create admin: node src/setup-admin.mjs "Full Name" "youthatheart@gmail.com"');
    console.error('  Reset admin:  node src/setup-admin.mjs --reset-password "youthatheart@gmail.com"');
    process.exit(1);
  }

  let password = process.env.ADMIN_CLI_PASSWORD || '';
  if (!password) {
    password = await promptHidden('Enter administrator password: ');
    const confirm = await promptHidden('Confirm administrator password: ');
    if (password !== confirm) {
      console.error('Error: Passwords do not match.');
      process.exit(1);
    }
  }

  const check = validatePasswordStrength(password);
  if (!check.ok) {
    console.error('Password policy error:', check.errors.join(' '));
    process.exit(1);
  }

  const db = openDatabase();
  const hash = hashPassword(password);
  const nowIso = new Date().toISOString();

  if (resetFlag) {
    const user = db.prepare('SELECT id, session_version FROM admin_users WHERE email = ?').get(email);
    if (!user) {
      console.error(`No administrator account found for ${email}.`);
      process.exit(1);
    }
    db.prepare(
      `UPDATE admin_users SET password_hash = ?, session_version = ?, failed_login_attempts = 0, locked_until = NULL, password_changed_at = ?, updated_at = ? WHERE id = ?`
    ).run(hash, Number(user.session_version) + 1, nowIso, nowIso, user.id);
    db.prepare('DELETE FROM admin_sessions WHERE admin_user_id = ?').run(user.id);
    console.log(`Password securely reset for ${email} and all active sessions revoked.`);
  } else {
    db.prepare(
      `INSERT INTO admin_users (name, email, password_hash, role, is_active) VALUES (?, ?, ?, 'super_admin', 1)`
    ).run(name.trim(), email, hash);
    console.log(`Administrator account created for ${email}.`);
  }
}

main().catch((err) => {
  console.error('Setup failed:', err?.message || err);
  process.exit(1);
});
