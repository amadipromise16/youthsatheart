import { getConfig } from './config.mjs';
import { sendMail } from './mailer.mjs';
import {
  checkRateLimit,
  cleanText,
  escapeHtml,
  generateToken,
  hashIp,
  hashPassword,
  hashToken,
  isAccepted,
  isValidEmail,
  isValidPhone,
  timingSafeEqualStr,
  validatePasswordStrength,
  verifyPassword,
} from './security.mjs';

export const SUBMISSION_SECTIONS = {
  volunteers: {
    key: 'volunteers',
    apiType: 'volunteer',
    table: 'volunteer_applications',
    prefix: 'VOL',
    title: 'Volunteer Applications',
    singular: 'Volunteer Application',
    statuses: ['new', 'under_review', 'approved', 'declined'],
    statusLabels: {
      new: 'New',
      under_review: 'Under Review',
      approved: 'Approved',
      declined: 'Declined',
    },
    searchCols: ['reference_code', 'full_name', 'email', 'phone', 'interest', 'availability', 'message'],
    csvCols: ['reference_code', 'full_name', 'email', 'phone', 'interest', 'relevant_experience', 'availability', 'message', 'status', 'admin_notes', 'created_at'],
  },
  partnerships: {
    key: 'partnerships',
    apiType: 'partnership',
    table: 'partnership_inquiries',
    prefix: 'PTR',
    title: 'Partnership Inquiries',
    singular: 'Partnership Inquiry',
    statuses: ['new', 'under_review', 'approved', 'declined', 'resolved'],
    statusLabels: {
      new: 'New',
      under_review: 'Under Review',
      approved: 'Approved',
      declined: 'Declined',
      resolved: 'Resolved',
    },
    searchCols: ['reference_code', 'organization', 'contact_name', 'email', 'organization_type', 'message'],
    csvCols: ['reference_code', 'organization', 'contact_name', 'email', 'organization_type', 'message', 'status', 'admin_notes', 'created_at'],
  },
  programs: {
    key: 'programs',
    apiType: 'program',
    table: 'program_inquiries',
    prefix: 'PRG',
    title: 'Program Inquiries',
    singular: 'Program Inquiry',
    statuses: ['new', 'under_review', 'resolved'],
    statusLabels: {
      new: 'New',
      under_review: 'Under Review',
      resolved: 'Resolved',
    },
    searchCols: ['reference_code', 'parent_or_adult_name', 'email', 'program_topic', 'age_group', 'message'],
    csvCols: ['reference_code', 'parent_or_adult_name', 'email', 'program_topic', 'age_group', 'message', 'status', 'admin_notes', 'created_at'],
  },
  contacts: {
    key: 'contacts',
    apiType: 'contact',
    table: 'contact_messages',
    prefix: 'MSG',
    title: 'Contact Messages',
    singular: 'Contact Message',
    statuses: ['new', 'under_review', 'resolved'],
    statusLabels: {
      new: 'New',
      under_review: 'Under Review',
      resolved: 'Resolved',
    },
    searchCols: ['reference_code', 'name', 'email', 'topic', 'message'],
    csvCols: ['reference_code', 'name', 'email', 'topic', 'message', 'status', 'admin_notes', 'created_at'],
  },
  events: {
    key: 'events',
    apiType: 'event',
    table: 'event_inquiries',
    prefix: 'EVT',
    title: 'Event Inquiries',
    singular: 'Event Inquiry',
    statuses: ['new', 'under_review', 'resolved'],
    statusLabels: {
      new: 'New',
      under_review: 'Under Review',
      resolved: 'Resolved',
    },
    searchCols: ['reference_code', 'name', 'email', 'topic', 'message'],
    csvCols: ['reference_code', 'name', 'email', 'topic', 'message', 'status', 'admin_notes', 'created_at'],
  },
  donations: {
    key: 'donations',
    apiType: 'donation',
    table: 'donation_inquiries',
    prefix: 'DON',
    title: 'Donation Inquiries',
    singular: 'Donation Inquiry',
    statuses: ['new', 'under_review', 'resolved'],
    statusLabels: {
      new: 'New',
      under_review: 'Under Review',
      resolved: 'Resolved',
    },
    searchCols: ['reference_code', 'name', 'email', 'topic', 'message'],
    csvCols: ['reference_code', 'name', 'email', 'topic', 'message', 'status', 'admin_notes', 'created_at'],
  },
};

const API_TYPE_TO_SECTION = {
  volunteer: SUBMISSION_SECTIONS.volunteers,
  partnership: SUBMISSION_SECTIONS.partnerships,
  program: SUBMISSION_SECTIONS.programs,
  'program-registration': SUBMISSION_SECTIONS.programs,
  contact: SUBMISSION_SECTIONS.contacts,
  event: SUBMISSION_SECTIONS.events,
  'event-inquiry': SUBMISSION_SECTIONS.events,
  donation: SUBMISSION_SECTIONS.donations,
  'donation-inquiry': SUBMISSION_SECTIONS.donations,
};

function makeRefCode(prefix, id) {
  return `${prefix}-${String(id).padStart(4, '0')}`;
}

export function auditLog(db, { adminId = null, action, entityType = null, entityId = null, ip = null, details = null }) {
  try {
    db.prepare(
      `INSERT INTO admin_audit_logs (admin_user_id, action, entity_type, entity_id, ip_hash, details_json)
       VALUES (?, ?, ?, ?, ?, ?)`
    ).run(
      adminId,
      action,
      entityType,
      entityId ? String(entityId) : null,
      ip ? hashIp(ip) : null,
      details ? JSON.stringify(details) : null
    );
  } catch {
    // Never fail caller on audit insert
  }
}

/* ==========================================================================
   Public Submission Services
   ========================================================================== */

export async function submitInquiry(db, rawType, input, { ip, idempotencyKey = null }) {
  const typeKey = String(rawType || input?.inquiry_type || 'contact').trim().toLowerCase();
  const section = API_TYPE_TO_SECTION[typeKey];
  if (!section) {
    return { ok: false, status: 400, message: 'Unsupported inquiry type.' };
  }

  // Honeypot spam trap
  if (cleanText(input?.website_url, 100) !== '') {
    return { ok: true, status: 200, message: 'Thank you for your submission.' };
  }

  const rl = checkRateLimit(db, `submit_${section.apiType}`, 10, 900, ip);
  if (!rl.allowed) {
    return {
      ok: false,
      status: 429,
      message: 'You have submitted several messages recently. Please wait a few minutes or call 469-364-0694.',
    };
  }

  const cleanIdem = cleanText(idempotencyKey, 80) || null;
  if (cleanIdem) {
    const existing = db
      .prepare(`SELECT id, reference_code FROM ${section.table} WHERE idempotency_key = ?`)
      .get(cleanIdem);
    if (existing) {
      return {
        ok: true,
        status: 200,
        id: Number(existing.id),
        reference: existing.reference_code,
        deduplicated: true,
        message: `Your ${section.singular.toLowerCase()} has already been received (Reference ${existing.reference_code}).`,
      };
    }
  }

  const errors = {};
  const email = cleanText(input?.email, 254).toLowerCase();
  if (!isValidEmail(email)) {
    errors.email = 'Please enter a valid email address.';
  }
  const message = cleanText(input?.message, 4000);
  if (message.length < 10) {
    errors.message = 'Please enter at least 10 characters so our team can assist you.';
  }

  let insertResult = null;
  let senderName = '';
  let summarySubject = '';

  if (section.key === 'volunteers') {
    const fullName = cleanText(input?.full_name || input?.name, 150);
    const phone = cleanText(input?.phone, 30);
    const interest = cleanText(input?.interest, 180) || 'General Volunteering';
    const exp = cleanText(input?.relevant_experience, 250);
    const availability = cleanText(input?.availability, 200);
    const consent = isAccepted(input?.safeguarding_consent ?? input?.consent);

    if (fullName.length < 2) errors.full_name = 'Please enter your full name.';
    if (!isValidPhone(phone)) errors.phone = 'Please enter a valid phone number.';
    if (!consent) errors.safeguarding_consent = 'Please confirm the safeguarding and privacy acknowledgement.';

    if (Object.keys(errors).length > 0) {
      return { ok: false, status: 422, message: 'Please review the highlighted fields before submitting.', errors };
    }

    const tempRef = `TMP-${generateToken(6)}`;
    const info = db
      .prepare(
        `INSERT INTO volunteer_applications
         (reference_code, full_name, email, phone, interest, relevant_experience, availability, message, safeguarding_consent, ip_hash, idempotency_key, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, 'new')`
      )
      .run(tempRef, fullName, email, phone || null, interest, exp || null, availability || null, message, hashIp(ip), cleanIdem);

    const id = Number(info.lastInsertRowid);
    const ref = makeRefCode(section.prefix, id);
    db.prepare('UPDATE volunteer_applications SET reference_code = ? WHERE id = ?').run(ref, id);
    insertResult = { id, ref };
    senderName = fullName;
    summarySubject = interest;
  } else if (section.key === 'partnerships') {
    const organization = cleanText(input?.organization, 180);
    const contactName = cleanText(input?.contact_name || input?.name, 150);
    const orgType = cleanText(input?.organization_type, 150) || 'Community organization';
    const consent = isAccepted(input?.consent);

    if (organization.length < 2) errors.organization = 'Please enter your organization or group name.';
    if (contactName.length < 2) errors.contact_name = 'Please enter a contact person name.';
    if (!consent) errors.consent = 'Please check the confirmation box before submitting.';

    if (Object.keys(errors).length > 0) {
      return { ok: false, status: 422, message: 'Please review the highlighted fields before submitting.', errors };
    }

    const tempRef = `TMP-${generateToken(6)}`;
    const info = db
      .prepare(
        `INSERT INTO partnership_inquiries
         (reference_code, organization, contact_name, email, organization_type, message, consent_given, ip_hash, idempotency_key, status)
         VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, 'new')`
      )
      .run(tempRef, organization, contactName, email, orgType, message, hashIp(ip), cleanIdem);

    const id = Number(info.lastInsertRowid);
    const ref = makeRefCode(section.prefix, id);
    db.prepare('UPDATE partnership_inquiries SET reference_code = ? WHERE id = ?').run(ref, id);
    insertResult = { id, ref };
    senderName = `${contactName} (${organization})`;
    summarySubject = `${orgType} — ${organization}`;
  } else if (section.key === 'programs') {
    const adultName = cleanText(input?.parent_or_adult_name || input?.name, 150);
    const topic = cleanText(input?.topic || input?.program_topic, 180) || 'General Program Interest';
    const ageGroup = cleanText(input?.age_group, 100);
    const consent = isAccepted(input?.consent);

    if (adultName.length < 2) errors.parent_or_adult_name = 'Please enter your full name.';
    if (!consent) errors.consent = 'Please confirm that you are 18+ or a parent/guardian.';

    if (Object.keys(errors).length > 0) {
      return { ok: false, status: 422, message: 'Please review the highlighted fields before submitting.', errors };
    }

    const tempRef = `TMP-${generateToken(6)}`;
    const info = db
      .prepare(
        `INSERT INTO program_inquiries
         (reference_code, parent_or_adult_name, email, program_topic, age_group, message, consent_given, ip_hash, idempotency_key, status)
         VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, 'new')`
      )
      .run(tempRef, adultName, email, topic, ageGroup || null, message, hashIp(ip), cleanIdem);

    const id = Number(info.lastInsertRowid);
    const ref = makeRefCode(section.prefix, id);
    db.prepare('UPDATE program_inquiries SET reference_code = ? WHERE id = ?').run(ref, id);
    insertResult = { id, ref };
    senderName = adultName;
    summarySubject = topic;
  } else {
    // contacts, events, donations
    const name = cleanText(input?.name || input?.full_name, 150);
    const topic = cleanText(input?.topic || input?.subject, 200) || section.singular;
    const consent = isAccepted(input?.consent);

    if (name.length < 2) errors.name = 'Please enter your full name.';
    if (!consent) errors.consent = 'Please check the confirmation box before submitting.';

    if (Object.keys(errors).length > 0) {
      return { ok: false, status: 422, message: 'Please review the highlighted fields before submitting.', errors };
    }

    const tempRef = `TMP-${generateToken(6)}`;
    const info = db
      .prepare(
        `INSERT INTO ${section.table}
         (reference_code, name, email, topic, message, consent_given, ip_hash, idempotency_key, status)
         VALUES (?, ?, ?, ?, ?, 1, ?, ?, 'new')`
      )
      .run(tempRef, name, email, topic, message, hashIp(ip), cleanIdem);

    const id = Number(info.lastInsertRowid);
    const ref = makeRefCode(section.prefix, id);
    db.prepare(`UPDATE ${section.table} SET reference_code = ? WHERE id = ?`).run(ref, id);
    insertResult = { id, ref };
    senderName = name;
    summarySubject = topic;
  }

  // Send admin notification (database record is ALREADY safely committed!)
  const cfg = getConfig();
  const dashboardUrl = `${cfg.appUrl}/admin/${section.key}`;
  const notifText = [
    `A new ${section.singular.toLowerCase()} was submitted on the Youths at Heart Corporation website.`,
    '',
    `Reference: ${insertResult.ref}`,
    `Category: ${section.title}`,
    `Submitted by: ${senderName}`,
    `Reply email: ${email}`,
    `Topic: ${summarySubject}`,
    '',
    `Review full details securely in the Admin Dashboard:`,
    dashboardUrl,
  ].join('\n');

  const mailRes = await sendMail(db, {
    to: cfg.adminNotificationEmail,
    subject: `[${section.singular} ${insertResult.ref}] ${summarySubject} — Youths at Heart`,
    text: notifText,
    replyTo: email,
    eventType: `new_${section.apiType}`,
    entityType: section.key,
    entityId: insertResult.ref,
  });

  return {
    ok: true,
    status: 201,
    id: insertResult.id,
    reference: insertResult.ref,
    category: section.key,
    notification_status: mailRes.status,
    message: `Thank you. Your ${section.singular.toLowerCase()} has been securely saved (Reference ${insertResult.ref}). Our team will review it and follow up as soon as possible.`,
  };
}

export async function subscribeNewsletter(db, input, { ip }) {
  if (cleanText(input?.website_url, 100) !== '') {
    return { ok: true, status: 200, message: 'Thank you for subscribing.' };
  }

  const rl = checkRateLimit(db, 'newsletter_subscribe', 8, 900, ip);
  if (!rl.allowed) {
    return {
      ok: false,
      status: 429,
      message: 'Too many subscription attempts. Please wait a few minutes before trying again.',
    };
  }

  const errors = {};
  const email = cleanText(input?.email, 254).toLowerCase();
  const consent = isAccepted(input?.consent);
  if (!isValidEmail(email)) errors.email = 'Please enter a valid email address.';
  if (!consent) errors.consent = 'Please confirm your consent before subscribing.';
  if (Object.keys(errors).length > 0) {
    return { ok: false, status: 422, message: 'Please review the highlighted fields.', errors };
  }

  const existing = db
    .prepare('SELECT id, email, status FROM newsletter_subscribers WHERE email = ?')
    .get(email);

  if (existing && existing.status === 'subscribed') {
    return {
      ok: true,
      status: 200,
      already: true,
      message: 'This email address is already subscribed to Youths at Heart Corporation updates.',
    };
  }

  const cfg = getConfig();
  const doubleOptIn = cfg.newsletterDoubleOptIn && cfg.mail.driver !== 'none';
  const rawConfirmToken = generateToken(32);
  const rawUnsubToken = generateToken(32);
  const confirmHash = doubleOptIn ? hashToken(rawConfirmToken) : null;
  const confirmExpires = doubleOptIn
    ? new Date(Date.now() + cfg.newsletterTokenTtlHours * 3600 * 1000).toISOString()
    : null;
  const unsubHash = hashToken(rawUnsubToken);
  const nowIso = new Date().toISOString();
  const status = doubleOptIn ? 'pending' : 'subscribed';
  const confirmedAt = doubleOptIn ? null : nowIso;

  let subId;
  if (existing) {
    db.prepare(
      `UPDATE newsletter_subscribers
       SET status = ?, consent_given = 1, consent_ip_hash = ?, confirm_token_hash = ?,
           confirm_expires_at = ?, unsubscribe_token_hash = ?, confirmed_at = ?,
           unsubscribed_at = NULL, updated_at = ?
       WHERE id = ?`
    ).run(status, hashIp(ip), confirmHash, confirmExpires, unsubHash, confirmedAt, nowIso, existing.id);
    subId = Number(existing.id);
  } else {
    const info = db
      .prepare(
        `INSERT INTO newsletter_subscribers
         (email, status, consent_given, consent_ip_hash, confirm_token_hash, confirm_expires_at, unsubscribe_token_hash, confirmed_at)
         VALUES (?, ?, 1, ?, ?, ?, ?, ?)`
      )
      .run(email, status, hashIp(ip), confirmHash, confirmExpires, unsubHash, confirmedAt);
    subId = Number(info.lastInsertRowid);
  }

  const confirmUrl = `${cfg.appUrl}/newsletter/confirm?token=${encodeURIComponent(rawConfirmToken)}`;
  const unsubUrl = `${cfg.appUrl}/newsletter/unsubscribe?token=${encodeURIComponent(rawUnsubToken)}`;

  let subscriberMail = { sent: false, status: 'unconfigured' };
  if (doubleOptIn) {
    subscriberMail = await sendMail(db, {
      to: email,
      subject: 'Please confirm your subscription — Youths at Heart Corporation',
      text: `Hello,\n\nPlease confirm your subscription to Youths at Heart Corporation updates:\n${confirmUrl}\n\nUnsubscribe anytime:\n${unsubUrl}`,
      html: `<p>Hello,</p><p>Thank you for subscribing to <strong>Youths at Heart Corporation</strong>.</p><p><a href="${escapeHtml(confirmUrl)}" style="display:inline-block;padding:12px 20px;background:#0f2442;color:#fff;text-decoration:none;border-radius:8px;font-weight:700;">Confirm Subscription</a></p><p style="font-size:13px;color:#555;">Unsubscribe anytime: <a href="${escapeHtml(unsubUrl)}">${escapeHtml(unsubUrl)}</a></p>`,
      eventType: 'newsletter_confirm',
      entityType: 'subscribers',
      entityId: String(subId),
    });
    if (!subscriberMail.sent) {
      // Keep record cleanly or roll back pending state? Preserve failed log and inform visitor honestly.
      return {
        ok: true,
        status: 201,
        id: subId,
        pending: true,
        notification_status: subscriberMail.status,
        message: 'Your subscription request was saved as pending, but the confirmation email could not be delivered right now. Please contact info@youthsatheart.org if you do not receive it.',
      };
    }
  } else if (cfg.mail.driver !== 'none') {
    subscriberMail = await sendMail(db, {
      to: email,
      subject: 'Welcome to Youths at Heart Corporation updates',
      text: `Thank you for subscribing to Youths at Heart Corporation updates.\n\nUnsubscribe anytime:\n${unsubUrl}`,
      eventType: 'newsletter_welcome',
      entityType: 'subscribers',
      entityId: String(subId),
    });
  }

  // Notify admin inbox (best-effort)
  const adminNotif = await sendMail(db, {
    to: cfg.adminNotificationEmail,
    subject: `[Newsletter] New subscriber — Youths at Heart`,
    text: `A new newsletter subscription was recorded (${status}).\n\nEmail: ${email}\nDashboard: ${cfg.appUrl}/admin/subscribers`,
    eventType: 'new_subscriber_admin',
    entityType: 'subscribers',
    entityId: String(subId),
  });

  return {
    ok: true,
    status: 201,
    id: subId,
    subscription_status: status,
    notification_status: adminNotif.status,
    message: doubleOptIn
      ? 'Please check your inbox and click the confirmation link we just sent to complete your subscription.'
      : 'Thank you! Your email address has been subscribed to Youths at Heart Corporation updates.',
  };
}

export function confirmNewsletterToken(db, rawToken) {
  const token = cleanText(rawToken, 200);
  if (token.length < 20) {
    return { ok: false, title: 'Invalid confirmation link', message: 'This confirmation link is invalid.' };
  }
  const row = db
    .prepare('SELECT id, email, confirm_expires_at FROM newsletter_subscribers WHERE confirm_token_hash = ?')
    .get(hashToken(token));
  if (!row) {
    return { ok: false, title: 'Confirmation link unavailable', message: 'This confirmation link has already been used or is no longer valid.' };
  }
  if (row.confirm_expires_at && new Date(row.confirm_expires_at).getTime() < Date.now()) {
    return { ok: false, title: 'Confirmation link expired', message: 'This confirmation link has expired. Please subscribe again on the website.' };
  }
  const nowIso = new Date().toISOString();
  db.prepare(
    `UPDATE newsletter_subscribers
     SET status = 'subscribed', confirm_token_hash = NULL, confirm_expires_at = NULL,
         confirmed_at = ?, unsubscribed_at = NULL, updated_at = ?
     WHERE id = ?`
  ).run(nowIso, nowIso, row.id);
  return {
    ok: true,
    title: 'Subscription confirmed',
    message: 'Thank you! Your email address is now confirmed for Youths at Heart Corporation updates.',
  };
}

export function unsubscribeNewsletterToken(db, rawToken) {
  const token = cleanText(rawToken, 200);
  if (token.length < 20) {
    return { ok: false, title: 'Invalid unsubscribe link', message: 'This unsubscribe link is invalid.' };
  }
  const row = db
    .prepare('SELECT id, email FROM newsletter_subscribers WHERE unsubscribe_token_hash = ?')
    .get(hashToken(token));
  if (!row) {
    return { ok: false, title: 'Unsubscribe link unavailable', message: 'This unsubscribe link has already been used or is no longer valid.' };
  }
  const nowIso = new Date().toISOString();
  const rotatedHash = hashToken(generateToken(32));
  db.prepare(
    `UPDATE newsletter_subscribers
     SET status = 'unsubscribed', confirm_token_hash = NULL, confirm_expires_at = NULL,
         unsubscribe_token_hash = ?, unsubscribed_at = ?, updated_at = ?
     WHERE id = ?`
  ).run(rotatedHash, nowIso, nowIso, row.id);
  return {
    ok: true,
    title: 'You have been unsubscribed',
    message: 'Your email address has been removed from Youths at Heart Corporation announcements.',
  };
}

/* ==========================================================================
   Administrator Authentication, Sessions & Password Management
   ========================================================================== */

export function getAdminCount(db) {
  return Number(db.prepare('SELECT COUNT(*) AS c FROM admin_users').get().c);
}

export function setupInitialAdmin(db, { setupToken, name, email, password, confirmPassword, ip }) {
  const cfg = getConfig();
  if (getAdminCount(db) > 0) {
    return { ok: false, status: 403, message: 'Initial administrator setup has already been completed and is disabled.' };
  }
  if (!cfg.adminSetupToken) {
    return {
      ok: false,
      status: 403,
      message: 'Web setup is disabled because ADMIN_SETUP_TOKEN is not configured on the server. Use CLI setup instead.',
    };
  }
  if (!timingSafeEqualStr(setupToken, cfg.adminSetupToken)) {
    return { ok: false, status: 403, message: 'Invalid setup authorization token.' };
  }

  const cleanName = cleanText(name, 120);
  const cleanEmail = cleanText(email, 254).toLowerCase();
  if (cleanName.length < 2) {
    return { ok: false, status: 422, message: 'Please enter the administrator name.' };
  }
  if (!isValidEmail(cleanEmail)) {
    return { ok: false, status: 422, message: 'Please enter a valid administrator email address.' };
  }
  const strength = validatePasswordStrength(password);
  if (!strength.ok) {
    return { ok: false, status: 422, message: strength.errors.join(' ') };
  }
  if (password !== confirmPassword) {
    return { ok: false, status: 422, message: 'Password confirmation does not match.' };
  }

  const info = db
    .prepare(
      `INSERT INTO admin_users (name, email, password_hash, role, is_active)
       VALUES (?, ?, ?, 'super_admin', 1)`
    )
    .run(cleanName, cleanEmail, hashPassword(password));
  const adminId = Number(info.lastInsertRowid);
  auditLog(db, { adminId, action: 'admin_initial_setup', entityType: 'admin_user', entityId: adminId, ip });
  return { ok: true, status: 201, adminId, email: cleanEmail };
}

export function loginAdmin(db, { email, password, ip, userAgent }) {
  const rl = checkRateLimit(db, 'admin_login', 8, 900, ip);
  if (!rl.allowed) {
    return {
      ok: false,
      status: 429,
      message: 'Too many login attempts from this network. Please wait 15 minutes.',
    };
  }

  const cleanEmail = cleanText(email, 254).toLowerCase();
  const user = db.prepare('SELECT * FROM admin_users WHERE email = ?').get(cleanEmail);
  if (!user || !user.is_active) {
    return { ok: false, status: 401, message: 'Invalid email address or password.' };
  }

  if (user.locked_until && new Date(user.locked_until).getTime() > Date.now()) {
    return {
      ok: false,
      status: 423,
      message: 'This account is temporarily locked after repeated failed attempts. Please try again in 15 minutes.',
    };
  }

  if (!verifyPassword(String(password || ''), user.password_hash)) {
    const nextAttempts = Number(user.failed_login_attempts) + 1;
    const lockedUntil =
      nextAttempts >= 5 ? new Date(Date.now() + 15 * 60 * 1000).toISOString() : null;
    db.prepare(
      `UPDATE admin_users SET failed_login_attempts = ?, locked_until = ?, updated_at = ? WHERE id = ?`
    ).run(nextAttempts, lockedUntil, new Date().toISOString(), user.id);
    auditLog(db, { adminId: Number(user.id), action: 'admin_login_failed', entityType: 'admin_user', entityId: user.id, ip });
    return { ok: false, status: 401, message: 'Invalid email address or password.' };
  }

  const nowIso = new Date().toISOString();
  db.prepare(
    `UPDATE admin_users SET failed_login_attempts = 0, locked_until = NULL, last_login_at = ?, updated_at = ? WHERE id = ?`
  ).run(nowIso, nowIso, user.id);

  const rawSessionToken = generateToken(32);
  const csrfToken = generateToken(32);
  const expiresAt = new Date(Date.now() + 8 * 3600 * 1000).toISOString(); // 8-hour absolute limit

  const sessInfo = db
    .prepare(
      `INSERT INTO admin_sessions (token_hash, csrf_token, admin_user_id, session_version, ip_hash, user_agent, expires_at, last_active_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?)`
    )
    .run(
      hashToken(rawSessionToken),
      csrfToken,
      user.id,
      Number(user.session_version),
      hashIp(ip),
      cleanText(userAgent, 200),
      expiresAt,
      nowIso
    );

  auditLog(db, { adminId: Number(user.id), action: 'admin_login_success', entityType: 'admin_user', entityId: user.id, ip });

  return {
    ok: true,
    status: 200,
    sessionToken: rawSessionToken,
    sessionId: Number(sessInfo.lastInsertRowid),
    csrfToken,
    admin: {
      id: Number(user.id),
      name: user.name,
      email: user.email,
      role: user.role,
    },
  };
}

export function authenticateSession(db, rawSessionToken) {
  if (!rawSessionToken || rawSessionToken.length < 32) return null;
  const sess = db
    .prepare(
      `SELECT s.*, u.name, u.email, u.role, u.is_active, u.session_version AS current_version, u.last_login_at, u.password_changed_at
       FROM admin_sessions s
       JOIN admin_users u ON u.id = s.admin_user_id
       WHERE s.token_hash = ?`
    )
    .get(hashToken(rawSessionToken));

  if (!sess) return null;
  const now = Date.now();
  const expMs = new Date(sess.expires_at).getTime();
  const idleMs = new Date(sess.last_active_at).getTime() + 2 * 3600 * 1000; // 2-hour idle timeout

  if (
    !sess.is_active ||
    Number(sess.session_version) !== Number(sess.current_version) ||
    expMs <= now ||
    idleMs <= now
  ) {
    db.prepare('DELETE FROM admin_sessions WHERE id = ?').run(sess.id);
    return null;
  }

  db.prepare('UPDATE admin_sessions SET last_active_at = ? WHERE id = ?').run(
    new Date().toISOString(),
    sess.id
  );

  return {
    sessionId: Number(sess.id),
    csrfToken: sess.csrf_token,
    admin: {
      id: Number(sess.admin_user_id),
      name: sess.name,
      email: sess.email,
      role: sess.role,
      lastLoginAt: sess.last_login_at,
      passwordChangedAt: sess.password_changed_at,
    },
  };
}

export function logoutSession(db, rawSessionToken, ip) {
  if (!rawSessionToken) return;
  const sess = db
    .prepare('SELECT id, admin_user_id FROM admin_sessions WHERE token_hash = ?')
    .get(hashToken(rawSessionToken));
  if (sess) {
    db.prepare('DELETE FROM admin_sessions WHERE id = ?').run(sess.id);
    auditLog(db, {
      adminId: Number(sess.admin_user_id),
      action: 'admin_logout',
      entityType: 'admin_user',
      entityId: sess.admin_user_id,
      ip,
    });
  }
}

export async function changeAdminPassword(db, { auth, currentPassword, newPassword, confirmPassword, ip }) {
  const user = db.prepare('SELECT * FROM admin_users WHERE id = ?').get(auth.admin.id);
  if (!user || !user.is_active) {
    return { ok: false, status: 401, message: 'Session is no longer valid. Please sign in again.' };
  }

  if (!verifyPassword(String(currentPassword || ''), user.password_hash)) {
    auditLog(db, { adminId: Number(user.id), action: 'admin_password_change_denied', entityType: 'admin_user', entityId: user.id, ip });
    return { ok: false, status: 422, message: 'Current password is incorrect.' };
  }

  const strength = validatePasswordStrength(newPassword);
  if (!strength.ok) {
    return { ok: false, status: 422, message: strength.errors.join(' ') };
  }

  if (newPassword !== confirmPassword) {
    return { ok: false, status: 422, message: 'New password and confirmation do not match.' };
  }

  if (verifyPassword(newPassword, user.password_hash)) {
    return { ok: false, status: 422, message: 'New password must be different from your current password.' };
  }

  const nowIso = new Date().toISOString();
  const nextVersion = Number(user.session_version) + 1;
  db.prepare(
    `UPDATE admin_users
     SET password_hash = ?, session_version = ?, password_changed_at = ?, updated_at = ?
     WHERE id = ?`
  ).run(hashPassword(newPassword), nextVersion, nowIso, nowIso, user.id);

  // Invalidate all OTHER active sessions and rotate current session token + version
  db.prepare('DELETE FROM admin_sessions WHERE admin_user_id = ? AND id != ?').run(user.id, auth.sessionId);
  const newSessionToken = generateToken(32);
  const newCsrf = generateToken(32);
  db.prepare(
    `UPDATE admin_sessions SET token_hash = ?, csrf_token = ?, session_version = ?, last_active_at = ? WHERE id = ?`
  ).run(hashToken(newSessionToken), newCsrf, nextVersion, nowIso, auth.sessionId);

  auditLog(db, { adminId: Number(user.id), action: 'admin_password_changed', entityType: 'admin_user', entityId: user.id, ip });

  // Send security notification email (NEVER includes any password!)
  const cfg = getConfig();
  const mailRes = await sendMail(db, {
    to: user.email,
    subject: 'Security Notice: Your Youths at Heart admin password was changed',
    text: [
      `Hello ${user.name},`,
      '',
      `The password for your Youths at Heart Corporation administrator account (${user.email}) was changed on ${nowIso}.`,
      'All other active administrator sessions have been signed out automatically.',
      '',
      'If you authorized this change, no further action is needed.',
      `If you did NOT authorize this change, immediately recover your account at ${cfg.appUrl}/admin/forgot-password or contact your system administrator.`,
    ].join('\n'),
    eventType: 'admin_password_changed',
    entityType: 'admin_user',
    entityId: String(user.id),
  });

  return {
    ok: true,
    status: 200,
    newSessionToken,
    newCsrf,
    notification_status: mailRes.status,
    message: mailRes.sent
      ? 'Your password has been updated securely, other active sessions have been signed out, and a security confirmation email has been sent.'
      : 'Your password has been updated securely and other active sessions have been signed out. (Note: email delivery is not configured yet, so no security email was sent.)',
  };
}

export async function requestPasswordReset(db, { email, ip }) {
  const rl = checkRateLimit(db, 'admin_forgot_password', 5, 900, ip);
  if (!rl.allowed) {
    return {
      ok: false,
      status: 429,
      message: 'Too many password reset requests. Please wait 15 minutes before trying again.',
    };
  }

  const genericMessage =
    'If an account matches the supplied email address, password-reset instructions will be sent.';
  const cleanEmail = cleanText(email, 254).toLowerCase();
  if (!isValidEmail(cleanEmail)) {
    return { ok: false, status: 422, message: 'Please enter a valid email address.' };
  }

  const user = db.prepare('SELECT id, name, email, is_active FROM admin_users WHERE email = ?').get(cleanEmail);
  if (!user || !user.is_active) {
    // Do not reveal account existence
    return { ok: true, status: 200, message: genericMessage };
  }

  const nowIso = new Date().toISOString();
  // Invalidate any previously issued unused tokens for this admin
  db.prepare('UPDATE password_reset_tokens SET used_at = ? WHERE admin_user_id = ? AND used_at IS NULL').run(
    nowIso,
    user.id
  );

  const rawResetToken = generateToken(32);
  const expiresAt = new Date(Date.now() + 30 * 60 * 1000).toISOString(); // 30 minutes
  db.prepare(
    `INSERT INTO password_reset_tokens (admin_user_id, token_hash, expires_at, requested_ip_hash)
     VALUES (?, ?, ?, ?)`
  ).run(user.id, hashToken(rawResetToken), expiresAt, hashIp(ip));

  auditLog(db, { adminId: Number(user.id), action: 'admin_password_reset_requested', entityType: 'admin_user', entityId: user.id, ip });

  const cfg = getConfig();
  const resetUrl = `${cfg.appUrl}/admin/reset-password?token=${encodeURIComponent(rawResetToken)}`;
  const mailRes = await sendMail(db, {
    to: user.email,
    subject: 'Password Reset Request — Youths at Heart Corporation Admin',
    text: [
      `Hello ${user.name},`,
      '',
      'We received a request to reset the password for your Youths at Heart Corporation administrator account.',
      '',
      'Open this secure single-use link within 30 minutes to choose a new password:',
      resetUrl,
      '',
      'If you did not request a password reset, you can safely ignore this email. Your existing password remains unchanged.',
    ].join('\n'),
    html: `<p>Hello ${escapeHtml(user.name)},</p><p>We received a request to reset the password for your <strong>Youths at Heart Corporation</strong> administrator account.</p><p><a href="${escapeHtml(resetUrl)}" style="display:inline-block;padding:12px 22px;background:#0f2442;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:700;">Reset Administrator Password</a></p><p style="font-size:13px;color:#555;">This single-use link expires in 30 minutes. If you did not request this, you can safely ignore this message.</p>`,
    eventType: 'admin_password_reset_link',
    entityType: 'admin_user',
    entityId: String(user.id),
  });

  return {
    ok: true,
    status: 200,
    mailStatus: mailRes.status,
    message: genericMessage,
  };
}

export function verifyPasswordResetToken(db, rawToken) {
  const token = cleanText(rawToken, 200);
  if (token.length < 32) return { valid: false, reason: 'This password-reset link is invalid.' };

  const row = db
    .prepare(
      `SELECT t.*, u.email, u.name, u.is_active, u.session_version
       FROM password_reset_tokens t
       JOIN admin_users u ON u.id = t.admin_user_id
       WHERE t.token_hash = ?`
    )
    .get(hashToken(token));

  if (!row || !row.is_active) {
    return { valid: false, reason: 'This password-reset link is invalid or unavailable.' };
  }
  if (row.used_at) {
    return { valid: false, reason: 'This password-reset link has already been used. Please request a new link.' };
  }
  if (new Date(row.expires_at).getTime() <= Date.now()) {
    return { valid: false, reason: 'This password-reset link has expired. Please request a new link.' };
  }
  return { valid: true, tokenRow: row };
}

export async function completePasswordReset(db, { rawToken, newPassword, confirmPassword, ip }) {
  const check = verifyPasswordResetToken(db, rawToken);
  if (!check.valid) {
    return { ok: false, status: 400, message: check.reason };
  }

  const strength = validatePasswordStrength(newPassword);
  if (!strength.ok) {
    return { ok: false, status: 422, message: strength.errors.join(' ') };
  }
  if (newPassword !== confirmPassword) {
    return { ok: false, status: 422, message: 'New password and confirmation do not match.' };
  }

  const row = check.tokenRow;
  const nowIso = new Date().toISOString();
  const nextVersion = Number(row.session_version) + 1;

  // Atomically update password, mark token used, clear lockouts, and revoke ALL active sessions
  db.exec('BEGIN IMMEDIATE');
  try {
    const res = db
      .prepare('UPDATE password_reset_tokens SET used_at = ? WHERE id = ? AND used_at IS NULL')
      .run(nowIso, row.id);
    if (Number(res.changes) !== 1) {
      db.exec('ROLLBACK');
      return { ok: false, status: 400, message: 'This password-reset link has already been used.' };
    }
    db.prepare(
      `UPDATE admin_users
       SET password_hash = ?, session_version = ?, failed_login_attempts = 0, locked_until = NULL,
           password_changed_at = ?, updated_at = ?
       WHERE id = ?`
    ).run(hashPassword(newPassword), nextVersion, nowIso, nowIso, row.admin_user_id);

    db.prepare('DELETE FROM admin_sessions WHERE admin_user_id = ?').run(row.admin_user_id);
    db.exec('COMMIT');
  } catch (err) {
    try {
      db.exec('ROLLBACK');
    } catch {}
    throw err;
  }

  auditLog(db, {
    adminId: Number(row.admin_user_id),
    action: 'admin_password_reset_completed',
    entityType: 'admin_user',
    entityId: row.admin_user_id,
    ip,
  });

  const cfg = getConfig();
  const mailRes = await sendMail(db, {
    to: row.email,
    subject: 'Security Notice: Your Youths at Heart admin password was reset',
    text: [
      `Hello ${row.name},`,
      '',
      `The password for your Youths at Heart Corporation administrator account (${row.email}) was reset on ${nowIso}.`,
      'All previously active sessions have been signed out.',
      '',
      'If you authorized this reset, you can now sign in with your new password.',
      `If you did NOT authorize this reset, contact your organization leadership immediately and secure your email account (${cfg.appUrl}/admin/forgot-password).`,
    ].join('\n'),
    eventType: 'admin_password_reset_alert',
    entityType: 'admin_user',
    entityId: String(row.admin_user_id),
  });

  return {
    ok: true,
    status: 200,
    notification_status: mailRes.status,
    message: 'Your password has been reset securely. All previous sessions have been signed out. You may now sign in with your new password.',
  };
}

/* ==========================================================================
   Admin Dashboard Data Queries (100% Live Database Queries, Zero Dummy Data)
   ========================================================================== */

export function getDashboardOverview(db) {
  const counts = {
    subscribers: Number(db.prepare("SELECT COUNT(*) AS c FROM newsletter_subscribers WHERE status = 'subscribed'").get().c),
    subscribersTotal: Number(db.prepare('SELECT COUNT(*) AS c FROM newsletter_subscribers').get().c),
    subscribersPending: Number(db.prepare("SELECT COUNT(*) AS c FROM newsletter_subscribers WHERE status = 'pending'").get().c),
    volunteers: Number(db.prepare('SELECT COUNT(*) AS c FROM volunteer_applications').get().c),
    volunteersNew: Number(db.prepare("SELECT COUNT(*) AS c FROM volunteer_applications WHERE status = 'new'").get().c),
    partnerships: Number(db.prepare('SELECT COUNT(*) AS c FROM partnership_inquiries').get().c),
    partnershipsNew: Number(db.prepare("SELECT COUNT(*) AS c FROM partnership_inquiries WHERE status = 'new'").get().c),
    programs: Number(db.prepare('SELECT COUNT(*) AS c FROM program_inquiries').get().c),
    programsNew: Number(db.prepare("SELECT COUNT(*) AS c FROM program_inquiries WHERE status = 'new'").get().c),
    contacts: Number(db.prepare('SELECT COUNT(*) AS c FROM contact_messages').get().c),
    contactsNew: Number(db.prepare("SELECT COUNT(*) AS c FROM contact_messages WHERE status = 'new'").get().c),
    events: Number(db.prepare('SELECT COUNT(*) AS c FROM event_inquiries').get().c),
    eventsNew: Number(db.prepare("SELECT COUNT(*) AS c FROM event_inquiries WHERE status = 'new'").get().c),
    donations: Number(db.prepare('SELECT COUNT(*) AS c FROM donation_inquiries').get().c),
    donationsNew: Number(db.prepare("SELECT COUNT(*) AS c FROM donation_inquiries WHERE status = 'new'").get().c),
  };

  // Recent submissions across all 6 inquiry tables
  const recentSql = `
    SELECT 'volunteers' AS section, 'Volunteer Application' AS label, id, reference_code, full_name AS sender, email, interest AS summary, status, created_at FROM volunteer_applications
    UNION ALL
    SELECT 'partnerships' AS section, 'Partnership Inquiry' AS label, id, reference_code, contact_name || ' (' || organization || ')' AS sender, email, organization_type AS summary, status, created_at FROM partnership_inquiries
    UNION ALL
    SELECT 'programs' AS section, 'Program Inquiry' AS label, id, reference_code, parent_or_adult_name AS sender, email, program_topic AS summary, status, created_at FROM program_inquiries
    UNION ALL
    SELECT 'contacts' AS section, 'Contact Message' AS label, id, reference_code, name AS sender, email, topic AS summary, status, created_at FROM contact_messages
    UNION ALL
    SELECT 'events' AS section, 'Event Inquiry' AS label, id, reference_code, name AS sender, email, topic AS summary, status, created_at FROM event_inquiries
    UNION ALL
    SELECT 'donations' AS section, 'Donation Inquiry' AS label, id, reference_code, name AS sender, email, topic AS summary, status, created_at FROM donation_inquiries
    ORDER BY created_at DESC
    LIMIT 12
  `;
  const recent = db.prepare(recentSql).all();
  const notifications = db
    .prepare('SELECT * FROM notification_logs ORDER BY created_at DESC LIMIT 8')
    .all();

  return { counts, recent, notifications };
}

export function listSubmissions(db, sectionKey, { search = '', status = '', sort = 'desc', page = 1, pageSize = 20 } = {}) {
  const section = SUBMISSION_SECTIONS[sectionKey];
  if (!section) return null;

  const where = [];
  const params = [];
  if (status && section.statuses.includes(status)) {
    where.push('status = ?');
    params.push(status);
  }
  const q = cleanText(search, 120);
  if (q) {
    const like = `%${q}%`;
    where.push(`(${section.searchCols.map((c) => `${c} LIKE ?`).join(' OR ')})`);
    for (let i = 0; i < section.searchCols.length; i++) params.push(like);
  }

  const whereSql = where.length ? `WHERE ${where.join(' AND ')}` : '';
  const dir = sort === 'asc' ? 'ASC' : 'DESC';
  const safePage = Math.max(1, Number.parseInt(String(page), 10) || 1);
  const safeSize = Math.max(1, Math.min(100, Number.parseInt(String(pageSize), 10) || 20));
  const offset = (safePage - 1) * safeSize;

  const total = Number(db.prepare(`SELECT COUNT(*) AS c FROM ${section.table} ${whereSql}`).get(...params).c);
  const rows = db
    .prepare(`SELECT * FROM ${section.table} ${whereSql} ORDER BY created_at ${dir}, id ${dir} LIMIT ? OFFSET ?`)
    .all(...params, safeSize, offset);

  return {
    section,
    rows,
    total,
    page: safePage,
    pageSize: safeSize,
    totalPages: Math.max(1, Math.ceil(total / safeSize)),
  };
}

export function updateSubmissionRecord(db, sectionKey, id, { status, adminNotes, adminId, ip }) {
  const section = SUBMISSION_SECTIONS[sectionKey];
  if (!section) return { ok: false, status: 404, message: 'Unknown section.' };
  if (!section.statuses.includes(status)) {
    return { ok: false, status: 422, message: 'Invalid status for this record type.' };
  }
  const row = db.prepare(`SELECT id, reference_code FROM ${section.table} WHERE id = ?`).get(id);
  if (!row) return { ok: false, status: 404, message: 'Record not found.' };

  const nowIso = new Date().toISOString();
  const reviewedAt = status !== 'new' ? nowIso : null;
  db.prepare(
    `UPDATE ${section.table}
     SET status = ?, admin_notes = ?, reviewed_at = COALESCE(reviewed_at, ?), updated_at = ?
     WHERE id = ?`
  ).run(status, cleanText(adminNotes, 2000) || null, reviewedAt, nowIso, id);

  auditLog(db, {
    adminId,
    action: 'record_updated',
    entityType: sectionKey,
    entityId: row.reference_code,
    ip,
    details: { status },
  });
  return { ok: true, status: 200, message: `Updated ${row.reference_code} to ${section.statusLabels[status]}.` };
}

export function deleteSubmissionRecord(db, sectionKey, id, { adminId, ip }) {
  const section = SUBMISSION_SECTIONS[sectionKey];
  if (!section) return { ok: false, status: 404, message: 'Unknown section.' };
  const row = db.prepare(`SELECT id, reference_code FROM ${section.table} WHERE id = ?`).get(id);
  if (!row) return { ok: false, status: 404, message: 'Record not found.' };

  db.prepare(`DELETE FROM ${section.table} WHERE id = ?`).run(id);
  auditLog(db, {
    adminId,
    action: 'record_deleted',
    entityType: sectionKey,
    entityId: row.reference_code,
    ip,
  });
  return { ok: true, status: 200, message: `Deleted ${row.reference_code}.` };
}

export function listSubscribers(db, { search = '', status = '', sort = 'desc', page = 1, pageSize = 25 } = {}) {
  const where = [];
  const params = [];
  if (['pending', 'subscribed', 'unsubscribed'].includes(status)) {
    where.push('status = ?');
    params.push(status);
  }
  const q = cleanText(search, 120);
  if (q) {
    where.push('email LIKE ?');
    params.push(`%${q}%`);
  }
  const whereSql = where.length ? `WHERE ${where.join(' AND ')}` : '';
  const dir = sort === 'asc' ? 'ASC' : 'DESC';
  const safePage = Math.max(1, Number.parseInt(String(page), 10) || 1);
  const safeSize = Math.max(1, Math.min(100, Number.parseInt(String(pageSize), 10) || 25));
  const offset = (safePage - 1) * safeSize;

  const total = Number(db.prepare(`SELECT COUNT(*) AS c FROM newsletter_subscribers ${whereSql}`).get(...params).c);
  const rows = db
    .prepare(
      `SELECT id, email, status, consent_given, confirmed_at, unsubscribed_at, created_at
       FROM newsletter_subscribers ${whereSql}
       ORDER BY created_at ${dir}, id ${dir} LIMIT ? OFFSET ?`
    )
    .all(...params, safeSize, offset);

  const summaryRows = db
    .prepare('SELECT status, COUNT(*) AS c FROM newsletter_subscribers GROUP BY status')
    .all();
  const counts = { subscribed: 0, pending: 0, unsubscribed: 0, total: 0 };
  for (const r of summaryRows) {
    if (r.status in counts) counts[r.status] = Number(r.c);
    counts.total += Number(r.c);
  }

  return { rows, total, counts, page: safePage, pageSize: safeSize, totalPages: Math.max(1, Math.ceil(total / safeSize)) };
}

export function updateSubscriberStatus(db, id, status, { adminId, ip }) {
  if (!['subscribed', 'unsubscribed'].includes(status)) {
    return { ok: false, status: 422, message: 'Invalid subscriber status.' };
  }
  const row = db.prepare('SELECT id, email FROM newsletter_subscribers WHERE id = ?').get(id);
  if (!row) return { ok: false, status: 404, message: 'Subscriber not found.' };
  const nowIso = new Date().toISOString();
  if (status === 'unsubscribed') {
    db.prepare(
      `UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = ?, confirm_token_hash = NULL, updated_at = ? WHERE id = ?`
    ).run(nowIso, nowIso, id);
  } else {
    db.prepare(
      `UPDATE newsletter_subscribers SET status = 'subscribed', confirmed_at = COALESCE(confirmed_at, ?), unsubscribed_at = NULL, updated_at = ? WHERE id = ?`
    ).run(nowIso, nowIso, id);
  }
  auditLog(db, { adminId, action: 'subscriber_status_updated', entityType: 'subscribers', entityId: String(id), ip, details: { status } });
  return { ok: true, status: 200, message: `Updated ${row.email} to ${status}.` };
}

export function deleteSubscriber(db, id, { adminId, ip }) {
  const row = db.prepare('SELECT id, email FROM newsletter_subscribers WHERE id = ?').get(id);
  if (!row) return { ok: false, status: 404, message: 'Subscriber not found.' };
  db.prepare('DELETE FROM newsletter_subscribers WHERE id = ?').run(id);
  auditLog(db, { adminId, action: 'subscriber_deleted', entityType: 'subscribers', entityId: String(id), ip });
  return { ok: true, status: 200, message: `Removed ${row.email}.` };
}
