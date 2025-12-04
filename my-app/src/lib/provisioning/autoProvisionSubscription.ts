import { HydratedDocument } from "mongoose";
import Panel, { IPanel } from "@/models/Panel";
import Subscription from "@/models/Subscription";
import Customer from "@/models/Customer";
import Store from "@/models/Store";
import type { IInvoice } from "@/models/Invoice";
import { Strong8kPanel } from "@/lib/panels/strong8k";
import { ensurePanelProviders } from "@/lib/panels/providerRegistry";
import { sendSubscriptionActivationEmail } from "@/lib/subscriptionEmail";
import { issueCustomerLoginToken } from "@/lib/customerAccounts";
import { hashPassword } from "@/lib/utils/hashPassword";
import { inferPlanDurationMetadata } from "@/lib/plans/planMetadata";

type ProvisioningOptions = {
  portalPassword?: string;
};

/**
 * Provision IPTV subscriptions for an invoice using the Strong8k panel.
 * Returns the list of Subscription documents that were created.
 */
export async function autoProvisionSubscription(
  invoice: HydratedDocument<IInvoice>,
  options: ProvisioningOptions = {},
) {
  await ensurePanelProviders();
  const panel = (await Panel.findOne({
    enabled: true,
    is_default: true,
  })) as HydratedDocument<IPanel> | null;

  if (!panel) {
    throw new Error("No default panel configured");
  }

  if (!panel.api_key) {
    throw new Error("Strong 8K API key is not configured. Please set it in the admin dashboard.");
  }

  const bouquetId = (invoice.bouquet_id || "").trim();
  if (!bouquetId) {
    throw new Error("Bouquet selection missing for this invoice.");
  }
  const bouquetName = invoice.bouquet_name || "";

  const planSlug = (invoice.plan_slug || invoice.plan_id || "").toLowerCase();
  const planLabel =
    invoice.plan_name || invoice.bouquet_name || invoice.plan_slug || invoice.plan_id || "IPTV Plan";
  const inferred = inferPlanDurationMetadata(planSlug, planLabel);
  const durationMonths =
    invoice.plan_duration_months && invoice.plan_duration_months > 0
      ? invoice.plan_duration_months
      : inferred.durationMonths;

  const connectionsCount = invoice.connections || 1;
  const panelService = new Strong8kPanel(panel.api_url, panel.api_key);

  const expiresAt = new Date();
  expiresAt.setMonth(expiresAt.getMonth() + durationMonths);

  const subscriptions: HydratedDocument<typeof Subscription>[] = [];

  const customer = await Customer.findById(invoice.customer);
  if (!customer) {
    throw new Error("Customer record missing for this invoice.");
  }
  const storeId = customer.store_id;
  const store = storeId ? await Store.findById(storeId).lean() : null;
  const storeNoteName = store?.store_name || store?.domain || "IPTV Store";
  const orderReference =
    invoice._id && typeof invoice._id.toString === "function"
      ? invoice._id.toString().slice(-6).toUpperCase()
      : invoice._id?.toString() || "ORDER";
  const provisioningNote = `${storeNoteName} - ${orderReference} - ${planLabel}`;

  let refreshedPortalPassword = options.portalPassword || "";
  if (customer && !refreshedPortalPassword) {
    refreshedPortalPassword =
      Math.random().toString(36).slice(-10) + Math.random().toString(36).slice(-6);
    customer.password_hash = await hashPassword(refreshedPortalPassword);
    await customer.save();
  }

  for (let deviceNum = 1; deviceNum <= connectionsCount; deviceNum++) {
    const deviceNote = `${provisioningNote} #D${deviceNum}`;
    const result = await panelService.createM3U({
      sub: durationMonths,
      pack: bouquetId,
      country: "ALL",
      notes: deviceNote,
    });

    const statusFlag = String(result.status ?? "").trim().toLowerCase();
    const isSuccess = statusFlag === "true" || statusFlag === "1" || statusFlag === "success";
    if (!isSuccess) {
      throw new Error(`Device ${deviceNum}: ${result.message || "Failed to create subscription"}`);
    }

    if (!result.url) {
      throw new Error(`Device ${deviceNum}: Strong 8k API did not return an M3U URL.`);
    }

    const xtreamCreds = Strong8kPanel.parseM3UUrl(result.url);
    if (!xtreamCreds) {
      throw new Error(`Device ${deviceNum}: Unable to parse Xtream credentials from returned URL.`);
    }

    const subscription = await Subscription.create({
      customer: invoice.customer,
      store: storeId,
      invoice: invoice._id,
      panel: panel._id,
      type: "m3u",
      status: "active",
      plan_name: planLabel,
      plan_slug: invoice.plan_slug || invoice.plan_id || "",
      plan_cycle: durationMonths >= 12 ? "annual" : durationMonths >= 3 ? `${durationMonths}m` : "monthly",
      m3u_url: result.url,
      xtream_host: xtreamCreds.host || "",
      xtream_username: xtreamCreds.username || "",
      xtream_password: xtreamCreds.password || "",
      panel_user_id: result.user_id,
      package_id: bouquetId,
      package_name: bouquetName,
      device_number: deviceNum,
      activated_at: new Date(),
      expires_at: new Date(expiresAt),
      is_manual: false,
    });

    subscriptions.push(subscription);
  }

  if (subscriptions.length > 0) {
    invoice.subscription = subscriptions[0]._id;
  }

  if (storeId && customer) {
    const credentials = subscriptions.map((sub, index) => ({
      deviceNumber: index + 1,
      packageName: sub.package_name || bouquetName,
      m3u_url: sub.m3u_url || "",
      xtream_host: sub.xtream_host || "",
      xtream_username: sub.xtream_username || "",
      xtream_password: sub.xtream_password || "",
      expires_at: sub.expires_at,
    }));

    const baseUrl =
      process.env.NEXT_PUBLIC_APP_URL ||
      process.env.NEXTAUTH_URL ||
      "http://localhost:3000";

    const loginToken = await issueCustomerLoginToken(customer._id);

    const clientAreaMagic = new URL("/magic-login", baseUrl);
    clientAreaMagic.searchParams.set("token", loginToken);
    clientAreaMagic.searchParams.set("redirect", "/user?tab=subscriptions");

    const invoiceMagic = new URL("/magic-login", baseUrl);
    invoiceMagic.searchParams.set("token", loginToken);
    invoiceMagic.searchParams.set("redirect", `/invoices/${invoice._id}`);

    const invoicePdfDirect = new URL(`/api/invoices/${invoice._id}/pdf`, baseUrl);
    invoicePdfDirect.searchParams.set("token", loginToken);

    if (!invoice.invoice_url) {
      invoice.invoice_url = invoiceMagic.toString();
    }

    await sendSubscriptionActivationEmail(storeId, {
      customer,
      devices: credentials,
      planName: planLabel,
      invoiceId: invoice._id.toString(),
      clientAreaUrl: clientAreaMagic.toString(),
      invoiceUrl: invoiceMagic.toString(),
      invoicePdfUrl: invoicePdfDirect.toString(),
      portalPassword: refreshedPortalPassword,
    });

    try {
      const { notifySubscriptionActivation } = await import("@/lib/subscriptionNotifications");
      const invoiceSnapshot = typeof invoice.toObject === "function" ? invoice.toObject() : invoice;
      const subscriptionPayloads = subscriptions.map((sub) =>
        typeof sub.toObject === "function" ? sub.toObject() : sub
      );
      await notifySubscriptionActivation({
        storeId,
        invoice: invoiceSnapshot,
        subscriptions: subscriptionPayloads,
      });
    } catch (error) {
      console.error("[autoProvisionSubscription][notifications]", error);
    }
  } else {
    console.error("[autoProvisionSubscription] Could not find store_id for customer, skipping notifications");
  }

  if (invoice.isModified()) {
    await invoice.save();
  }

  return subscriptions;
}
