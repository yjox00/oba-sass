import mongoose, { Types } from "mongoose";
import nodemailer from "nodemailer";

import Store from "@/models/Store";
import type { ISubscription } from "@/models/Subscription";

type InvoiceSnapshot = {
  _id: mongoose.Types.ObjectId | string;
  plan_name?: string;
  plan_slug?: string;
  plan_id?: string;
  customer_name?: string;
  customer_email?: string;
  connections?: number;
};

type ActivationParams = {
  storeId: mongoose.Types.ObjectId | string | null | undefined;
  invoice: InvoiceSnapshot;
  subscriptions: Array<ISubscription & { _id: mongoose.Types.ObjectId }>;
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
  const options: nodemailer.TransportOptions = {
    host: smtp.host,
    port: smtp.port ?? 587,
    secure: Boolean(smtp.secure),
  };
  if (smtp.username && smtp.password) {
    options.auth = {
      user: smtp.username,
      pass: smtp.password,
    };
  }
  return nodemailer.createTransport(options);
};

const buildAdminHtml = (
  invoice: InvoiceSnapshot,
  subscriptions: ActivationParams["subscriptions"],
) => {
  const rows = subscriptions
    .map(
      (sub, index) => `
        <tr>
          <td style="padding:8px 12px;border-bottom:1px solid #e5e7eb;">
            Device ${sub.device_number ?? index + 1}
          </td>
          <td style="padding:8px 12px;border-bottom:1px solid #e5e7eb;">
            ${sub.xtream_host || "N/A"}
            <div style="font-size:13px;color:#4b5563;">
              User: ${sub.xtream_username || "N/A"}<br/>
              Pass: ${sub.xtream_password || "N/A"}
            </div>
            ${sub.m3u_url ? `<div style="margin-top:4px;"><a href="${sub.m3u_url}" style="color:#2563eb;">M3U link</a></div>` : ""}
          </td>
          <td style="padding:8px 12px;border-bottom:1px solid #e5e7eb;">
            ${formatDateTime(sub.expires_at)}
          </td>
        </tr>
      `,
    )
    .join("");

  return `
    <h2 style="font-family:Inter,Arial,sans-serif;margin:0 0 12px;">
      New subscription activated
    </h2>
    <p style="font-family:Inter,Arial,sans-serif;font-size:14px;color:#1f2937;margin:0 0 16px;">
      ${invoice.customer_name ?? "A customer"} (${invoice.customer_email ?? "N/A"}) completed payment for
      <strong>${invoice.plan_name ?? invoice.plan_slug ?? invoice.plan_id ?? "IPTV plan"}</strong>.
    </p>
    <table style="width:100%;border-collapse:collapse;font-family:Inter,Arial,sans-serif;font-size:14px;color:#111827;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;">
      <thead>
        <tr style="background:#f8fafc;text-transform:uppercase;font-size:11px;letter-spacing:0.08em;color:#475569;">
          <th style="padding:10px 12px;text-align:left;">Device</th>
          <th style="padding:10px 12px;text-align:left;">Credentials</th>
          <th style="padding:10px 12px;text-align:left;">Expires</th>
        </tr>
      </thead>
      <tbody>
        ${rows}
      </tbody>
    </table>
  `;
};

const sendAdminEmail = async (
  store: Awaited<ReturnType<typeof Store.findById>> | null,
  invoice: InvoiceSnapshot,
  subscriptions: ActivationParams["subscriptions"],
) => {
  if (!store?.notification_email) return;
  const transporter = buildTransporter(store);
  if (!transporter) return;

  const html = buildAdminHtml(invoice, subscriptions);
  const fromAddress = store.smtp?.username || "no-reply@iptv.app";
  const subjectPlan = invoice.plan_name ?? invoice.plan_slug ?? "IPTV plan";

  await transporter.sendMail({
    from: `${store.store_name || store.domain || "IPTV Store"} <${fromAddress}>`,
    to: store.notification_email,
    subject: `[Subscriptions] ${subjectPlan} activated`,
    html,
  });
};

const sendTelegram = async (
  store: Awaited<ReturnType<typeof Store.findById>> | null,
  invoice: InvoiceSnapshot,
  subscriptions: ActivationParams["subscriptions"],
) => {
  const telegram = store?.telegram;
  if (!telegram?.enabled || !telegram.bot_token) return;
  const ids = Array.isArray(telegram.chat_ids) ? telegram.chat_ids : [];
  if (!ids.length) return;

  const planLabel =
    invoice.plan_name ??
    invoice.plan_slug ??
    invoice.plan_id ??
    "IPTV plan";
  const connectionsLabel =
    typeof invoice.connections === "number" && invoice.connections > 1
      ? `${invoice.connections} devices`
      : "1 device";

  const first = subscriptions[0];
  const lines = [
    "*New subscription activated*",
    `Store: ${store?.domain ?? "N/A"}`,
    `Customer: ${invoice.customer_name ?? "Unknown"} (${invoice.customer_email ?? "unknown"})`,
    `Plan: ${planLabel} (${connectionsLabel})`,
    "",
    first ? `Type: ${first.type?.toUpperCase() ?? "M3U"}` : "",
  ].filter(Boolean);

  if (first?.m3u_url) {
    lines.push(`M3U: ${first.m3u_url.substring(0, 60)}...`);
  }
  if (first?.xtream_host) {
    lines.push(`Host: ${first.xtream_host}`);
    lines.push(`Username: ${first.xtream_username}`);
    lines.push(`Password: ${first.xtream_password}`);
  }
  if (first) {
    lines.push(`Activated: ${formatDateTime(first.activated_at)}`);
    lines.push(`Expires: ${formatDateTime(first.expires_at)}`);
  }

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
          console.error("[notifySubscriptionActivation][telegram]", error);
        }),
      ),
  );
};

const resolveStore = async (storeId: ActivationParams["storeId"]) => {
  if (!storeId) return null;
  const asString =
    typeof storeId === "string" ? storeId : (storeId as mongoose.Types.ObjectId).toString();
  if (Types.ObjectId.isValid(asString)) {
    const byId = await Store.findById(asString).lean();
    if (byId) return byId;
  }
  return Store.findOne({ store_id: asString }).lean();
};

export async function notifySubscriptionActivation(params: ActivationParams) {
  try {
    if (!params.subscriptions.length) return;
    const store = await resolveStore(params.storeId);
    if (!store) return;

    await Promise.all([
      sendAdminEmail(store, params.invoice, params.subscriptions).catch((error) =>
        console.error("[notifySubscriptionActivation][admin email]", error),
      ),
      sendTelegram(store, params.invoice, params.subscriptions).catch((error) =>
        console.error("[notifySubscriptionActivation][telegram send]", error),
      ),
    ]);
  } catch (error) {
    console.error("[notifySubscriptionActivation]", error);
  }
}
