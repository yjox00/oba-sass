import { NextRequest, NextResponse } from "next/server";
import mongoose from "mongoose";
import { connectDB } from "@/lib/mongodb";
import Customer from "@/models/Customer";
import { hashPassword } from "@/lib/utils/hashPassword";
import { verifyPassword } from "@/lib/utils/verifyPassword";
import { createJwt } from "@/lib/utils/createJwt";

export async function POST(req: NextRequest) {
  const body = await req.json();
  const action: string = body.action;

  try {
    await connectDB();

    if (action === "register") {
      const { name, email, password, store_id } = body;
      const hashed = await hashPassword(password);
      const customer = await Customer.create({
        name,
        email,
        password_hash: hashed,
        store_id: new mongoose.Types.ObjectId(store_id),
        subscriptions: [],
        created_at: new Date(),
      });
      return NextResponse.json({ id: customer._id, email: customer.email });
    }

    if (action === "login") {
      const { email, password } = body;
      const user = await Customer.findOne({ email });
      if (!user) return NextResponse.json({ error: "Invalid credentials" }, { status: 401 });

      const ok = await verifyPassword(password, user.password_hash);
      if (!ok) return NextResponse.json({ error: "Invalid credentials" }, { status: 401 });

      const token = createJwt({
        sub: user._id.toString(),
        role: "user",
        store_id: user.store_id?.toString(),
      });

      return NextResponse.json({ token, user: { id: user._id, email: user.email, name: user.name } });
    }

    return NextResponse.json({ error: "Unknown action" }, { status: 400 });
  } catch (error) {
    return NextResponse.json({ error: (error as Error).message }, { status: 500 });
  }
}

export async function GET(req: NextRequest) {
  const id = req.nextUrl.searchParams.get("id");
  if (!id) return NextResponse.json({ error: "Missing id" }, { status: 400 });

  try {
    await connectDB();
    const customer = await Customer.findById(id);
    if (!customer) return NextResponse.json({ error: "Not found" }, { status: 404 });
    return NextResponse.json(customer);
  } catch (error) {
    return NextResponse.json({ error: (error as Error).message }, { status: 500 });
  }
}

export async function PUT(req: NextRequest) {
  const body = await req.json();
  const { id, ...updates } = body;
  if (!id) return NextResponse.json({ error: "Missing id" }, { status: 400 });

  try {
    await connectDB();
    if (updates.password) {
      updates.password_hash = await hashPassword(updates.password);
      delete updates.password;
    }
    const customer = await Customer.findByIdAndUpdate(id, updates, { new: true });
    return NextResponse.json(customer);
  } catch (error) {
    return NextResponse.json({ error: (error as Error).message }, { status: 500 });
  }
}
