import crypto from "crypto";
import { Types } from "mongoose";
import { NextRequest, NextResponse } from "next/server";

import { connectDB } from "@/lib/mongodb";
import Invoice from "@/models/Invoice";
import Subscription from "@/models/Subscription";
import Customer from "@/models/Customer";
import Store from "@/models/Store";
import CustomerLoginToken from "@/models/CustomerLoginToken";
import { issueCustomerLoginToken } from "@/lib/customerAccounts";
import { inferPlanDurationMetadata, resolveCycleLabel } from "@/lib/plans/planMetadata";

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

type Context = {
  params: Promise<{
    invoiceId: string;
  }>;
};

export async function GET(req: NextRequest, context: Context) {
  await connectDB();

  const { invoiceId: invoiceIdRaw } = await context.params;
  const invoiceId = (invoiceIdRaw ?? "").trim();
  if (!Types.ObjectId.isValid(invoiceId)) {
    return jsonError("Invalid invoice reference", 400);
  }

  const searchParams = req.nextUrl.searchParams;
  const storeIdentifier =
    req.headers.get("x-store-id") ||
    searchParams.get("store_id") ||
    "";
  if (!storeIdentifier) {
    return jsonError("Missing store identifier", 400);
  }

  const providedApiKey =
    req.headers.get("x-store-api-key") ||
    req.headers.get("x-store-key") ||
    searchParams.get("api_key");

  const loginToken = (searchParams.get("login_token") ?? "").trim();

  const store = await Store.findOne({ store_id: storeIdentifier, active: true }).lean();
  if (!store) {
    return jsonError("Unknown store", 404);
  }
  const storeDomain = store.domain || "";
  const setupGuideUrl = buildSetupGuideUrl(storeDomain, store.setup_guide_slug);

  const invoice = await Invoice.findById(invoiceId).lean();
  if (!invoice) {
    return jsonError("Invoice not found", 404);
  }

  const customer = invoice.customer
    ? await Customer.findById(invoice.customer).lean()
    : null;
  if (!customer) {
    return jsonError("Customer record missing", 404);
  }

  if (!customer.store_id || customer.store_id.toString() !== store._id.toString()) {
    return jsonError("Invoice does not belong to this store", 403);
  }

  let loginTokenDoc = null;
  if (loginToken) {
    loginTokenDoc = await CustomerLoginToken.findOne({
      token: loginToken,
      expires_at: { $gt: new Date() },
    }).lean();
  }

  const apiKeyMatches =
    !!store.api_key && constantTimeEquals(store.api_key, providedApiKey);
  const loginTokenMatches =
    loginTokenDoc && loginTokenDoc.customer?.toString() === customer._id.toString();

  if (!apiKeyMatches && !loginTokenMatches) {
    return jsonError("Unauthorized", 401);
  }

  const subscriptions = await Subscription.find({ invoice: invoice._id })
    .sort({ device_number: 1 })
    .lean();

  const baseUrl =
    process.env.NEXT_PUBLIC_APP_URL || process.env.NEXTAUTH_URL || req.nextUrl.origin;
  const tokenForClientArea =
    loginTokenMatches && loginTokenDoc?.token
      ? loginTokenDoc.token
      : await issueCustomerLoginToken(customer._id);
  const magicLoginClientAreaUrl = new URL("/magic-login", baseUrl);
  magicLoginClientAreaUrl.searchParams.set("token", tokenForClientArea);
  magicLoginClientAreaUrl.searchParams.set("redirect", "/user");

  const clientAreaSubscriptionsUrl = new URL("/magic-login", baseUrl);
  clientAreaSubscriptionsUrl.searchParams.set("token", tokenForClientArea);
  clientAreaSubscriptionsUrl.searchParams.set("redirect", "/user?tab=subscriptions");

  const invoiceUrl = new URL("/magic-login", baseUrl);
  invoiceUrl.searchParams.set("token", tokenForClientArea);
  invoiceUrl.searchParams.set("redirect", `/invoices/${invoice._id}`);

  const invoicePdfUrl = new URL(`/api/invoices/${invoice._id}/pdf`, baseUrl);
  invoicePdfUrl.searchParams.set("token", tokenForClientArea);

  const inferredPlan = inferPlanDurationMetadata(invoice.plan_slug, invoice.plan_name);
  const invoiceDurationMonths =
    invoice.plan_duration_months && invoice.plan_duration_months > 0
      ? invoice.plan_duration_months
      : inferredPlan.durationMonths;
  const invoiceCycleLabel =
    invoice.cycle_label ||
    resolveCycleLabel(invoice.plan_duration_months, inferredPlan.cycleLabel);

  const responseBody = {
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
      provisioning_status: invoice.provisioning_status ?? "pending",
      provisioning_error: invoice.provisioning_error ?? "",
    },
    customer: {
      id: customer._id.toString(),
      name: invoice.customer_name || customer.name,
      email: invoice.customer_email || customer.email,
    },
    subscriptions: subscriptions.map((sub) => ({
      id: sub._id.toString(),
      type: sub.type,
      status: sub.status,
      device_number: sub.device_number,
      m3u_url: sub.m3u_url,
      xtream_host: sub.xtream_host,
      xtream_username: sub.xtream_username,
      xtream_password: sub.xtream_password,
      package_id: sub.package_id,
      package_name: sub.package_name,
      panel_user_id: sub.panel_user_id,
      activated_at: sub.activated_at ? sub.activated_at.toISOString() : null,
      expires_at: sub.expires_at ? sub.expires_at.toISOString() : null,
    })),
    client_area_url: magicLoginClientAreaUrl.toString(),
    client_area_subscriptions_url: clientAreaSubscriptionsUrl.toString(),
    invoice_url: invoiceUrl.toString(),
    invoice_pdf_url: invoicePdfUrl.toString(),
    setup_guide_url: setupGuideUrl || "",
  };

  return NextResponse.json(responseBody);
}
