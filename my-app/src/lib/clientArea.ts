import { Types } from "mongoose";
import { connectDB } from "@/lib/mongodb";
import Customer from "@/models/Customer";
import Subscription from "@/models/Subscription";
import Invoice from "@/models/Invoice";
import Trial from "@/models/Trial";
import Store from "@/models/Store";

type Plain<T> = T extends { toObject?: () => infer U } ? U : T;

export type ClientAreaSnapshot = {
  customer: {
    id: string;
    name: string;
    email: string;
    createdAt: Date;
    storeId?: string;
  };
  subscriptions: Array<{
    id: string;
    plan: string;
    status: string;
    expiresAt: Date;
    deviceNumber?: number;
    m3uUrl?: string;
    xtreamHost?: string;
    xtreamUsername?: string;
    xtreamPassword?: string;
    packageName?: string;
    invoiceId?: string;
    invoiceDisplayId?: string;
    invoiceUrl?: string;
    invoicePdfUrl?: string;
  }>;
  invoices: Array<{
    id: string;
    displayId: string;
    amount: number;
    currency: string;
    status: string; // 'paid' | 'pending' | 'failed'
    date: Date;
    invoiceUrl: string;
    invoicePdfUrl: string;
    payUrl?: string;
  }>;
  trial: {
    id: string;
    host: string;
    username: string;
    password: string;
    link: string;
    status: string;
    expiresAt: Date | null;
    activatedAt: Date | null;
    durationHours: number;
  } | null;
  stats: {
    activeSubscriptions: number;
    totalDue: number;
    currency: string;
  };
};

export async function fetchClientAreaSnapshot(customerId: string, email?: string | null) {
  if (!customerId) return null;

  await connectDB();
  const customer = await Customer.findById(customerId).lean();
  if (!customer) return null;

  const [subscriptions, invoices, trialDoc, store] = await Promise.all([
    Subscription.find({ customer: customer._id })
      .sort({ createdAt: -1 })
      .populate({ path: "invoice", select: "invoice_url amount currency status", options: { lean: true } })
      .lean(),
    Invoice.find({ customer: customer._id }).sort({ createdAt: -1 }).lean(),
    email ? Trial.findOne({ assigned_to: email }).sort({ updatedAt: -1 }).lean() : null,
    customer.store_id ? Store.findById(customer.store_id).lean() : null,
  ]);

  const shortId = (value?: Types.ObjectId | string | null) => {
    if (!value) return "";
    const str = typeof value === "string" ? value : value.toString();
    return str.length >= 6 ? str.slice(-6).toUpperCase() : str;
  };

  const appBaseUrl =
    process.env.NEXT_PUBLIC_APP_URL ||
    process.env.NEXTAUTH_URL ||
    "http://localhost:3000";
  const normalizedBase = appBaseUrl.endsWith("/")
    ? appBaseUrl.slice(0, -1)
    : appBaseUrl;
  const invoicesReturnUrl = `${normalizedBase}/user?tab=invoices`;

  const buildCheckoutUrl = (invoiceDoc: (typeof invoices)[number]) => {
    const slug = invoiceDoc.plan_slug || invoiceDoc.plan_id;
    if (!slug) return "";
    try {
      const checkoutUrl = new URL(`/checkout/${slug}`, normalizedBase);
      checkoutUrl.searchParams.set("name", customer.name || "");
      checkoutUrl.searchParams.set("email", customer.email || "");
      checkoutUrl.searchParams.set("plan_label", invoiceDoc.plan_name || "");
      checkoutUrl.searchParams.set(
        "connections",
        String(invoiceDoc.connections || 1),
      );
      if (invoiceDoc.bouquet_id) {
        checkoutUrl.searchParams.set("bouquet_id", invoiceDoc.bouquet_id);
      }
      if (invoiceDoc.bouquet_name) {
        checkoutUrl.searchParams.set("bouquet_name", invoiceDoc.bouquet_name);
      }
      if (store?.store_name) {
        checkoutUrl.searchParams.set("store_name", store.store_name);
      }
      checkoutUrl.searchParams.set(
        "return_url",
        encodeURIComponent(invoicesReturnUrl),
      );
      return checkoutUrl.toString();
    } catch {
      return "";
    }
  };

  const normalizedSubscriptions = subscriptions.map((sub) => {
    const invoiceRef =
      typeof sub.invoice === "object" && sub.invoice !== null && "_id" in sub.invoice
        ? (sub.invoice as Plain<{ _id: Types.ObjectId; invoice_url?: string; invoice_pdf_url?: string }>)
        : null;

    const invoiceId =
      invoiceRef?._id?.toString() ??
      (typeof sub.invoice === "string" ? sub.invoice : sub.invoice?.toString());

    const invoicePdfUrl =
      invoiceRef?.invoice_pdf_url ||
      (invoiceId ? `/api/invoices/${invoiceId}/pdf` : undefined);

    return {
      id: sub._id.toString(),
      plan: sub.plan_name || sub.plan_slug || "IPTV Plan",
      status: sub.status,
      expiresAt: sub.expires_at,
      deviceNumber: sub.device_number,
      m3uUrl: sub.m3u_url,
      xtreamHost: sub.xtream_host,
      xtreamUsername: sub.xtream_username,
      xtreamPassword: sub.xtream_password,
      packageName: sub.package_name,
      invoiceId,
      invoiceDisplayId: invoiceId ? shortId(invoiceId) : "",
      invoiceUrl: invoiceRef?.invoice_url || (invoiceId ? `/invoices/${invoiceId}` : undefined),
      invoicePdfUrl,
    };
  });

  const normalizedInvoices = invoices.map((invoice) => {
    const id = invoice._id.toString();
    const invoicePdfUrl =
      (invoice as Plain<{ invoice_pdf_url?: string }>).invoice_pdf_url ||
      `/api/invoices/${id}/pdf`;

    return {
      id,
      displayId: shortId(invoice._id),
      amount: Number(invoice.amount || 0) / 100,
      currency: invoice.currency || "USD",
      status: invoice.status || "pending",
      date: invoice.createdAt ?? invoice.created_at ?? new Date(),
      invoiceUrl: invoice.invoice_url || `/invoices/${id}`,
      invoicePdfUrl,
      payUrl: invoice.status === "paid" ? "" : buildCheckoutUrl(invoice),
    };
  });

  const trial = trialDoc
    ? {
      id: trialDoc._id.toString(),
      host: trialDoc.host,
      username: trialDoc.username,
      password: trialDoc.password,
      link: trialDoc.link,
      status: trialDoc.status,
      expiresAt: trialDoc.expires_at,
      activatedAt: trialDoc.activated_at ?? null,
      durationHours: trialDoc.duration_hours ?? 24,
    }
    : null;

  const activeSubscriptions = normalizedSubscriptions.filter((sub) => sub.status === "active")
    .length;
  const totalDue = normalizedInvoices.reduce((sum, invoice) => sum + Number(invoice.amount || 0), 0);
  const currency =
    normalizedInvoices.find((invoice) => invoice.currency)?.currency ||
    (trialDoc ? "USD" : "USD");

  const snapshot: ClientAreaSnapshot = {
    customer: {
      id: customer._id.toString(),
      name: customer.name,
      email: customer.email,
      createdAt: customer.createdAt ?? customer.created_at ?? new Date(),
      storeId: customer.store_id?.toString(),
    },
    subscriptions: normalizedSubscriptions,
    invoices: normalizedInvoices,
    trial,
    stats: {
      activeSubscriptions,
      totalDue,
      currency,
    },
  };

  return snapshot;
}
