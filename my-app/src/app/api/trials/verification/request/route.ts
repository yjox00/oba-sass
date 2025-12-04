import bcrypt from "bcrypt";
import { NextRequest, NextResponse } from "next/server";

import { connectDB } from "@/lib/mongodb";
import Store from "@/models/Store";
import TrialVerification from "@/models/TrialVerification";
import { sendTrialVerificationCodeEmail } from "@/lib/trialVerificationEmail";

const CODE_TTL_MS = 10 * 60 * 1000;

const corsHeaders = {
  "Access-Control-Allow-Origin": process.env.SASSAI_WORDPRESS_ORIGIN || "*",
  "Access-Control-Allow-Methods": "POST,OPTIONS",
  "Access-Control-Allow-Headers": "Content-Type",
};

const withCors = (response: NextResponse) => {
  Object.entries(corsHeaders).forEach(([key, value]) => {
    if (value) response.headers.set(key, value);
  });
  return response;
};

const buildError = (message: string, status = 400) => withCors(NextResponse.json({ error: message }, { status }));

const normalizeEmail = (value: string) => value.trim().toLowerCase();

const generateCode = () => Math.floor(100000 + Math.random() * 900000).toString();

export async function OPTIONS() {
  return new NextResponse(null, { status: 204, headers: corsHeaders });
}

export async function POST(req: NextRequest) {
  await connectDB();

  let body: Record<string, unknown>;
  try {
    body = (await req.json()) as Record<string, unknown>;
  } catch {
    body = {};
  }

  const storeId = typeof body.store_id === "string" ? body.store_id.trim() : "";
  const emailRaw = typeof body.email === "string" ? body.email.trim() : "";

  if (!storeId) return buildError("Missing store_id");
  if (!emailRaw) return buildError("Missing email");

  const store = await Store.findOne({ store_id: storeId }).lean();
  if (!store) return buildError("Unknown store", 404);

  const emailNormalized = normalizeEmail(emailRaw);

  await TrialVerification.deleteMany({
    store_id: store.store_id,
    email: emailNormalized,
    verified_at: null,
  });

  const code = generateCode();
  const expiresAt = new Date(Date.now() + CODE_TTL_MS);

  const verification = await TrialVerification.create({
    store: store._id,
    store_id: store.store_id,
    email: emailNormalized,
    email_display: emailRaw,
    code_hash: await bcrypt.hash(code, 10),
    expires_at: expiresAt,
  });

  const emailResult = await sendTrialVerificationCodeEmail(store, {
    email: emailRaw,
    name: typeof body.name === "string" ? body.name : undefined,
    code,
    expiresAt,
  });
  if (!emailResult.ok) {
    await TrialVerification.findByIdAndDelete(verification._id);
    return buildError(emailResult.error || "Unable to send verification email", 500);
  }

  return withCors(
    NextResponse.json({
      verification_id: verification._id.toString(),
      expires_at: expiresAt.toISOString(),
    }),
  );
}
