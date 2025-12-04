import bcrypt from "bcrypt";
import { Types } from "mongoose";
import { NextRequest, NextResponse } from "next/server";

import { connectDB } from "@/lib/mongodb";
import TrialRequest, { type ITrialRequest } from "@/models/TrialRequest";
import Store from "@/models/Store";
import TrialVerification from "@/models/TrialVerification";
import { autoAssignTrialForRequest } from "@/lib/trialAssignment";
import { ensureCustomerRecord, issueCustomerLoginToken } from "@/lib/customerAccounts";

type IncomingTrialRequest = {
  store_id?: string;
  name?: string;
  email?: string;
  plan_requested?: string;
  whatsapp?: string;
  device?: string;
  notes?: string;
  site_url?: string;
  order_id?: string;
  ip_address?: string;
  locale?: string;
  user_agent?: string;
  store_domain?: string;
  verification_id?: string;
  verification_token?: string;
};

const buildError = (message: string, status = 400) => NextResponse.json({ error: message }, { status });

export async function POST(req: NextRequest) {
  await connectDB();

  const body = (await req.json()) as IncomingTrialRequest;
  const storeIdentifier = (body.store_id ?? "").trim();
  const name = (body.name ?? "").trim();
  const email = (body.email ?? "").trim();

  if (!storeIdentifier) {
    return buildError("Missing store_id");
  }
  if (!name || !email) {
    return buildError("Missing name or email");
  }

  const store = await Store.findOne({ store_id: storeIdentifier }).lean();
  if (!store) {
    return buildError("Unknown store", 404);
  }

  const verificationId = (body.verification_id ?? "").trim();
  const verificationToken = (body.verification_token ?? "").trim();
  const normalizedEmail = email.toLowerCase();

  if (!verificationId || !verificationToken) {
    return buildError("Verification is required", 422);
  }
  if (!Types.ObjectId.isValid(verificationId)) {
    return buildError("Invalid verification reference");
  }

  const verification = await TrialVerification.findById(verificationId);
  if (!verification) {
    return buildError("Verification not found", 404);
  }
  if (verification.store_id !== store.store_id) {
    return buildError("Verification does not match this store", 403);
  }
  if (verification.email !== normalizedEmail) {
    return buildError("Verification email mismatch", 403);
  }
  if (!verification.verified_at) {
    return buildError("Verification code not confirmed", 422);
  }
  if (verification.used_at) {
    return buildError("Verification already used", 409);
  }
  if (verification.expires_at.getTime() < Date.now()) {
    return buildError("Verification expired", 410);
  }
  const tokenOk = verification.ticket_hash
    ? await bcrypt.compare(verificationToken, verification.ticket_hash)
    : false;
  if (!tokenOk) {
    return buildError("Invalid verification token", 401);
  }

  const forwardedIp = req.headers.get("x-forwarded-for") ?? "";
  const derivedIp = forwardedIp.split(",")[0]?.trim() ?? "";

  const payload = {
    store: store._id,
    store_id: store.store_id,
    store_domain: store.domain,
    name,
    email,
    plan_requested: (body.plan_requested ?? "trial").toString(),
    whatsapp: body.whatsapp ?? "",
    device: body.device ?? "",
    notes: body.notes ?? "",
    ip_address: body.ip_address ?? derivedIp,
    site_url: body.site_url ?? "",
    order_id: body.order_id ?? "",
    locale: body.locale ?? "",
    user_agent: body.user_agent ?? "",
  };

  const doc = await TrialRequest.create(payload);
  const assignment = await autoAssignTrialForRequest(doc);
  const responseRequest = assignment ? assignment.request : doc;
  const object = responseRequest.toObject();

  verification.used_at = new Date();
  await verification.save();

  const { customer } = await ensureCustomerRecord({ name, email, storeId: store._id });
  const loginToken = await issueCustomerLoginToken(customer);
  const baseUrl = process.env.NEXT_PUBLIC_APP_URL || process.env.NEXTAUTH_URL || req.nextUrl.origin;
  const clientAreaUrl = new URL("/client-area", baseUrl);
  clientAreaUrl.searchParams.set("token", loginToken);

  return NextResponse.json(
    {
      ...object,
      _id: responseRequest._id.toString(),
      client_area_url: clientAreaUrl.toString(),
      assignment: assignment
        ? {
          trial_id: assignment.trial.trial_id,
          trial_inventory_id: assignment.trial._id.toString(),
          expires_at: assignment.trial.expires_at,
        }
        : null,
    },
    { status: 201 },
  );
}

export async function GET(req: NextRequest) {
  await connectDB();
  const { searchParams } = new URL(req.url);
  const storeFilter = searchParams.get("store_id") ?? undefined;
  const query: Record<string, unknown> = { status: "pending" };
  if (storeFilter) {
    query.store_id = storeFilter;
  }
  const requests = await TrialRequest.find(query)
    .sort({ createdAt: -1 })
    .lean<(ITrialRequest & { _id: Types.ObjectId })[]>();

  return NextResponse.json(
    requests.map(({ _id, ...rest }) => ({
      ...rest,
      _id: _id.toString(),
    }))
  );
}
