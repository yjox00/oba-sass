import { NextRequest, NextResponse } from "next/server";

export async function GET(req: NextRequest) {
  const sessionId = req.nextUrl.searchParams.get("sessionId");
  const customer = req.nextUrl.searchParams.get("customer") ?? "valued customer";

  return NextResponse.json({
    message: "Thank you for your purchase!",
    customer,
    sessionId,
    nextSteps: "Your IPTV credentials will be provisioned shortly.",
  });
}
