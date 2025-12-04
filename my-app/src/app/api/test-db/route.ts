import { connectDB } from "@/lib/mongodb";

export async function GET() {
  try {
    await connectDB();
    return Response.json({ connected: true, message: "MongoDB connection working!" });
  } catch (err) {
    return Response.json({ connected: false, error: String(err) }, { status: 500 });
  }
}
