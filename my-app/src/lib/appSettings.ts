import AppSettings, { DEFAULT_SETTINGS_DOC_ID } from "@/models/AppSettings";
import { connectDB } from "@/lib/mongodb";

const FALLBACK_BRAND = process.env.NEXT_PUBLIC_BRAND_NAME || "SassAI Control";
const FALLBACK_ADDRESS =
  process.env.NEXT_PUBLIC_COMPANY_ADDRESS ||
  "SassAI Control\n92 Adelaide St. E Suite 200\nToronto, Ontario";
const FALLBACK_SUPPORT = process.env.NEXT_PUBLIC_SUPPORT_EMAIL || "support@sassai.tv";

export async function fetchPaymentSettings() {
  await connectDB();
  let doc = await AppSettings.findOne({ _id: DEFAULT_SETTINGS_DOC_ID }).lean();
  if (!doc) {
    doc = await AppSettings.create({ _id: DEFAULT_SETTINGS_DOC_ID });
    doc = doc.toObject();
  }

  const stripeConfig = doc.payment?.stripe ?? {};
  const paypalConfig = doc.payment?.paypal ?? {};

  const envPublishable =
    process.env.NEXT_PUBLIC_STRIPE_PUBLISHABLE_KEY ||
    process.env.STRIPE_PUBLISHABLE_KEY ||
    "";
  const envSecret =
    process.env.STRIPE_SECRET_KEY || process.env.STRIPE_API_KEY || "";
  const envWebhook = process.env.STRIPE_WEBHOOK_SECRET || "";

  const publishableKey = stripeConfig.publishable_key || envPublishable;
  const secretKey = stripeConfig.secret_key || envSecret;
  const webhookSecret = stripeConfig.webhook_secret || envWebhook;

  const stripeEnabled =
    typeof stripeConfig.enabled === "boolean"
      ? stripeConfig.enabled
      : Boolean(secretKey && publishableKey);

  return {
    stripe: {
      enabled: stripeEnabled,
      publishable_key: publishableKey,
      secret_key: secretKey,
      webhook_secret: webhookSecret,
    },
    paypal: {
      enabled: Boolean(paypalConfig.enabled),
      client_id: paypalConfig.client_id ?? "",
      client_secret: paypalConfig.client_secret ?? "",
    },
    branding: {
      brand_name: sanitizeBrand(doc.branding?.brand_name, FALLBACK_BRAND),
      company_address: sanitizeBrand(doc.branding?.company_address, FALLBACK_ADDRESS),
      support_email: sanitizeBrand(doc.branding?.support_email, FALLBACK_SUPPORT),
    },
  };
}

export async function fetchBrandingSettings() {
  await connectDB();
  let doc = await AppSettings.findOne({ _id: DEFAULT_SETTINGS_DOC_ID }).lean();
  if (!doc) {
    doc = await AppSettings.create({ _id: DEFAULT_SETTINGS_DOC_ID });
    doc = doc.toObject();
  }
  return {
    brand_name: sanitizeBrand(doc.branding?.brand_name, FALLBACK_BRAND),
    company_address: sanitizeBrand(doc.branding?.company_address, FALLBACK_ADDRESS),
    support_email: sanitizeBrand(doc.branding?.support_email, FALLBACK_SUPPORT),
  };
}

function sanitizeBrand(value?: string, fallback?: string) {
  const trimmed = (value || "").trim();
  if (trimmed) return trimmed;
  return (fallback || "").trim();
}
