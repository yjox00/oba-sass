import { NextRequest, NextResponse } from "next/server";

import { connectDB } from "@/lib/mongodb";
import Trial, { TrialStatus } from "@/models/Trial";
import TrialRequest from "@/models/TrialRequest";
import { assignTrialDocumentToRequest, DEFAULT_TRIAL_CONTACT } from "@/lib/trialAssignment";

const STATUS_VALUES: TrialStatus[] = ["available", "active", "expired"];

async function findTrial(trialId: string) {
  const isObjectId = /^[0-9a-fA-F]{24}$/.test(trialId);
  if (isObjectId) {
    const doc = await Trial.findById(trialId);
    if (doc) return doc;
  }
  return Trial.findOne({ trial_id: trialId });
}

export async function PATCH(
  request: NextRequest,
  context: { params: Promise<{ trialId: string }> }
) {
  await connectDB();
  const { trialId } = await context.params;
  const payload = await request.json();
  const updates: Record<string, unknown> = {};
  let targetStatus: TrialStatus | undefined;

  if (payload.status) {
    if (!STATUS_VALUES.includes(payload.status)) {
      return NextResponse.json(
        { error: "Invalid status value" },
        { status: 400 },
      );
    }
    targetStatus = payload.status;
  }

  if (typeof payload.contact === "string") {
    updates.contact = payload.contact;
  }

  if (typeof payload.whatsapp === "string") {
    updates.whatsapp = payload.whatsapp.replace(/[^0-9+]/g, "");
  }

  const requestId = typeof payload.request_id === "string" ? payload.request_id.trim() : "";
  let linkedRequest: Awaited<ReturnType<typeof TrialRequest.findById>> | null = null;
  if (requestId) {
    linkedRequest = await TrialRequest.findById(requestId);
    if (!linkedRequest) {
      return NextResponse.json({ error: "Request not found" }, { status: 404 });
    }
    if (linkedRequest.status !== "pending") {
      return NextResponse.json({ error: "Request already handled" }, { status: 409 });
    }
  }

  if (linkedRequest && targetStatus && targetStatus !== "active") {
    return NextResponse.json(
      { error: "Linked request assignments must set status to active." },
      { status: 400 },
    );
  }

  if (!Object.keys(updates).length && !targetStatus && !requestId) {
    return NextResponse.json(
      { error: "No valid fields provided." },
      { status: 400 },
    );
  }

  const doc = await findTrial(trialId);
  if (!doc) {
    return NextResponse.json({ error: "Trial not found" }, { status: 404 });
  }

  if (linkedRequest) {
    const assignment = await assignTrialDocumentToRequest(doc, linkedRequest);
    if (!assignment) {
      return NextResponse.json({ error: "Trial is not available" }, { status: 409 });
    }
    targetStatus = undefined;
  }

  if (targetStatus) {
    updates.status = targetStatus;
  }

  const needsSave = Object.keys(updates).length > 0;
  if (targetStatus === "active") {
    const now = new Date();
    doc.activated_at = now;
    doc.expires_at = new Date(now.getTime() + doc.duration_hours * 60 * 60 * 1000);
  }
  if (targetStatus === "available") {
    doc.activated_at = null;
    doc.expires_at = null;
    doc.assigned_to = "";
    doc.contact = DEFAULT_TRIAL_CONTACT;
  }
  if (targetStatus === "expired") {
    doc.expires_at = doc.expires_at ?? new Date();
  }

  if (Object.keys(updates).length) {
    Object.assign(doc, updates);
  }

  if (needsSave) {
    await doc.save();
  }

  return NextResponse.json(doc);
}

export async function DELETE(
  _request: NextRequest,
  context: { params: Promise<{ trialId: string }> }
) {
  await connectDB();
  const { trialId } = await context.params;
  const doc = await findTrial(trialId);
  if (!doc) {
    return NextResponse.json({ error: "Trial not found" }, { status: 404 });
  }

  await doc.deleteOne();
  return NextResponse.json({ deleted: true });
}
