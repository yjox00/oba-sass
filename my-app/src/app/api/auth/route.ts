import { NextResponse } from "next/server";

export async function GET() {
  return NextResponse.json({ message: "Auth endpoint. Use /api/auth/[...nextauth] for NextAuth." });
}
