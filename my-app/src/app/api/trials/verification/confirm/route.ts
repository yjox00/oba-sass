import bcrypt from "bcrypt";
import crypto from "crypto";
import { isValidObjectId } from "mongoose";
import { NextRequest, NextResponse } from "next/server";

import { connectDB } from "@/lib/mongodb";
import TrialVerification from "@/models/TrialVerification";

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

  const verificationId = typeof body.verification_id === "string" ? body.verification_id.trim() : "";
  const code = typeof body.code === "string" ? body.code.trim() : "";

  if (!verificationId) return buildError("Missing verification_id");
  if (!code) return buildError("Missing code");
  if (!isValidObjectId(verificationId)) return buildError("Invalid verification_id");

  const verification = await TrialVerification.findById(verificationId);
  if (!verification) return buildError("Verification not found", 404);

  if (verification.used_at) return buildError("Code already used", 409);
  if (verification.expires_at.getTime() < Date.now()) return buildError("Verification expired", 410);

  const ok = await bcrypt.compare(code, verification.code_hash);
  if (!ok) return buildError("Invalid code", 401);

  const token = crypto.randomBytes(32).toString("hex");
  verification.verified_at = new Date();
  verification.ticket_hash = await bcrypt.hash(token, 10);
  await verification.save();

  return withCors(
    NextResponse.json({
      verification_id: verification._id.toString(),
      verification_token: token,
      email: verification.email,
    }),
  );
}
