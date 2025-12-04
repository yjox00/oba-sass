import { NextRequest, NextResponse } from "next/server";
import { connectDB } from "@/lib/mongodb";
import Invoice, { IInvoice } from "@/models/Invoice";
import { getServerSession } from "next-auth";
import { authOptions } from "@/lib/auth/authOptions";
import { Types } from "mongoose";

const buildError = (message: string, status = 400) =>
    NextResponse.json({ error: message }, { status });

type RouteContext = {
    params: { id: string };
};

// GET /api/invoices/[id] - Get specific invoice
export async function GET(_req: NextRequest, context: RouteContext) {
    await connectDB();

    const session = await getServerSession(authOptions);
    if (!session?.user?.email) {
        return buildError("Authentication required", 401);
    }

    try {
        const { id } = context.params;
        const invoice = await Invoice.findById(id).lean<IInvoice & { _id: Types.ObjectId }>();

        if (!invoice) {
            return buildError("Invoice not found", 404);
        }

        // Verify the invoice belongs to the authenticated user
        if (invoice.customer_email !== session.user.email) {
            return buildError("Unauthorized", 403);
        }

        return NextResponse.json({
            invoice: {
                ...invoice,
                _id: invoice._id.toString(),
                customer: invoice.customer.toString(),
            },
        });
    } catch (error) {
        console.error("Error fetching invoice:", error);
        return buildError("Failed to fetch invoice", 500);
    }
}

// PATCH /api/invoices/[id] - Update invoice status
export async function PATCH(req: NextRequest, context: RouteContext) {
    await connectDB();

    const session = await getServerSession(authOptions);
    if (!session?.user?.email) {
        return buildError("Authentication required", 401);
    }

    try {
        const { id } = context.params;
        const body = await req.json();
        const { status, payment_method, payment_intent_id, payment_session_id } = body;

        const invoice = await Invoice.findById(id);
        if (!invoice) {
            return buildError("Invoice not found", 404);
        }

        // Verify the invoice belongs to the authenticated user
        if (invoice.customer_email !== session.user.email) {
            return buildError("Unauthorized", 403);
        }

        // Update fields
        if (status && ['pending', 'paid', 'failed', 'cancelled'].includes(status)) {
            invoice.status = status;
            if (status === 'paid' && !invoice.paid_at) {
                invoice.paid_at = new Date();
            }
        }

        if (payment_method) invoice.payment_method = payment_method;
        if (payment_intent_id) invoice.payment_intent_id = payment_intent_id;
        if (payment_session_id) invoice.payment_session_id = payment_session_id;

        await invoice.save();

        return NextResponse.json({
            invoice: {
                ...invoice.toObject(),
                _id: invoice._id.toString(),
                customer: invoice.customer.toString(),
            },
        });
    } catch (error) {
        console.error("Error updating invoice:", error);
        return buildError("Failed to update invoice", 500);
    }
}
