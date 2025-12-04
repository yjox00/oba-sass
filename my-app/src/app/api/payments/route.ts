import mongoose from "mongoose";
import { NextRequest, NextResponse } from "next/server";
import { connectDB } from "@/lib/mongodb";
import Payment from "@/models/Payment";

export async function POST(req: NextRequest) {
  const body = await req.json();
  const action: string = body.action;

  try {
    await connectDB();

    if (action === "create-session") {
      const { customer_id, store_id, amount, method } = body;
      const sessionId = `chk_${Date.now()}`;
      await Payment.create({
        customer_id: new mongoose.Types.ObjectId(customer_id),
        store_id: new mongoose.Types.ObjectId(store_id),
        method,
        status: "pending",
        amount,
        webhook_payload: null,
        created_at: new Date(),
      });
      return NextResponse.json({ sessionId });
    }

    if (action === "process-webhook") {
      const { payment_id, payload } = body;
      const payment = await Payment.findByIdAndUpdate(
        payment_id,
        { status: payload?.status ?? "completed", webhook_payload: payload },
        { new: true }
      );
      return NextResponse.json(payment);
    }

    return NextResponse.json({ error: "Unknown action" }, { status: 400 });
  } catch (error) {
    return NextResponse.json({ error: (error as Error).message }, { status: 500 });
  }
}

export async function GET(req: NextRequest) {
  const storeId = req.nextUrl.searchParams.get("store_id");
  await connectDB();

  const query = storeId ? { store_id: storeId } : {};
  const payments = await Payment.find(query);
  return NextResponse.json(payments);
}
