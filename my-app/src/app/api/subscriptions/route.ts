import { NextRequest, NextResponse } from "next/server";
import mongoose from "mongoose";
import { connectDB } from "@/lib/mongodb";
import Subscription from "@/models/Subscription";
import Customer from "@/models/Customer";

export async function POST(req: NextRequest) {
  const body = await req.json();
  const action: string = body.action;

  try {
    await connectDB();

    if (action === "create") {
      const { customer_id, store_id, plan, expires_at, iptv_account_id } = body;
      const subscription = await Subscription.create({
        customer_id: new mongoose.Types.ObjectId(customer_id),
        store_id: new mongoose.Types.ObjectId(store_id),
        plan,
        status: "active",
        expires_at,
        iptv_account_id: new mongoose.Types.ObjectId(iptv_account_id),
        created_at: new Date(),
      });

      await Customer.findByIdAndUpdate(customer_id, {
        $addToSet: { subscriptions: subscription._id },
      });

      return NextResponse.json(subscription);
    }

    if (action === "renew") {
      const { subscription_id, new_expiry } = body;
      const subscription = await Subscription.findByIdAndUpdate(
        subscription_id,
        { expires_at: new_expiry, status: "active" },
        { new: true }
      );
      return NextResponse.json(subscription);
    }

    if (action === "cancel") {
      const { subscription_id } = body;
      const subscription = await Subscription.findByIdAndUpdate(
        subscription_id,
        { status: "cancelled" },
        { new: true }
      );
      return NextResponse.json(subscription);
    }

    return NextResponse.json({ error: "Unknown action" }, { status: 400 });
  } catch (error) {
    return NextResponse.json({ error: (error as Error).message }, { status: 500 });
  }
}

export async function GET(req: NextRequest) {
  const customerId = req.nextUrl.searchParams.get("customer_id");
  await connectDB();

  if (customerId) {
    const subs = await Subscription.find({ customer_id: customerId });
    return NextResponse.json(subs);
  }

  const subscriptions = await Subscription.find();
  return NextResponse.json(subscriptions);
}
