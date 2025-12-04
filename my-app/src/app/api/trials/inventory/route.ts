import { NextRequest, NextResponse } from "next/server";

import { connectDB } from "@/lib/mongodb";
import Trial, { TrialDocument } from "@/models/Trial";
import TrialRequest from "@/models/TrialRequest";
import { DEFAULT_TRIAL_CONTACT, assignTrialDocumentToRequest } from "@/lib/trialAssignment";

type IncomingTrialPayload = {
  link: string;
  duration?: number;
  contact?: string;
  whatsapp?: string;
  assigned_to?: string;
  request_id?: string;
};

const sanitizeWhatsapp = (value = "") => value.replace(/[^0-9+]/g, "");

function extractCredentials(link: string) {
  try {
    const parsed = new URL(link);
    const username = parsed.searchParams.get("username") ?? "";
    const password = parsed.searchParams.get("password") ?? "";
    const whatsapp = parsed.searchParams.get("whatsapp") ?? "";
    return {
      username,
      password,
      whatsapp,
      host: parsed.host || parsed.hostname,
    };
  } catch {
    throw new Error(`Invalid M3U URL: ${link}`);
  }
}

const randomPin = () => Math.floor(100000 + Math.random() * 900000).toString();
const generateTrialId = () =>
  `TRL-${Math.random().toString(36).slice(2, 8).toUpperCase()}`;

function buildTrialPayload(payload: IncomingTrialPayload) {
  if (!payload.link) {
    throw new Error("Missing trial link");
  }

  const { username, password, whatsapp, host } = extractCredentials(payload.link);
  const duration = Math.max(1, Number(payload.duration ?? 24) || 24);

  return {
    trial_id: generateTrialId(),
    link: payload.link.trim(),
    host,
    duration_hours: duration,
    username: username || `trial_${Math.floor(Math.random() * 100000)}`,
    password: password || randomPin(),
    contact: payload.contact || DEFAULT_TRIAL_CONTACT,
    whatsapp: sanitizeWhatsapp(payload.whatsapp || whatsapp),
    assigned_to: payload.assigned_to || "",
    status: "available",
    expires_at: null,
    activated_at: null,
  };
}

export async function GET() {
  await connectDB();
  const now = new Date();
  await Trial.deleteMany({ expires_at: { $ne: null, $lte: now } });

  const trials = await Trial.find().sort({ createdAt: -1 }).lean<TrialDocument[]>();
  const normalized = trials.map((trial) => ({
    ...trial,
    _id: trial._id.toString(),
  }));

  return NextResponse.json(normalized);
}

export async function POST(request: NextRequest) {
  await connectDB();
  const body = await request.json();
  const items: IncomingTrialPayload[] = Array.isArray(body.items)
    ? body.items
    : [body];

  if (!items.length) {
    return NextResponse.json(
      { error: "Provide at least one trial item" },
      { status: 400 }
    );
  }

  const built = items.map((payload) => ({
    requestId: (payload.request_id ?? "").trim(),
    doc: buildTrialPayload(payload),
  }));
  const docs = built.map((entry) => entry.doc);

  try {
    const created = await Trial.insertMany(docs, { ordered: false });

    await Promise.all(
      created.map(async (doc, index) => {
        const requestId = built[index]?.requestId;
        if (!requestId) return;
        const requestDoc = await TrialRequest.findById(requestId);
        if (!requestDoc) return;
        await assignTrialDocumentToRequest(doc, requestDoc);
      }),
    );

    const normalized = created.map((doc) => {
      const plain = doc.toObject();
      return { ...plain, _id: doc._id.toString() };
    });
    return NextResponse.json(normalized, { status: 201 });
  } catch (error) {
    return NextResponse.json(
      { error: (error as Error).message },
      { status: 500 }
    );
  }
}

export async function DELETE(request: NextRequest) {
  await connectDB();
  const { searchParams } = new URL(request.url);
  const scope = searchParams.get("scope");

  if (scope !== "all") {
    return NextResponse.json(
      { error: "Specify scope=all to remove every trial record." },
      { status: 400 }
    );
  }

  const result = await Trial.deleteMany({});
  return NextResponse.json({ deleted: result.deletedCount ?? 0 });
}
