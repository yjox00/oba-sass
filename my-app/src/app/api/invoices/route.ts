import { NextRequest, NextResponse } from "next/server";
import { connectDB } from "@/lib/mongodb";
import Invoice, { IInvoice } from "@/models/Invoice";
import Customer from "@/models/Customer";
import Store, { IStore } from "@/models/Store";
import CustomerLoginToken from "@/models/CustomerLoginToken";
import { hashPassword } from "@/lib/utils/hashPassword";
import { randomBytes } from "crypto";
import { getServerSession } from "next-auth";
import { authOptions } from "@/lib/auth/authOptions";
import { Types } from "mongoose";
import { fetchPricingPlanBySlug } from "@/lib/pricing";
import { inferPlanDurationMetadata, resolveCycleLabel } from "@/lib/plans/planMetadata";

const buildError = (message: string, status = 400) =>
  NextResponse.json({ error: message }, { status });

// GET /api/invoices - List invoices for authenticated customer
export async function GET(req: NextRequest) {
  await connectDB();

  const session = await getServerSession(authOptions);
  if (!session?.user?.email) {
    return buildError("Authentication required", 401);
  }

  try {
    const { searchParams } = new URL(req.url);
    const status = searchParams.get("status");

    const query: Record<string, unknown> = {};

    // If not admin, restrict to customer's invoices
    if (session.user.role !== 'admin') {
      const customer = await Customer.findOne({ email: session.user.email }).lean();
      if (!customer) {
        return buildError("Customer not found", 404);
      }
      query.customer = customer._id;
    }

    if (status && ['pending', 'paid', 'failed', 'cancelled'].includes(status)) {
      query.status = status;
    }

    const invoices = await Invoice.find(query)
      .sort({ createdAt: -1 })
      .lean<(IInvoice & { _id: Types.ObjectId; customer: Types.ObjectId })[]>();

    return NextResponse.json({
      invoices: invoices.map((inv) => ({
        ...inv,
        _id: inv._id.toString(),
        customer: inv.customer.toString(),
      })),
    });
  } catch (error) {
    console.error("Error fetching invoices:", error);
    return buildError("Failed to fetch invoices", 500);
  }
}

// POST /api/invoices - Create a new invoice
type CreateInvoicePayload = {
  customer_email: string;
  customer_name: string;
  plan_id: string;
  plan_name: string;
  plan_slug?: string;
  amount: number;
  currency?: string;
  connections?: number;
  verification_id?: string;
  verification_token?: string;
  whatsapp?: string;
  bouquet_id?: string;
  bouquet_name?: string;
  notes?: string;
};

export async function POST(req: NextRequest) {
  await connectDB();

  try {
    const body = (await req.json()) as CreateInvoicePayload;
    const {
      customer_email,
      customer_name,
      plan_id,
      plan_name,
      plan_slug,
      amount,
      currency = 'USD',
      connections = 1, // Number of devices/subscriptions
      verification_id,
      verification_token,
      whatsapp,
      bouquet_id,
      bouquet_name,
      notes,
    } = body;

    if (!customer_email || !customer_name || !plan_id || !plan_name || !amount || !bouquet_id) {
      return buildError("Missing required fields");
    }

    const normalizedPlanSlug = plan_slug && plan_slug.trim() !== "" ? plan_slug : plan_id;
    let planDurationMonths = 1;
    let cycleLabel = "1 Month";
    const requestedConnections = Number(connections);
    const hasRequestedConnections =
      Number.isFinite(requestedConnections) && requestedConnections > 0;
    let normalizedConnections = hasRequestedConnections
      ? Math.floor(requestedConnections)
      : Number.NaN;

    try {
      const planRecord = await fetchPricingPlanBySlug(normalizedPlanSlug);
      if (planRecord) {
        planDurationMonths = planRecord.duration_months ?? planDurationMonths;
        if (!hasRequestedConnections) {
          normalizedConnections = planRecord.connections ?? normalizedConnections;
        }
        cycleLabel = resolveCycleLabel(planDurationMonths, cycleLabel);
      } else {
        const inferred = inferPlanDurationMetadata(
          normalizedPlanSlug,
          plan_name,
        );
        planDurationMonths = inferred.durationMonths;
        cycleLabel = inferred.cycleLabel;
      }
    } catch (planError) {
      console.error("[api/invoices] Failed to fetch plan metadata", planError);
      const inferred = inferPlanDurationMetadata(
        normalizedPlanSlug,
        plan_name,
      );
      planDurationMonths = inferred.durationMonths;
      cycleLabel = inferred.cycleLabel;
      if (!hasRequestedConnections) {
        normalizedConnections = Number.isNaN(normalizedConnections) ? 1 : normalizedConnections;
      }
    }

    if (!Number.isFinite(normalizedConnections) || normalizedConnections < 1) {
      normalizedConnections = 1;
    }
    normalizedConnections = Math.max(
      1,
      Math.min(10, Math.floor(normalizedConnections)),
    );

    // Find default store
    const store = await Store.findOne({ active: true }).lean<IStore & { _id: Types.ObjectId }>();
    if (!store) {
      return buildError("Store configuration not found", 500);
    }

    // Find or create customer
    let customer = await Customer.findOne({ email: customer_email.toLowerCase() });

    if (!customer) {
      const password_hash = await hashPassword(
        Math.random().toString(36).slice(-10) + Math.random().toString(36).slice(-10),
      );

      customer = await Customer.create({
        name: customer_name,
        email: customer_email.toLowerCase(),
        password_hash,
        store_id: store._id,
      });
    } else if (!customer.store_id) {
      customer.store_id = store._id;
      await customer.save();
    }

    // Set due date to 7 days from now
    const dueDate = new Date();
    dueDate.setDate(dueDate.getDate() + 7);

    const invoice = await Invoice.create({
      customer: customer._id,
      customer_email: customer_email.toLowerCase(),
      customer_name,
      plan_id,
      plan_name,
      plan_slug: normalizedPlanSlug,
      plan_duration_months: planDurationMonths,
      cycle_label: cycleLabel,
      amount: Math.round(amount * 100), // Convert to cents for Stripe compatibility
      currency,
      connections: normalizedConnections,
      status: 'pending',
      verification_id,
      verification_token,
      whatsapp: whatsapp || '',
      bouquet_id: bouquet_id || '',
      bouquet_name: bouquet_name || '',
      due_date: dueDate,
      notes: notes || '',
    });

    // Generate auto-login token
    const loginTokenStr = randomBytes(32).toString('hex');
    await CustomerLoginToken.create({
      customer: customer._id,
      token: loginTokenStr,
      expires_at: new Date(Date.now() + 24 * 60 * 60 * 1000), // 24 hours
    });

    return NextResponse.json(
      {
        invoice: {
          ...invoice.toObject(),
          _id: invoice._id.toString(),
          customer: invoice.customer.toString(),
        },
        login_token: loginTokenStr,
      },
      { status: 201 }
    );
  } catch (error) {
    console.error("Error creating invoice:", error);
    return buildError("Failed to create invoice", 500);
  }
}
