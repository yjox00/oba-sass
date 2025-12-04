import { NextResponse } from "next/server";

import { connectDB } from "@/lib/mongodb";
import TrialRequest from "@/models/TrialRequest";

type Params = {
  requestId: string;
};

export async function DELETE(_req: Request, { params }: { params: Promise<Params> }) {
  await connectDB();
  const { requestId } = await params;
  if (!requestId) {
    return NextResponse.json({ error: "Missing request id" }, { status: 400 });
  }

  const requestDoc = await TrialRequest.findById(requestId);
  if (!requestDoc) {
    return NextResponse.json({ error: "Request not found" }, { status: 404 });
  }

  requestDoc.status = "archived";
  await requestDoc.save();

  return NextResponse.json({ success: true });
}
