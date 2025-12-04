import { NextRequest, NextResponse } from "next/server";
import Stripe from "stripe";
import { connectDB } from "@/lib/mongodb";
import Invoice from "@/models/Invoice";
import { fetchPaymentSettings } from "@/lib/appSettings";

export async function POST(req: NextRequest) {
    try {
        const { amount, currency, invoice_id } = await req.json();

        if (!amount || !currency || !invoice_id) {
            return NextResponse.json({ error: "Missing required fields" }, { status: 400 });
        }

        const settings = await fetchPaymentSettings();
        if (!settings.stripe.enabled || !settings.stripe.secret_key) {
            return NextResponse.json({ error: "Stripe is not enabled or configured" }, { status: 400 });
        }

        const stripe = new Stripe(settings.stripe.secret_key, {
            apiVersion: '2024-11-20.acacia',
            typescript: true,
        });

        console.log('[create-payment-intent] Creating payment intent:', {
            amount_received: amount,
            amount_rounded: Math.round(amount),
            currency,
            invoice_id
        });

        const paymentIntent = await stripe.paymentIntents.create({
            amount: Math.round(amount), // Amount is already in cents from invoice
            currency,
            metadata: {
                invoice_id,
            },
            automatic_payment_methods: {
                enabled: true,
            },
        });

        // Update invoice with payment intent ID
        await connectDB();
        await Invoice.findByIdAndUpdate(invoice_id, {
            payment_intent_id: paymentIntent.id,
        });

        return NextResponse.json({ clientSecret: paymentIntent.client_secret });
    } catch (error) {
        console.error("Error creating payment intent:", error);
        return NextResponse.json({ error: "Failed to create payment intent" }, { status: 500 });
    }
}
