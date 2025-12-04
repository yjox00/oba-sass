import { Types } from "mongoose";

import Store from "@/models/Store";
import type Customer from "@/models/Customer";
import Invoice from "@/models/Invoice";
import Subscription from "@/models/Subscription";
import { fetchBrandingSettings } from "@/lib/appSettings";
import { generateInvoicePdfBuffer, shortId } from "@/lib/pdf/invoicePdf";
import { buildMailTransport } from "@/lib/email/mailer";

type DeviceCredential = {
  deviceNumber: number;
  packageName?: string;
  m3u_url: string;
  xtream_host: string;
  xtream_username: string;
  xtream_password: string;
  expires_at?: Date | string | null;
};

type SubscriptionEmailParams = {
  customer: Customer;
  devices: DeviceCredential[];
  planName: string;
  invoiceId: string;
  clientAreaUrl?: string;
  invoiceUrl?: string;
  invoicePdfUrl?: string;
  portalPassword?: string;
};

const formatDate = (value?: Date | string | null) => {
  if (!value) return "Not set";
  const date = value instanceof Date ? value : new Date(value);
  if (Number.isNaN(date.getTime())) return "Not set";
  return new Intl.DateTimeFormat("en-US", {
    month: "short",
    day: "numeric",
    year: "numeric",
  }).format(date);
};

const ensureAbsoluteUrl = (value?: string | null) => {
  if (!value) return "";
  if (/^https?:\/\//i.test(value)) return value;
  return `https://${value.replace(/^\/+/, "")}`;
};

const buildDevicesHtml = (devices: DeviceCredential[]) => {
  if (!devices.length) return "";
  return devices
    .map(
      (device) => `
      <tr>
        <td style="padding:0 32px 18px;">
          <div style="background:#080017;border-radius:22px;padding:24px;border:1px solid #241649;">
            <p style="margin:0 0 12px;font-size:11px;text-transform:uppercase;letter-spacing:0.4em;color:#8b7bff;">
              Device ${device.deviceNumber} ${device.packageName ? `· ${device.packageName}` : ""}
            </p>
            <table cellpadding="0" cellspacing="0" style="width:100%;font-size:14px;color:#ede9ff;">
              <tr><td style="padding:6px 0;width:120px;color:#a7a0d8;">M3U URL</td><td><a href="${device.m3u_url}" style="color:#c084fc;text-decoration:none;">${device.m3u_url}</a></td></tr>
              <tr><td style="padding:6px 0;color:#a7a0d8;">Host</td><td>${device.xtream_host}</td></tr>
              <tr><td style="padding:6px 0;color:#a7a0d8;">Username</td><td>${device.xtream_username}</td></tr>
              <tr><td style="padding:6px 0;color:#a7a0d8;">Password</td><td>${device.xtream_password}</td></tr>
              <tr><td style="padding:6px 0;color:#a7a0d8;">Expires</td><td>${formatDate(device.expires_at)}</td></tr>
            </table>
          </div>
        </td>
      </tr>`
    )
    .join("");
};

export async function sendSubscriptionActivationEmail(
  storeId: Types.ObjectId | string,
  params: SubscriptionEmailParams
) {
  try {
    const store = await Store.findById(storeId);
    const mail = buildMailTransport(store);
    if (!mail) {
      console.warn("[sendSubscriptionActivationEmail] Store missing SMTP configuration.");
      return;
    }

    const { transporter, fromAddress, storeName } = mail;

    const planDisplay = params.planName?.trim() || "IP-TV Plan";

    const normalizedInvoiceId = params.invoiceId?.toString() ?? "";
    const invoiceDisplayId =
      normalizedInvoiceId.length >= 6
        ? normalizedInvoiceId.slice(-6).toUpperCase()
        : normalizedInvoiceId || "N/A";

  const clientAreaLink =
    params.clientAreaUrl ||
    `${process.env.NEXT_PUBLIC_APP_URL || "http://localhost:3000"}/user?tab=trial`;

  const invoiceLink =
    params.invoiceUrl ||
    `${process.env.NEXT_PUBLIC_APP_URL || "http://localhost:3000"}/invoices/${params.invoiceId}`;

  const invoicePdfLink =
    params.invoicePdfUrl ||
    `${process.env.NEXT_PUBLIC_APP_URL || "http://localhost:3000"}/api/invoices/${params.invoiceId}/pdf`;

  const greetingName =
    params.customer?.name?.trim() ||
    params.customer?.email?.split?.("@")?.[0] ||
    params.customer?.email ||
    "Customer";

  const loginBlock = params.portalPassword
    ? `
      <tr>
        <td style="padding:0 32px 18px;">
          <div style="background:#12002a;border-radius:22px;padding:24px;border:1px solid #2d0c55;">
            <p style="margin:0 0 12px;font-size:11px;text-transform:uppercase;letter-spacing:0.45em;color:#aa8cff;">Portal Access</p>
            <p style="margin:4px 0;font-size:15px;"><strong>Email:</strong> ${params.customer.email}</p>
            <p style="margin:4px 0;font-size:15px;"><strong>Password:</strong> <code style="background:#1d023c;padding:4px 8px;border-radius:8px;border:1px solid rgba(255,255,255,.08);font-size:14px;color:#f8f5ff;">${params.portalPassword}</code></p>
            <p style="margin:12px 0 0;font-size:13px;color:#c4c0dd;">Use these credentials the next time you sign in. You can also click the secure button below for one-click access.</p>
          </div>
        </td>
      </tr>`
    : `
      <tr>
        <td style="padding:0 32px 18px;">
          <div style="background:#12002a;border-radius:22px;padding:24px;border:1px solid #2d0c55;">
            <p style="margin:0;font-size:14px;color:#c4c0dd;">Sign in with <strong>${params.customer.email}</strong> and your existing password. Use the secure button below if you prefer a one-click login.</p>
          </div>
        </td>
      </tr>`;

    const devicesBlock = buildDevicesHtml(params.devices);

    let pdfAttachment: { filename: string; content: Buffer; contentType: string } | null = null;
    try {
      const invoiceDoc = await Invoice.findById(params.invoiceId).lean();
      if (invoiceDoc) {
        const subscriptionDoc = await Subscription.findOne({ invoice: invoiceDoc._id }).lean();
        const branding = await fetchBrandingSettings();
        const pdfBuffer = await generateInvoicePdfBuffer(invoiceDoc, subscriptionDoc || undefined, branding || undefined);
        pdfAttachment = {
          filename: `invoice-${shortId(invoiceDoc._id.toString())}.pdf`,
          content: pdfBuffer,
          contentType: "application/pdf",
          contentDisposition: "attachment",
        };
      }
    } catch (pdfError) {
      console.error("[sendSubscriptionActivationEmail] PDF attachment failed", pdfError);
    }

    const html = `
      <div style="font-family:'Inter',Arial,sans-serif;color:#f4f0ff;background:#050010;padding:24px;">
        <div style="max-width:640px;margin:0 auto;border-radius:34px;background:linear-gradient(165deg,#110024,#06000d);border:1px solid #201442;overflow:hidden;box-shadow:0 40px 80px rgba(5,0,20,0.9);">
          <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
              <td style="padding:36px 38px 30px;background:radial-gradient(circle at 20% 20%,rgba(124,58,237,0.45),transparent 55%);border-bottom:1px solid rgba(255,255,255,0.06);">
                <p style="margin:0 0 14px;font-size:11px;letter-spacing:0.55em;text-transform:uppercase;color:#d7c3ff;">${store.store_name || store.domain || "Your IPTV Store"}</p>
                <h1 style="margin:0 0 10px;font-size:30px;font-weight:700;color:#ffffff;">Your ${planDisplay} subscription is live.</h1>
                <p style="margin:0 0 8px;font-size:15px;line-height:1.8;color:#d8d2ff;">Dear ${greetingName},</p>
                <p style="margin:0;font-size:15px;line-height:1.8;color:#d8d2ff;">Below you will find credentials for each configured device. Keep this email for future reference.</p>
              </td>
            </tr>
            ${loginBlock}
            ${devicesBlock}
            <tr>
              <td style="padding:0 32px 24px;text-align:center;">
                <a href="${clientAreaLink}" style="display:inline-block;padding:14px 30px;border-radius:999px;background:linear-gradient(120deg,#7c3aed,#c084fc);color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;margin-bottom:10px;">Open client area</a>
                <br />
                <a href="${invoicePdfLink}" style="display:inline-block;padding:12px 26px;border-radius:999px;border:1px solid rgba(255,255,255,.2);color:#f6f3ff;text-decoration:none;font-weight:600;font-size:13px;margin-bottom:8px;">Download Invoice PDF</a>
                <p style="margin:6px 0;font-size:13px;color:#cbd5ff;">Invoice #${invoiceDisplayId} is also available <a href="${ensureAbsoluteUrl(invoiceLink)}" style="color:#f6c9ff;text-decoration:none;">in your dashboard</a>.</p>
                <p style="margin:4px 0;font-size:13px;color:#a9a4c7;">Need help? Reply to this email${store.whatsapp_support ? ` or WhatsApp us at <strong>${store.whatsapp_support}</strong>` : ""}.</p>
              </td>
            </tr>
          </table>
        </div>
      </div>
    `;

    const subject = `${storeName} - ${planDisplay} - Order Confirmed : ${invoiceDisplayId}`;

    await transporter.sendMail({
      from: `${storeName} <${fromAddress}>`,
      to: params.customer.email,
      subject,
      html,
      attachments: pdfAttachment ? [pdfAttachment] : undefined,
    });
  } catch (error) {
    console.error("[sendSubscriptionActivationEmail]", error);
  }
}
