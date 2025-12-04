import mongoose from "mongoose";
import nodemailer from "nodemailer";

import Store from "@/models/Store";
import type { TrialDocument } from "@/models/Trial";
import type { ITrialRequest } from "@/models/TrialRequest";
import { ensureCustomerRecord } from "@/lib/customerAccounts";
import { buildCustomerPortalEmailHtml } from "@/lib/customerWelcomeEmail";

const buildSetupGuideUrl = (domain?: string | null, slug?: string | null) => {
  if (!domain || !slug) return "";
  try {
    const base = domain.startsWith("http") ? domain : `https://${domain.replace(/^\/+/, "")}`;
    return new URL(slug, base).toString();
  } catch {
    return "";
  }
};

const formatDateTime = (value?: Date | string | null) => {
  if (!value) return "Not set";
  const date = value instanceof Date ? value : new Date(value);
  if (Number.isNaN(date.getTime())) return "Not set";
  return new Intl.DateTimeFormat("en-US", {
    dateStyle: "medium",
    timeStyle: "short",
  }).format(date);
};

const buildTransporter = (store: Awaited<ReturnType<typeof Store.findById>> | null) => {
  if (!store?.smtp?.host) return null;
  const { smtp } = store;
  const transportOptions: nodemailer.TransportOptions = {
    host: smtp.host,
    port: smtp.port ?? 587,
    secure: Boolean(smtp.secure),
  };
  if (smtp.username && smtp.password) {
    transportOptions.auth = {
      user: smtp.username,
      pass: smtp.password,
    };
  }
  return nodemailer.createTransport(transportOptions);
};

const buildAdminHtml = (trial: TrialDocument, request: ITrialRequest) => `
  <h2 style="font-family: Inter, Arial, sans-serif; margin: 0 0 12px;">New trial assigned</h2>
  <p style="margin:0 0 16px;font-size:14px;color:#4b5563;">
    A trial from <strong>${request.name}</strong> (${request.email}) has been paired with a credential.
  </p>
  <table style="font-family:Inter,Arial,sans-serif;font-size:14px;border-collapse:collapse;">
    <tr><td style="padding:4px 8px;color:#6b7280;">Plan</td><td style="padding:4px 8px;color:#111827;">${request.plan_requested}</td></tr>
    <tr><td style="padding:4px 8px;color:#6b7280;">Host</td><td style="padding:4px 8px;color:#111827;">${trial.host}</td></tr>
    <tr><td style="padding:4px 8px;color:#6b7280;">Username</td><td style="padding:4px 8px;color:#111827;">${trial.username}</td></tr>
    <tr><td style="padding:4px 8px;color:#6b7280;">Password</td><td style="padding:4px 8px;color:#111827;">${trial.password}</td></tr>
    <tr><td style="padding:4px 8px;color:#6b7280;">M3U</td><td style="padding:4px 8px;color:#111827;"><a href="${trial.link}" target="_blank" style="color:#2563eb;">Download link</a></td></tr>
    <tr><td style="padding:4px 8px;color:#6b7280;">Expires</td><td style="padding:4px 8px;color:#111827;">${formatDateTime(trial.expires_at)}</td></tr>
  </table>
`;

const sendAdminEmail = async (
  store: Awaited<ReturnType<typeof Store.findById>> | null,
  trial: TrialDocument,
  request: ITrialRequest,
) => {
  if (!store?.notification_email) return;
  const transporter = buildTransporter(store);
  if (!transporter) return;
  const fromAddress = store.smtp?.username || "no-reply@sassai.com";
  await transporter.sendMail({
    from: fromAddress,
    to: store.notification_email,
    replyTo: store.notification_email,
    subject: `[Trials] ${request.name} assigned`,
    html: buildAdminHtml(trial, request),
  });
};

const sendCustomerEmail = async (
  store: Awaited<ReturnType<typeof Store.findById>> | null,
  trial: TrialDocument,
  request: mongoose.Document<ITrialRequest> & ITrialRequest,
) => {
  if (!store?.smtp?.host) return;
  const transporter = buildTransporter(store);
  if (!transporter) return;

  const { customer, passwordIssued } = await ensureCustomerRecord(
    { name: request.name, email: request.email, storeId: request.store as mongoose.Types.ObjectId },
    { rotatePassword: true },
  );
  const password = passwordIssued || "reset via portal";
  const baseUrl = process.env.NEXT_PUBLIC_APP_URL || process.env.NEXTAUTH_URL || "http://localhost:3000";
  const loginUrl = new URL("/login", baseUrl).toString();

  const storeDomain = store.domain || "";
  const setupGuideUrl = store.setup_guide_slug ? buildSetupGuideUrl(storeDomain, store.setup_guide_slug) : "";
  const storeMeta = {
    name: store.store_name || store.domain,
    domain: storeDomain,
    whatsapp: store.whatsapp_support,
    setupGuideUrl,
  };

  const html = buildCustomerPortalEmailHtml({
    customer,
    password,
    loginUrl,
    clientAreaUrl: "",
    trial: {
      host: trial.host,
      username: trial.username,
      password: trial.password,
      link: trial.link,
      expiresAt: trial.expires_at,
    },
    storeMeta,
  });

  const fromAddress = store.smtp?.username || "no-reply@iptv.app";
  const fromLabel = storeMeta.name || "IP-TV Support";
  await transporter.sendMail({
    from: `${fromLabel} <${fromAddress}>`,
    to: request.email,
    replyTo: store.notification_email || store.smtp?.username || undefined,
    subject: `${fromLabel} dashboard access & trial credentials`,
    html,
  });
};

const sendTelegram = async (
  store: Awaited<ReturnType<typeof Store.findById>> | null,
  trial: TrialDocument,
  request: ITrialRequest,
) => {
  const telegram = store?.telegram;
  if (!telegram?.enabled || !telegram.bot_token) return;
  const ids = Array.isArray(telegram.chat_ids) ? telegram.chat_ids : [];
  if (!ids.length) return;

  const lines = [
    "*New trial assigned*",
    `Store: ${store?.domain ?? "N/A"}`,
    `Customer: ${request.name} (${request.email})`,
    `Plan: ${request.plan_requested}`,
    `Host: ${trial.host}`,
    `Username: ${trial.username}`,
    `Password: ${trial.password}`,
    `Expires: ${formatDateTime(trial.expires_at)}`,
  ];
  const text = lines.join("\n");

  await Promise.all(
    ids
      .filter(Boolean)
      .map((chatId) =>
        fetch(`https://api.telegram.org/bot${telegram.bot_token}/sendMessage`, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            chat_id: chatId.trim(),
            text,
            parse_mode: "Markdown",
            disable_web_page_preview: true,
          }),
        }).catch((error) => {
          console.error("[notifyTrialAssignment][telegram]", error);
        }),
      ),
  );
};

export async function notifyTrialAssignment(
  trial: TrialDocument,
  requestDoc: mongoose.Document<ITrialRequest> & ITrialRequest,
) {
  try {
    const store = await Store.findById(requestDoc.store).lean();
    if (!store) return;

    await Promise.all([
      sendAdminEmail(store, trial, requestDoc).catch((error) =>
        console.error("[notifyTrialAssignment][admin email]", error),
      ),
      sendCustomerEmail(store, trial, requestDoc).catch((error) =>
        console.error("[notifyTrialAssignment][customer email]", error),
      ),
      sendTelegram(store, trial, requestDoc).catch((error) =>
        console.error("[notifyTrialAssignment][telegram]", error),
      ),
    ]);
  } catch (error) {
    console.error("[notifyTrialAssignment]", error);
  }
}
