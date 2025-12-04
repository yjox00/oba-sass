import { NextResponse } from "next/server";

import { connectDB } from "@/lib/mongodb";
import TrialRequest from "@/models/TrialRequest";
import { assignTrialById } from "@/lib/trialAssignment";

export async function POST(request: Request) {
  await connectDB();
  const { request_id: requestId, trial_id: trialId } = (await request.json()) as {
    request_id?: string;
    trial_id?: string;
  };

  if (!requestId) {
    return NextResponse.json({ error: "request_id is required" }, { status: 400 });
  }

  const trialRequest = await TrialRequest.findById(requestId);
  if (!trialRequest) {
    return NextResponse.json({ error: "Request not found" }, { status: 404 });
  }
  if (trialRequest.status !== "pending") {
    return NextResponse.json({ error: "Request already handled" }, { status: 409 });
  }

  const assignment = await assignTrialById(trialRequest, trialId);
  if (!assignment) {
    return NextResponse.json({ error: "No available trials" }, { status: 409 });
  }

  const { trial, request: assignedRequest } = assignment;
  return NextResponse.json({
    trial: { ...trial.toObject(), _id: trial._id.toString() },
    request: { ...assignedRequest.toObject(), _id: assignedRequest._id.toString() },
  });
}
