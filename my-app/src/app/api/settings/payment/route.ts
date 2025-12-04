import { NextRequest, NextResponse } from "next/server";
import { connectDB } from "@/lib/mongodb";
import AppSettings, { DEFAULT_SETTINGS_DOC_ID } from "@/models/AppSettings";

const sanitize = (value?: string | null) => (typeof value === "string" ? value.trim() : "");

async function ensureSettings() {
  await connectDB();
  let doc = await AppSettings.findOne({ _id: DEFAULT_SETTINGS_DOC_ID });
  if (!doc) {
    doc = await AppSettings.create({ _id: DEFAULT_SETTINGS_DOC_ID });
  }
  return doc;
}

export async function GET() {
  const doc = await ensureSettings();
  return NextResponse.json({
    stripe: {
      enabled: doc.payment?.stripe?.enabled ?? false,
      publishable_key: doc.payment?.stripe?.publishable_key ?? "",
      secret_key: doc.payment?.stripe?.secret_key ?? "",
      webhook_secret: doc.payment?.stripe?.webhook_secret ?? "",
    },
    paypal: {
      enabled: doc.payment?.paypal?.enabled ?? false,
      client_id: doc.payment?.paypal?.client_id ?? "",
      client_secret: doc.payment?.paypal?.client_secret ?? "",
    },
    branding: {
      brand_name: sanitize(doc.branding?.brand_name) || "",
      company_address: sanitize(doc.branding?.company_address) || "",
      support_email: sanitize(doc.branding?.support_email) || "",
    },
  });
}

export async function PUT(req: NextRequest) {
  const payload = await req.json();

  const stripeEnabled = Boolean(payload.stripe?.enabled);
  const stripePublishable = sanitize(payload.stripe?.publishable_key);
  const stripeSecret = sanitize(payload.stripe?.secret_key);
  const stripeWebhook = sanitize(payload.stripe?.webhook_secret);

  const paypalEnabled = Boolean(payload.paypal?.enabled);
  const paypalClientId = sanitize(payload.paypal?.client_id);
  const paypalClientSecret = sanitize(payload.paypal?.client_secret);
  const brandName = sanitize(payload.branding?.brand_name) || "";
  const companyAddress = sanitize(payload.branding?.company_address) || "";
  const supportEmail = sanitize(payload.branding?.support_email) || "";

  const doc = await ensureSettings();
  doc.payment = {
    stripe: {
      enabled: stripeEnabled,
      publishable_key: stripePublishable,
      secret_key: stripeSecret,
      webhook_secret: stripeWebhook,
    },
    paypal: {
      enabled: paypalEnabled,
      client_id: paypalClientId,
      client_secret: paypalClientSecret,
    },
  };
  doc.branding = {
    brand_name: brandName,
    company_address: companyAddress,
    support_email: supportEmail,
  };
  await doc.save();

  return NextResponse.json({
    stripe: doc.payment?.stripe,
    paypal: doc.payment?.paypal,
    branding: doc.branding,
  });
}
