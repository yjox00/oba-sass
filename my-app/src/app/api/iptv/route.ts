import crypto from "crypto";
import { NextRequest, NextResponse } from "next/server";
import { connectDB } from "@/lib/mongodb";
import IPTVAccount from "@/models/IPTVAccount";

const randomCredential = (length = 12) => crypto.randomBytes(length).toString("hex").slice(0, length);

export async function POST(req: NextRequest) {
  const body = await req.json();
  const action: string = body.action;

  try {
    await connectDB();

    if (action === "generate") {
      const { portal_url, expires_at } = body;
      const username = randomCredential(10);
      const password = randomCredential(16);
      const m3u_url = `${portal_url}/playlist/${username}`;
      const account = await IPTVAccount.create({
        username,
        password,
        portal_url,
        m3u_url,
        expires_at,
        active: true,
        created_at: new Date(),
      });
      return NextResponse.json(account);
    }

    if (action === "suspend") {
      const { account_id } = body;
      const account = await IPTVAccount.findByIdAndUpdate(account_id, { active: false }, { new: true });
      return NextResponse.json(account);
    }

    if (action === "regenerate") {
      const { account_id } = body;
      const password = randomCredential(16);
      const account = await IPTVAccount.findByIdAndUpdate(
        account_id,
        { password },
        { new: true }
      );
      return NextResponse.json(account);
    }

    return NextResponse.json({ error: "Unknown action" }, { status: 400 });
  } catch (error) {
    return NextResponse.json({ error: (error as Error).message }, { status: 500 });
  }
}

export async function GET() {
  await connectDB();
  const accounts = await IPTVAccount.find();
  return NextResponse.json(accounts);
}
