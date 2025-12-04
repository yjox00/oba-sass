import { Types } from "mongoose";
import { NextRequest, NextResponse } from "next/server";
import { getServerSession } from "next-auth";

import { authOptions } from "@/lib/auth/authOptions";
import { connectDB } from "@/lib/mongodb";
import { fetchBrandingSettings } from "@/lib/appSettings";
import Invoice from "@/models/Invoice";
import Subscription from "@/models/Subscription";
import CustomerLoginToken from "@/models/CustomerLoginToken";
import { generateInvoicePdfBuffer, shortId } from "@/lib/pdf/invoicePdf";

export const runtime = "nodejs";

type RouteContext = {
  params: Promise<{ id: string }>;
};

export async function GET(req: NextRequest, ctx: RouteContext) {
  try {
    const { id } = await ctx.params;
    if (!Types.ObjectId.isValid(id)) {
      return NextResponse.json({ error: "Invalid invoice" }, { status: 400 });
    }

    const searchParams = req.nextUrl.searchParams;
    const loginToken =
      (searchParams.get("token") ||
        req.headers.get("x-login-token") ||
        "")?.toString().trim() || "";

    let session = null;
    try {
      session = await getServerSession(authOptions);
    } catch (sessionError) {
      console.error("[api/invoices/[id]/pdf] session", sessionError);
    }

    await connectDB();
    const loginTokenDoc = loginToken
      ? await CustomerLoginToken.findOne({
          token: loginToken,
          expires_at: { $gt: new Date() },
        }).lean()
      : null;

    if (!session?.user?.email && !loginTokenDoc) {
      return NextResponse.json({ error: "Authentication required" }, { status: 401 });
    }

    const invoice = await Invoice.findById(id).lean();
    if (!invoice) {
      return NextResponse.json({ error: "Invoice not found" }, { status: 404 });
    }

    const tokenMatches =
      loginTokenDoc && invoice.customer?.toString() === loginTokenDoc.customer?.toString();
    const isAdmin = session?.user?.role === "admin";
    const ownsInvoice = session?.user?.email && session.user.email === invoice.customer_email;

    if (!isAdmin && !ownsInvoice && !tokenMatches) {
      return NextResponse.json({ error: "Forbidden" }, { status: 403 });
    }

    const subscription = await Subscription.findOne({ invoice: invoice._id }).lean();
    const branding = await fetchBrandingSettings();
    const pdfBuffer = await generateInvoicePdfBuffer(invoice, subscription, branding);

    return new NextResponse(pdfBuffer, {
      status: 200,
      headers: {
        "Content-Type": "application/pdf",
        "Content-Disposition": `attachment; filename=invoice-${shortId(invoice._id.toString())}.pdf`,
        "Content-Length": pdfBuffer.length.toString(),
      },
    });
  } catch (error) {
    console.error("[api/invoices/[id]/pdf] failed", error);
    return NextResponse.json({ error: "Failed to generate invoice PDF" }, { status: 500 });
  }
}
