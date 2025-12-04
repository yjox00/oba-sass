import mongoose from "mongoose";
import { NextRequest, NextResponse } from "next/server";
import { connectDB } from "@/lib/mongodb";
import Ticket from "@/models/Ticket";

export async function POST(req: NextRequest) {
  const body = await req.json();
  const { customer_id, message, sender = "user" } = body;

  try {
    await connectDB();
    const ticket = await Ticket.create({
      customer_id: new mongoose.Types.ObjectId(customer_id),
      messages: [{ message, sender, timestamp: new Date() }],
      created_at: new Date(),
    });
    return NextResponse.json(ticket);
  } catch (error) {
    return NextResponse.json({ error: (error as Error).message }, { status: 500 });
  }
}

export async function PUT(req: NextRequest) {
  const body = await req.json();
  const { ticket_id, message, sender = "user" } = body;

  try {
    await connectDB();
    const ticket = await Ticket.findByIdAndUpdate(
      ticket_id,
      { $push: { messages: { message, sender, timestamp: new Date() } } },
      { new: true }
    );
    return NextResponse.json(ticket);
  } catch (error) {
    return NextResponse.json({ error: (error as Error).message }, { status: 500 });
  }
}

export async function GET(req: NextRequest) {
  const customerId = req.nextUrl.searchParams.get("customer_id");
  await connectDB();

  const query = customerId ? { customer_id: customerId } : {};
  const tickets = await Ticket.find(query);
  return NextResponse.json(tickets);
}
