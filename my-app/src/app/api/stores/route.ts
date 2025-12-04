import crypto from "crypto";
import { NextRequest, NextResponse } from "next/server";
import { connectDB } from "@/lib/mongodb";
import Store from "@/models/Store";
import { generateApiKey } from "@/lib/utils/generateApiKey";

const randomStoreId = () => crypto.randomUUID().replace(/-/g, "").slice(0, 10);

const normalizeDomain = (domain?: string | null) =>
  domain ? domain.replace(/\/+$/, "").toLowerCase() : domain;

const SUPPORTED_LANGUAGES = [
  "english",
  "french",
  "spanish",
  "deutschland",
  "italian",
  "swedish",
  "norway",
] as const;

type SupportedLanguage = (typeof SUPPORTED_LANGUAGES)[number];

const normalizeLanguage = (language?: string | null): SupportedLanguage => {
  const lower = (language || "").toLowerCase();
  return (SUPPORTED_LANGUAGES.find((lang) => lang === lower) ?? "english") as SupportedLanguage;
};

function buildQuery(domain?: string | null, storeId?: string | null, onlyActive = true) {
  const query: Record<string, unknown> = {};
  if (onlyActive) query.active = true;
  if (domain) query.domain = normalizeDomain(domain);
  if (storeId) query.store_id = storeId;
  return query;
}

export async function POST(req: NextRequest) {
  const body = await req.json();
  const domain = normalizeDomain(body.domain);
  const language = normalizeLanguage(body.language);
  if (!domain) return NextResponse.json({ error: "Domain required" }, { status: 400 });

  try {
    await connectDB();
    // Upsert by domain to avoid duplicate errors when the plugin re-registers
    const existing = await Store.findOne({ domain });
    if (existing) {
      const updated = await Store.findByIdAndUpdate(
        existing._id,
        {
          api_key: body.api_key || existing.api_key,
          store_id: existing.store_id || randomStoreId(),
          language,
          active: true,
        },
        { new: true }
      );
      return NextResponse.json(updated);
    }

    const store = await Store.create({
      store_id: randomStoreId(),
      domain,
      api_key: body.api_key || generateApiKey(24),
      language,
      active: true,
      created_at: new Date(),
    });
    return NextResponse.json(store);
  } catch (error) {
    return NextResponse.json({ error: (error as Error).message }, { status: 500 });
  }
}

export async function GET(req: NextRequest) {
  const id = req.nextUrl.searchParams.get("id");
  const domain = normalizeDomain(req.nextUrl.searchParams.get("domain"));
  await connectDB();

  if (id) {
    const store = await Store.findOne({ store_id: id, active: true });
    if (!store) return NextResponse.json({ error: "Not found" }, { status: 404 });
    return NextResponse.json(store);
  }

  const stores = await Store.find(buildQuery(domain, null, true)).lean();
  return NextResponse.json(stores);
}

export async function DELETE(req: NextRequest) {
  const url = req.nextUrl;
  const domain = normalizeDomain(url.searchParams.get("domain"));
  const storeId = url.searchParams.get("store_id");

  if (!domain && !storeId) {
    return NextResponse.json({ error: "domain or store_id required" }, { status: 400 });
  }

  try {
    await connectDB();
    const query = buildQuery(domain, storeId, false);
    const result = await Store.findOneAndDelete(query);
    if (!result) {
      return NextResponse.json({ deleted: false, message: "Store not found" }, { status: 404 });
    }
    return NextResponse.json({ deleted: true });
  } catch (error) {
    return NextResponse.json({ error: (error as Error).message }, { status: 500 });
  }
}
