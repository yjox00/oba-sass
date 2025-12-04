import { buildMailTransport, StoreDoc } from "@/lib/email/mailer";

const ensureAbsoluteUrl = (value?: string | null) => {
  if (!value) return "";
  if (/^https?:\/\//i.test(value)) return value;
  return `https://${value.replace(/^\/+/, "")}`;
};

const buildHtml = (params: {
  storeName: string;
  storeDomain?: string;
  whatsapp?: string;
  code: string;
  email: string;
  expiresAt: Date;
}) => {
  const { storeName, storeDomain, whatsapp, code, email, expiresAt } = params;
  const loginDomain = storeDomain ? ensureAbsoluteUrl(storeDomain) : "";
  const expires = expiresAt.toLocaleTimeString("en-US", { hour: "numeric", minute: "2-digit" });

  return `
    <div style="font-family:'Inter',Arial,sans-serif;background:#050010;padding:24px;color:#f5f3ff;">
      <div style="max-width:560px;margin:0 auto;background:linear-gradient(180deg,#1b0638,#080014);border:1px solid rgba(255,255,255,0.08);border-radius:28px;box-shadow:0 35px 95px rgba(4,0,16,0.75);overflow:hidden;">
        <div style="padding:36px 40px 26px;background:radial-gradient(circle at 10% 10%,rgba(131,84,255,0.45),transparent 55%);border-bottom:1px solid rgba(255,255,255,0.08);">
          <p style="margin:0 0 12px;font-size:11px;letter-spacing:0.55em;text-transform:uppercase;color:#d5cafe;">${storeName}</p>
          <h1 style="margin:0 0 10px;font-size:30px;color:#ffffff;">Verify your email to continue.</h1>
          <p style="margin:0;font-size:15px;line-height:1.7;color:#cdc6f5;">Enter the 6-digit code below to unlock your IP-TV trial request for <strong>${email}</strong>.</p>
        </div>
        <div style="padding:32px 40px 20px;text-align:center;">
          <div style="display:inline-block;padding:18px 32px;border-radius:18px;background:#19053b;color:#fff;font-size:38px;letter-spacing:14px;font-weight:700;font-family:'Inter',Arial,sans-serif;">${code}</div>
          <p style="margin:14px 0 0;font-size:14px;color:#bdb5e8;">Code expires today at ${expires}. Don’t share it with anyone.</p>
        </div>
        <div style="padding:0 40px 34px;">
          <p style="margin:0 0 12px;font-size:13px;color:#d0c9fb;line-height:1.7;">
            Didn’t request this? Ignore the message. For help, reply to this email${whatsapp ? ` or WhatsApp us at <strong>${whatsapp}</strong>` : ""}.
          </p>
          ${
            loginDomain
              ? `<p style="margin:0 0 4px;font-size:13px;color:#aa9fe3;text-align:center;"><a href="${loginDomain}" style="color:#f6c8ff;text-decoration:none;">Visit ${loginDomain}</a></p>`
              : ""
          }
          ${
            whatsapp
              ? `<p style="margin:0 0 4px;font-size:13px;color:#aa9fe3;text-align:center;">WhatsApp: ${whatsapp}</p>`
              : ""
          }
        </div>
      </div>
    </div>
  `;
};

type VerificationEmailResult =
  | { ok: true }
  | { ok: false; error: string };

export async function sendTrialVerificationCodeEmail(
  store: StoreDoc,
  params: { email: string; name?: string; code: string; expiresAt: Date },
): Promise<VerificationEmailResult> {
  const mail = buildMailTransport(store);
  if (!mail) {
    return { ok: false, error: "Email delivery is not configured for this store." };
  }

  const { transporter, fromAddress, storeName } = mail;

  const html = buildHtml({
    storeName,
    storeDomain: store?.domain,
    whatsapp: store?.whatsapp_support,
    code: params.code,
    email: params.email,
    expiresAt: params.expiresAt,
  });

  try {
    await transporter.sendMail({
      from: `${storeName} <${fromAddress}>`,
      to: params.email,
      subject: `${storeName} verification code ${params.code}`,
      html,
    });
  } catch (error) {
    console.error("[sendTrialVerificationCodeEmail]", error);
    return { ok: false, error: "Unable to send the verification email. Check SMTP credentials." };
  }

  return { ok: true };
}
