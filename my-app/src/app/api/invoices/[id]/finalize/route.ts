import crypto from "crypto";
import Stripe from "stripe";
import { Types } from "mongoose";
import { NextRequest, NextResponse } from "next/server";

import { connectDB } from "@/lib/mongodb";
import Invoice from "@/models/Invoice";
import Store from "@/models/Store";
import Customer from "@/models/Customer";
import CustomerLoginToken from "@/models/CustomerLoginToken";
import Subscription from "@/models/Subscription";
import { fetchPaymentSettings } from "@/lib/appSettings";
import { autoProvisionSubscription } from "@/lib/provisioning/autoProvisionSubscription";
import { issueCustomerLoginToken } from "@/lib/customerAccounts";
import { inferPlanDurationMetadata, resolveCycleLabel } from "@/lib/plans/planMetadata";
import { sendCustomerWelcomeEmail } from "@/lib/customerWelcomeEmail";
import { hashPassword } from "@/lib/utils/hashPassword";

const buildSetupGuideUrl = (domain?: string | null, slug?: string | null) => {
  if (!domain || !slug) return "";
  try {
    const base = domain.startsWith("http") ? domain : `https://${domain.replace(/^\/+/, "")}`;
    const path = slug.startsWith("/") ? slug : `/${slug}`;
    return new URL(path, base).toString();
  } catch {
    return "";
  }
};

const buildStoreUrl = (domain: string | undefined, path: string, fallbackBase: string) => {
  const normalizedPath = path.startsWith("/") ? path : `/${path}`;
  if (domain) {
    const trimmed = domain.trim();
    if (trimmed) {
      try {
        const base = trimmed.startsWith("http") ? trimmed : `https://${trimmed.replace(/^\/+/, "")}`;
        return new URL(normalizedPath, base).toString();
      } catch {
        // fallback to global base
      }
    }
  }
  return new URL(normalizedPath, fallbackBase).toString();
};

const jsonError = (message: string, status = 400) =>
  NextResponse.json({ error: message }, { status });

const constantTimeEquals = (expected: string, provided: string | null) => {
  if (!expected || !provided) return false;
  const a = Buffer.from(expected);
  const b = Buffer.from(provided);
  if (a.length !== b.length) return false;
  try {
    return crypto.timingSafeEqual(a, b);
  } catch {
    return false;
  }
};

type RouteContext = {
  params: Promise<{
    id: string;
  }>;
};

export async function POST(req: NextRequest, context: RouteContext) {
  await connectDB();

  const { id } = await context.params;
  const invoiceId = (id ?? "").trim();
  if (!Types.ObjectId.isValid(invoiceId)) {
    return jsonError("Invalid invoice reference", 400);
  }

  const searchParams = req.nextUrl.searchParams;
  const payload = await req
    .json()
    .catch(() => ({} as Record<string, string | undefined>));

  const storeIdentifier =
    payload.store_id ||
    req.headers.get("x-store-id") ||
    searchParams.get("store_id") ||
    "";
  if (!storeIdentifier) {
    return jsonError("Missing store identifier", 400);
  }

  const providedApiKey =
    payload.api_key ||
    req.headers.get("x-store-api-key") ||
    req.headers.get("x-store-key") ||
    searchParams.get("api_key");

  const loginToken =
    payload.login_token ||
    req.headers.get("x-login-token") ||
    searchParams.get("login_token") ||
    "";

  const store = await Store.findOne({ store_id: storeIdentifier, active: true });
  if (!store) {
    return jsonError("Unknown store", 404);
  }
  const storeDomain = store.domain || "";
  const setupGuideUrl = buildSetupGuideUrl(storeDomain, store.setup_guide_slug);

  const invoice = await Invoice.findById(invoiceId);
  if (!invoice) {
    return jsonError("Invoice not found", 404);
  }

  const customer = await Customer.findById(invoice.customer);
  if (!customer) {
    return jsonError("Customer record missing", 404);
  }

  if (!customer.store_id || customer.store_id.toString() !== store._id.toString()) {
    return jsonError("Invoice does not belong to this store", 403);
  }

  const loginTokenDoc = loginToken
    ? await CustomerLoginToken.findOne({
        token: loginToken,
        expires_at: { $gt: new Date() },
      }).lean()
    : null;

  const apiKeyMatches =
    !!store.api_key && constantTimeEquals(store.api_key, providedApiKey || "");
  const loginTokenMatches =
    loginTokenDoc && loginTokenDoc.customer?.toString() === customer._id.toString();

  if (!apiKeyMatches && !loginTokenMatches) {
    return jsonError("Unauthorized", 401);
  }

  const baseUrl =
    process.env.NEXT_PUBLIC_APP_URL ||
    process.env.NEXTAUTH_URL ||
    req.nextUrl.origin;

  let paymentVerified = false;
  let provisioningTriggered = false;
  let shouldSendWelcomeEmail = false;
  let issuedPortalPassword = "";

  if (invoice.status !== "paid") {
    if (!invoice.payment_intent_id) {
      return jsonError("Payment intent not found for this invoice", 409);
    }

    const paymentSettings = await fetchPaymentSettings();
    if (!paymentSettings.stripe.enabled || !paymentSettings.stripe.secret_key) {
      return jsonError("Stripe is not configured", 500);
    }

    const stripe = new Stripe(paymentSettings.stripe.secret_key, {
      apiVersion: "2024-11-20.acacia",
      typescript: true,
    });

    const paymentIntent = await stripe.paymentIntents.retrieve(
      invoice.payment_intent_id
    );
    if (paymentIntent.status !== "succeeded") {
      return jsonError(
        `Payment intent is not settled yet (status: ${paymentIntent.status})`,
        409
      );
    }

    invoice.status = "paid";
    invoice.payment_method = invoice.payment_method || "stripe";
    const paidAt = paymentIntent.created
      ? new Date(paymentIntent.created * 1000)
      : new Date();
    invoice.paid_at = invoice.paid_at || paidAt;
    paymentVerified = true;
  }

  if (invoice.status === "paid" && !invoice.welcome_email_sent_at) {
    shouldSendWelcomeEmail = true;
    if (!issuedPortalPassword) {
      issuedPortalPassword =
        Math.random().toString(36).slice(-10) + Math.random().toString(36).slice(-6);
      customer.password_hash = await hashPassword(issuedPortalPassword);
      await customer.save();
    }
  }

  if (invoice.provisioning_status !== "completed" && invoice.provisioning_mode !== "manual") {
    try {
      await autoProvisionSubscription(invoice, {
        portalPassword: issuedPortalPassword || undefined,
      });
      invoice.provisioning_status = "completed";
      invoice.provisioning_error = "";
      provisioningTriggered = true;
    } catch (error: unknown) {
      invoice.provisioning_status = "failed";
      invoice.provisioning_error =
        error instanceof Error ? error.message : "Provisioning failed";
      await invoice.save();
      return jsonError(`Provisioning failed: ${invoice.provisioning_error}`, 500);
    }
  }

  const magicLoginBase = new URL("/magic-login", baseUrl);
  const clientToken =
    loginTokenMatches && loginTokenDoc?.token
      ? loginTokenDoc.token
      : await issueCustomerLoginToken(customer._id);
  magicLoginBase.searchParams.set("token", clientToken);
  magicLoginBase.searchParams.set("redirect", "/user");

  const magicLoginClientAreaUrl = magicLoginBase.toString();

  const clientAreaSubscriptionsUrl = new URL("/magic-login", baseUrl);
  clientAreaSubscriptionsUrl.searchParams.set("token", clientToken);
  clientAreaSubscriptionsUrl.searchParams.set("redirect", "/user?tab=subscriptions");

  const invoiceUrl = new URL("/magic-login", baseUrl);
  invoiceUrl.searchParams.set("token", clientToken);
  invoiceUrl.searchParams.set("redirect", `/invoices/${invoice._id}`);

  const invoicePdfUrl = new URL(`/api/invoices/${invoice._id}/pdf`, baseUrl);
  invoicePdfUrl.searchParams.set("token", clientToken);

  if (!invoice.invoice_url) {
    invoice.invoice_url = invoiceUrl.toString();
  }

  const inferredPlan = inferPlanDurationMetadata(invoice.plan_slug, invoice.plan_name);
  const invoiceDurationMonths =
    invoice.plan_duration_months && invoice.plan_duration_months > 0
      ? invoice.plan_duration_months
      : inferredPlan.durationMonths;
  const invoiceCycleLabel =
    invoice.cycle_label ||
    resolveCycleLabel(invoice.plan_duration_months, inferredPlan.cycleLabel);

  if (!invoice.plan_duration_months || invoice.plan_duration_months !== invoiceDurationMonths) {
    invoice.plan_duration_months = invoiceDurationMonths;
  }
  if (!invoice.cycle_label || invoice.cycle_label !== invoiceCycleLabel) {
    invoice.cycle_label = invoiceCycleLabel;
  }

  if (paymentVerified || provisioningTriggered || invoice.isModified()) {
    await invoice.save();
  }

  const subscriptions = await Subscription.find({ invoice: invoice._id })
    .sort({ device_number: 1 })
    .lean();

  const shouldSendPortalEmail = shouldSendWelcomeEmail && subscriptions.length === 0;

  if (shouldSendPortalEmail) {
    try {
      await sendCustomerWelcomeEmail(store._id, {
        customer,
        password: issuedPortalPassword,
        loginUrl: buildStoreUrl(storeDomain, "/login", baseUrl),
        clientAreaUrl: buildStoreUrl(storeDomain, "/client-area", baseUrl),
        trial: null,
        subscriptions: subscriptions.map((sub, idx) => ({
          deviceNumber: sub.device_number ?? idx + 1,
          packageName: sub.package_name,
          host: sub.xtream_host,
          username: sub.xtream_username,
          password: sub.xtream_password,
          m3u: sub.m3u_url,
          expiresAt: sub.expires_at,
        })),
      });
      invoice.welcome_email_sent_at = new Date();
      await invoice.save();
    } catch (error) {
      console.error("[invoices/finalize] welcome email failed", error);
    }
  } else if (shouldSendWelcomeEmail) {
    /**
     * Subscription credentials were generated and the dedicated activation email was sent
     * from autoProvisionSubscription(). We still mark the welcome timestamp so this legacy
     * fallback email does not get queued again when finalize is retried.
     */
    invoice.welcome_email_sent_at = new Date();
    await invoice.save();
  }

  return NextResponse.json({
    invoice: {
      id: invoice._id.toString(),
      status: invoice.status,
      amount_cents: invoice.amount,
      amount: Number(invoice.amount || 0) / 100,
      currency: invoice.currency,
      plan_id: invoice.plan_id,
      plan_name: invoice.plan_name,
      plan_slug: invoice.plan_slug,
      plan_duration_months: invoiceDurationMonths,
      cycle_label: invoiceCycleLabel,
      bouquet_id: invoice.bouquet_id,
      bouquet_name: invoice.bouquet_name,
      connections: invoice.connections,
      paid_at: invoice.paid_at ? invoice.paid_at.toISOString() : null,
      provisioning_status: invoice.provisioning_status,
      provisioning_error: invoice.provisioning_error,
    },
    payment_verified: paymentVerified,
    provisioning_triggered: provisioningTriggered,
    subscriptions: subscriptions.map((sub) => ({
      id: sub._id.toString(),
      device_number: sub.device_number,
      status: sub.status,
      m3u_url: sub.m3u_url,
      xtream_host: sub.xtream_host,
      xtream_username: sub.xtream_username,
      xtream_password: sub.xtream_password,
      package_name: sub.package_name,
      expires_at: sub.expires_at ? sub.expires_at.toISOString() : null,
    })),
    customer: {
      id: customer._id.toString(),
      name: customer.name,
      email: customer.email,
    },
    client_area_url: magicLoginClientAreaUrl,
    client_area_subscriptions_url: clientAreaSubscriptionsUrl.toString(),
    invoice_url: invoiceUrl.toString(),
    invoice_pdf_url: invoicePdfUrl.toString(),
    setup_guide_url: setupGuideUrl || "",
  });
}
