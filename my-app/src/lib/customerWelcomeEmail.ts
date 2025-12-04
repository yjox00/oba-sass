import { Types } from "mongoose";

import Store from "@/models/Store";
import type Customer from "@/models/Customer";
import { buildMailTransport } from "@/lib/email/mailer";

type TrialSummary = {
  host: string;
  username: string;
  password: string;
  link: string;
  expiresAt?: Date | string | null;
};

type StoreMeta = {
  name?: string;
  domain?: string;
  whatsapp?: string;
  setupGuideUrl?: string;
};

type SubscriptionCredential = {
  deviceNumber?: number | null;
  packageName?: string | null;
  host?: string | null;
  username?: string | null;
  password?: string | null;
  m3u?: string | null;
  expiresAt?: Date | string | null;
};

type WelcomeEmailParams = {
  customer: Customer;
  password: string;
  loginUrl: string;
  clientAreaUrl?: string;
  trial?: TrialSummary | null;
  subscriptions?: SubscriptionCredential[];
  storeMeta: StoreMeta;
};

const formatDate = (value?: Date | string | null) => {
  if (!value) return "Not available";
  const date = value instanceof Date ? value : new Date(value);
  if (Number.isNaN(date.getTime())) return "Not available";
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

const buildSetupGuideUrl = (domain?: string | null, slug?: string | null) => {
  if (!domain || !slug) return "";
  try {
    return new URL(slug, ensureAbsoluteUrl(domain)).toString();
  } catch {
    return "";
  }
};

export const buildCustomerPortalEmailHtml = ({
  customer,
  password,
  loginUrl,
  clientAreaUrl,
  trial,
  subscriptions,
  storeMeta,
}: WelcomeEmailParams) => {
  const firstName = customer.name?.split(" ")[0] || "there";
  const storeName = storeMeta.name || "Your IP-TV Store";
  const storeLink = ensureAbsoluteUrl(storeMeta.domain);
  const setupGuideLink = storeMeta.setupGuideUrl ? ensureAbsoluteUrl(storeMeta.setupGuideUrl) : "";
  const portalTarget = clientAreaUrl || loginUrl;

  const setupGuideInline = setupGuideLink
    ? `<p style="margin:10px 0 0;font-size:13px;color:#d8d2ff;">Need help setting things up? Follow our <a href="${setupGuideLink}" style="color:#f6c9ff;text-decoration:none;">IP-TV setup guide</a>.</p>`
    : "";

  const subscriptionsSection =
    subscriptions && subscriptions.length
      ? `
      <tr>
        <td style="padding:0 32px 18px;">
          <div style="background:#060014;border-radius:22px;padding:24px;border:1px solid #221043;">
            <p style="margin:0 0 12px;font-size:11px;text-transform:uppercase;letter-spacing:0.45em;color:#cab6ff;">Subscription credentials</p>
            ${subscriptions
              .map(
                (sub, idx) => `
                <div style="border:1px solid rgba(255,255,255,0.08);border-radius:18px;padding:16px;margin:${idx > 0 ? "14px 0 0" : "0"};">
                  <p style="margin:0 0 8px;font-size:13px;color:#b1a5ff;letter-spacing:0.3em;text-transform:uppercase;">Device ${sub.deviceNumber ?? idx + 1}${
                  sub.packageName ? ` • ${sub.packageName}` : ""
                }</p>
                  <table cellpadding="0" cellspacing="0" style="width:100%;font-size:14px;color:#ede9ff;">
                    ${
                      sub.host
                        ? `<tr><td style="padding:4px 0;width:120px;color:#a7a0d8;">Host:</td><td>${sub.host}</td></tr>`
                        : ""
                    }
                    ${
                      sub.username
                        ? `<tr><td style="padding:4px 0;color:#a7a0d8;">Username:</td><td>${sub.username}</td></tr>`
                        : ""
                    }
                    ${
                      sub.password
                        ? `<tr><td style="padding:4px 0;color:#a7a0d8;">Password:</td><td>${sub.password}</td></tr>`
                        : ""
                    }
                    ${
                      sub.m3u
                        ? `<tr><td style="padding:4px 0;color:#a7a0d8;vertical-align:top;">M3U Link:</td><td><a href="${sub.m3u}" style="color:#f6befe;text-decoration:none;">${sub.m3u}</a></td></tr>`
                        : ""
                    }
                  </table>
                  ${
                    sub.expiresAt
                      ? `<p style="margin:10px 0 0;font-size:12px;color:#9ca3c8;">Expires ${formatDate(sub.expiresAt)}</p>`
                      : ""
                  }
                </div>`
              )
              .join("")}
          </div>
        </td>
      </tr>`
      : "";

  const trialSection = trial
    ? `
      <tr>
        <td style="padding:0 32px 18px;">
          <div style="background:#0f0224;border-radius:22px;padding:24px;border:1px solid #201444;">
            <p style="margin:0 0 12px;font-size:11px;text-transform:uppercase;letter-spacing:0.45em;color:#cab6ff;">Trial credentials</p>
            <table cellpadding="0" cellspacing="0" style="width:100%;font-size:14px;color:#ede9ff;">
              <tr><td style="padding:5px 0;width:110px;color:#a7a0d8;">Host:</td><td>${trial.host}</td></tr>
              <tr><td style="padding:5px 0;color:#a7a0d8;">Username:</td><td>${trial.username}</td></tr>
              <tr><td style="padding:5px 0;color:#a7a0d8;">Password:</td><td>${trial.password}</td></tr>
              <tr><td style="padding:5px 0;color:#a7a0d8;vertical-align:top;">M3U Link:</td><td><a href="${trial.link}" style="color:#f6befe;text-decoration:none;">${trial.link}</a></td></tr>
            </table>
            <p style="margin:12px 0 0;font-size:13px;color:#9ca3c8;">Expires ${formatDate(trial.expiresAt)}</p>
            ${setupGuideInline}
          </div>
        </td>
      </tr>`
    : `
      <tr>
        <td style="padding:0 32px 18px;">
          <div style="background:#0f0224;border-radius:22px;padding:24px;border:1px dashed #322269;">
            <p style="margin:0;font-size:14px;color:#c9c4f7;">We will email you as soon as your IPTV credentials are provisioned and paired with your request.</p>
          </div>
        </td>
      </tr>`;

  return `
    <div style="font-family:'Inter',Arial,sans-serif;color:#f4f0ff;background:#03000b;padding:24px;">
      <div style="max-width:640px;margin:0 auto;border-radius:34px;background:linear-gradient(165deg,#110024,#06000d);border:1px solid #201442;overflow:hidden;box-shadow:0 40px 80px rgba(5,0,20,0.9);">
        <table width="100%" cellpadding="0" cellspacing="0">
          <tr>
            <td style="padding:36px 38px 30px;background:radial-gradient(circle at 20% 20%,rgba(124,58,237,0.45),transparent 55%);border-bottom:1px solid rgba(255,255,255,0.06);">
              <p style="margin:0 0 14px;font-size:11px;letter-spacing:0.55em;text-transform:uppercase;color:#d7c3ff;">${storeName}</p>
              <h1 style="margin:0 0 10px;font-size:30px;font-weight:700;color:#ffffff;">Hi ${firstName}, your IP-TV dashboard is live.</h1>
              <p style="margin:0;font-size:15px;line-height:1.8;color:#d8d2ff;">Your secure portal contains active subscriptions, invoices, and trial credentials. Save the links below for quick access.</p>
            </td>
          </tr>
          <tr>
            <td style="padding:26px 32px 0;">
              <div style="background:#14002e;border-radius:22px;padding:24px;border:1px solid #2b115d;">
                <p style="margin:0 0 12px;font-size:11px;text-transform:uppercase;letter-spacing:0.45em;color:#a98cfa;">Login credentials</p>
                <p style="margin:4px 0;font-size:15px;"><strong>Email:</strong> ${customer.email}</p>
                <p style="margin:4px 0;font-size:15px;"><strong>Password:</strong> ${password}</p>
                <p style="margin:10px 0 0;font-size:13px;color:#c4c0dd;">Keep this password for future logins.</p>
              </div>
            </td>
          </tr>
          <tr style="height:16px;"><td></td></tr>
          ${subscriptionsSection}
          ${trialSection}
          <tr style="height:16px;"><td></td></tr>
          <tr>
            <td style="padding:0 32px 18px;">
              <div style="background:#080017;border-radius:22px;padding:24px;border:1px solid #241649;">
                <p style="margin:0 0 10px;font-size:11px;text-transform:uppercase;letter-spacing:0.45em;color:#b1a0ff;">How to log in later</p>
                <ol style="margin:0;padding-left:18px;color:#d2ccff;font-size:14px;line-height:2;">
                  <li>Visit <a href="${loginUrl}" style="color:#f6c9ff;text-decoration:none;">${loginUrl}</a></li>
                  <li>Enter <strong>${customer.email}</strong> and the password above</li>
                  <li>Open your IP-TV dashboard from the main navigation</li>
                </ol>
              </div>
            </td>
          </tr>
          <tr>
            <td style="padding:16px 32px 32px;">
              <a href="${portalTarget}" style="display:inline-block;padding:14px 30px;border-radius:999px;background:linear-gradient(120deg,#7c3aed,#c084fc);color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;">Sign in to your IP-TV dashboard</a>
            </td>
          </tr>
          <tr>
            <td style="padding:0 32px 34px;border-top:1px solid rgba(255,255,255,0.06);text-align:center;">
              <p style="margin:16px 0 0;font-size:13px;color:#a9a4c7;line-height:1.8;">
                Need help? Reply to this email${storeMeta.whatsapp ? ` or WhatsApp us at <strong>${storeMeta.whatsapp}</strong>` : ""}.
              </p>
              ${storeLink ? `<p style="margin:6px 0;font-size:13px;color:#cbd5ff;">🌐 <a href="${storeLink}" style="color:#f6c9ff;text-decoration:none;">${storeLink}</a></p>` : ""}
              ${storeMeta.whatsapp ? `<p style="margin:6px 0;font-size:13px;color:#cbd5ff;">📱 ${storeMeta.whatsapp}</p>` : ""}
              ${setupGuideLink ? `<p style="margin:6px 0;font-size:13px;color:#cbd5ff;">📘 <a href="${setupGuideLink}" style="color:#f6c9ff;text-decoration:none;">IP-TV setup guide</a></p>` : ""}
            </td>
          </tr>
        </table>
      </div>
    </div>
  `;
};

export async function sendCustomerWelcomeEmail(
  storeId: Types.ObjectId | string,
  params: Omit<WelcomeEmailParams, "storeMeta">,
) {
  try {
    const store = await Store.findById(storeId);
    const mail = buildMailTransport(store);
    if (!mail) {
      console.warn("[sendCustomerWelcomeEmail] Store missing SMTP configuration.");
      return;
    }
    const { transporter, fromAddress, storeName } = mail;
    const html = buildCustomerPortalEmailHtml({
      ...params,
      storeMeta: {
        name: storeName,
        domain: store?.domain,
        whatsapp: store?.whatsapp_support,
        setupGuideUrl: buildSetupGuideUrl(store?.domain, store?.setup_guide_slug),
      },
    });
    await transporter.sendMail({
      from: `${storeName} <${fromAddress}>`,
      to: params.customer.email,
      subject: "Your IP-TV trial credentials & dashboard access",
      html,
    });
  } catch (error) {
    console.error("[sendCustomerWelcomeEmail]", error);
  }
}
