import { NextRequest, NextResponse } from "next/server";
import Stripe from "stripe";
import { connectDB } from "@/lib/mongodb";
import Invoice from "@/models/Invoice";
import AppSettings, { DEFAULT_SETTINGS_DOC_ID } from "@/models/AppSettings";
import { fetchPaymentSettings } from "@/lib/appSettings";
import { autoProvisionSubscription } from "@/lib/provisioning/autoProvisionSubscription";

export async function POST(req: NextRequest) {
    const sig = req.headers.get("stripe-signature");

    if (!sig) {
        return NextResponse.json({ error: "No signature" }, { status: 400 });
    }

    try {
        await connectDB();

        const settings = await fetchPaymentSettings();
        if (!settings.stripe.enabled || !settings.stripe.secret_key || !settings.stripe.webhook_secret) {
            return NextResponse.json({ error: "Stripe not configured" }, { status: 400 });
        }

        const stripe = new Stripe(settings.stripe.secret_key, {
            apiVersion: '2024-11-20.acacia',
            typescript: true,
        });

        const body = await req.text();
        const event = stripe.webhooks.constructEvent(body, sig, settings.stripe.webhook_secret);

        // Handle payment_intent.succeeded event
        if (event.type === "payment_intent.succeeded") {
            const paymentIntent = event.data.object as Stripe.PaymentIntent;

            // Find invoice by payment_intent_id
            const invoice = await Invoice.findOne({ payment_intent_id: paymentIntent.id });

            if (!invoice) {
                console.error(`Invoice not found for payment intent: ${paymentIntent.id}`);
                return NextResponse.json({ received: true });
            }

            // Update invoice status
            invoice.status = 'paid';
            invoice.paid_at = new Date();
            await invoice.save();

            // Get app settings for provisioning mode
            const appSettings = await AppSettings.findOne({ _id: DEFAULT_SETTINGS_DOC_ID }).lean();
            const provisioningMode = appSettings?.provisioning?.mode || 'auto';

            invoice.provisioning_mode = provisioningMode;

            // Auto-provision if mode is 'auto'
            if (provisioningMode === 'auto') {
                console.log('[Webhook] Auto-provisioning subscription for invoice:', invoice._id);
                try {
                    await autoProvisionSubscription(invoice);
                    invoice.provisioning_status = 'completed';
                    console.log('[Webhook] Auto-provisioning completed successfully');
                } catch (error) {
                    console.error('[Webhook] Auto-provisioning failed:', error);
                    invoice.provisioning_status = 'failed';
                    invoice.provisioning_error =
                        error instanceof Error ? error.message : "Provisioning failed";
                }
            } else {
                // Manual mode - mark as pending
                console.log('[Webhook] Manual provisioning mode - marking as pending');
                invoice.provisioning_status = 'pending';
            }

            await invoice.save();
        }

        return NextResponse.json({ received: true });
    } catch (error) {
        console.error("Webhook error:", error);
        return NextResponse.json(
            { error: error instanceof Error ? error.message : "Webhook error" },
            { status: 400 },
        );
    }
}
