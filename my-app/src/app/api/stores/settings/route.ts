import { NextRequest, NextResponse } from "next/server";
import { connectDB } from "@/lib/mongodb";
import Store from "@/models/Store";

const sanitize = (value?: string | null) => (typeof value === "string" ? value.trim() : "");
const parseChatIds = (value?: string | null) => {
  if (typeof value !== "string") return [];
  return value
    .split(/[\s,]+/)
    .map((entry) => entry.trim())
    .filter(Boolean);
};
const normalizeBoolean = (value: unknown) => {
  if (typeof value === "string") {
    const lower = value.toLowerCase();
    return lower === "true" || lower === "1" || lower === "yes" || lower === "enabled";
  }
  return Boolean(value);
};

export async function GET(req: NextRequest) {
  const storeId = req.nextUrl.searchParams.get("store_id");
  if (!storeId) {
    return NextResponse.json({ error: "store_id is required" }, { status: 400 });
  }

  await connectDB();
  const store = await Store.findOne({ store_id: storeId });
  if (!store) {
    return NextResponse.json({ error: "Store not found" }, { status: 404 });
  }

  return NextResponse.json({
    store_id: store.store_id,
    storeName: store.store_name ?? "",
    smtpHost: store.smtp?.host ?? "",
    smtpPort: store.smtp?.port ?? 587,
    smtpSecure: store.smtp?.secure ?? false,
    smtpUsername: store.smtp?.username ?? "",
    smtpPassword: store.smtp?.password ?? "",
    adminEmail: store.notification_email ?? "",
    whatsappSupport: store.whatsapp_support ?? "",
    setupGuideSlug: store.setup_guide_slug ?? "",
    telegramEnabled: store.telegram?.enabled ?? false,
    telegramBotToken: store.telegram?.bot_token ?? "",
    telegramChatIds: (store.telegram?.chat_ids ?? []).join(","),
  });
}

export async function PUT(req: NextRequest) {
  const body = await req.json();
  const storeId = sanitize(body.store_id);
  if (!storeId) {
    return NextResponse.json({ error: "store_id is required" }, { status: 400 });
  }

  const smtpHost = sanitize(body.smtpHost);
  const smtpUsername = sanitize(body.smtpUsername);
  const smtpPassword = sanitize(body.smtpPassword);
  const adminEmail = sanitize(body.adminEmail);
  const storeName = sanitize(body.storeName);
  const whatsappSupport = sanitize(body.whatsappSupport);
  const setupGuideSlug = sanitize(body.setupGuideSlug);
  const smtpPort = Number(body.smtpPort) || 0;
  const smtpSecure = normalizeBoolean(body.smtpSecure);
  const telegramEnabled = normalizeBoolean(body.telegramEnabled);
  const telegramBotToken = sanitize(body.telegramBotToken);
  const telegramChatIds = parseChatIds(body.telegramChatIds);

  if (!smtpHost || !smtpUsername || !smtpPassword) {
    return NextResponse.json(
      { error: "SMTP host, username, and password are required" },
      { status: 400 },
    );
  }

  if (!adminEmail) {
    return NextResponse.json({ error: "Admin email is required" }, { status: 400 });
  }
  await connectDB();
  const updatePayload = {
    "smtp.host": smtpHost,
    "smtp.port": smtpPort || 587,
    "smtp.secure": smtpSecure,
    "smtp.username": smtpUsername,
    "smtp.password": smtpPassword,
    notification_email: adminEmail,
    "telegram.enabled": telegramEnabled && Boolean(telegramBotToken) && telegramChatIds.length > 0,
    "telegram.bot_token": telegramBotToken,
    "telegram.chat_ids": telegramChatIds,
  };

  const updated = await Store.findOneAndUpdate(
    { store_id: storeId },
    {
      $set: {
        ...updatePayload,
        store_name: storeName,
        whatsapp_support: whatsappSupport,
        setup_guide_slug: setupGuideSlug,
      },
    },
    {
      new: true,
      runValidators: false,
    },
  );

  if (!updated) {
    return NextResponse.json({ error: "Store not found" }, { status: 404 });
  }

  return NextResponse.json({
    store_id: updated.store_id,
    storeName: updated.store_name ?? "",
    smtpHost: updated.smtp?.host ?? "",
    smtpPort: updated.smtp?.port ?? 587,
    smtpSecure: updated.smtp?.secure ?? false,
    smtpUsername: updated.smtp?.username ?? "",
    smtpPassword: updated.smtp?.password ?? "",
    adminEmail: updated.notification_email ?? "",
    whatsappSupport: updated.whatsapp_support ?? "",
    setupGuideSlug: updated.setup_guide_slug ?? "",
    telegramEnabled: updated.telegram?.enabled ?? false,
    telegramBotToken: updated.telegram?.bot_token ?? "",
    telegramChatIds: (updated.telegram?.chat_ids ?? []).join(","),
  });
}
