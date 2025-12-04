
import { connectDB } from "@/lib/mongodb";
import Invoice from "@/models/Invoice";
import Subscription from "@/models/Subscription";
import Customer from "@/models/Customer";
import TrialRequest from "@/models/TrialRequest";
import Trial from "@/models/Trial";
import Store from "@/models/Store";
import Ticket from "@/models/Ticket";
import Panel from "@/models/Panel";
import Payment from "@/models/Payment";
import type { IInvoice } from "@/models/Invoice";
import type { ISubscription } from "@/models/Subscription";
import type { ICustomer } from "@/models/Customer";
import type { IStore } from "@/models/Store";
import { Types } from "mongoose";

type RevenueBucket = { _id: string; total: number };
type PlanMixBucket = { _id: string; revenue: number; count: number };
type CalendarBucket = { _id: string; total: number };
type DailyCountBucket = { _id: string; count: number };
type StoreRevenueBucket = {
  _id: Types.ObjectId | null;
  today: number;
  yesterday: number;
  week: number;
  month: number;
  invoices: number;
};
type StoreSubscriptionBucket = {
  _id: Types.ObjectId | null;
  active: number;
  total: number;
  today: number;
  yesterday: number;
  week: number;
  month: number;
};
type StoreTrialBucket = {
  _id: Types.ObjectId | null;
  pending: number;
  today: number;
  yesterday: number;
  week: number;
  month: number;
};
type StoreRangePerformance = {
  id: string;
  name: string;
  domain: string;
  revenue: number;
  newSubscriptions: number;
  activeSubscriptions: number;
  trialRequests: number;
  pendingTrials: number;
};

type StoreSummary = { id: string; name: string; domain: string };
type PaymentProcessorFilter = "stripe" | "paypal" | "all";
type DashboardFilters = { from?: Date; to?: Date; processor?: PaymentProcessorFilter };

type LifecycleStageKey = "acquire" | "activate" | "retain" | "expand";
type LifecycleMetric = { label: string; value: string; helper?: string; trend?: string };
type LifecycleAction = { label: string; href: string };
type LifecycleStage = {
  title: string;
  description: string;
  metrics: LifecycleMetric[];
  actions: LifecycleAction[];
};

const fallbackStoreSummary = (args: { id?: string; name?: string | null; domain?: string | null } = {}): StoreSummary => ({
  id: args.id && args.id.length > 0 ? args.id : "wordpress-store",
  name: args.name && args.name.length > 0 ? args.name : "WordPress Store",
  domain: args.domain || "",
});

const resolveLooseStoreSummary = (
  source: StoreLean | Types.ObjectId | string | null | undefined,
): StoreSummary | null => {
  if (!source) return null;
  if (typeof source === "string") {
    return fallbackStoreSummary({ id: source });
  }
  if (source instanceof Types.ObjectId) {
    return fallbackStoreSummary({ id: source.toString() });
  }
  const id = source._id?.toString() ?? source.store_id ?? "";
  return fallbackStoreSummary({ id, name: source.store_name, domain: source.domain });
};

const resolvePopulatedStoreSummary = (
  source: StoreLean | Types.ObjectId | string | null | undefined,
): StoreSummary | null => resolveLooseStoreSummary(source);

// Backwards compatibility helper so older call sites (and cached builds) keep working
const resolveStoreSummary = (
  source: StoreLean | Types.ObjectId | string | null | undefined,
): StoreSummary | null => resolveLooseStoreSummary(source);

type StoreLean = Pick<IStore, "store_name" | "domain" | "store_id"> & { _id?: Types.ObjectId };
type CustomerLean = (ICustomer & { _id: Types.ObjectId; store_id?: StoreLean | Types.ObjectId | null }) | null;
type InvoiceLean = IInvoice & { _id: Types.ObjectId; customer?: CustomerLean };
type InvoiceWithStore = InvoiceLean & {
  customer?: (CustomerLean & { store_id?: StoreLean | Types.ObjectId | null }) | null;
};
type SubscriptionLean = ISubscription & {
  _id: Types.ObjectId;
  customer?: CustomerLean;
  invoice?: (IInvoice & { _id: Types.ObjectId; store_id?: StoreLean | Types.ObjectId | null }) | null;
};
type CustomerWithSubscriptions = ICustomer & {
  _id: Types.ObjectId;
  store_id?: StoreLean | Types.ObjectId | null;
  subscriptions?: Array<
    ISubscription & { _id: Types.ObjectId; plan_name?: string; expires_at?: Date | null; package_name?: string }
  >;
};

const toCurrency = (valueCents?: number, currency?: string) => {
  const amount = (valueCents ?? 0) / 100;
  const code = (currency || "USD").toUpperCase();
  return {
    amount,
    display: new Intl.NumberFormat("en-US", {
      style: "currency",
      currency: code,
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }).format(amount),
  };
};

const shortId = (id: string) => id.slice(-6).toUpperCase();

export async function getRevenueDashboardData(rangeFilter?: DashboardFilters) {
  await connectDB();

  const sumRecentDays = (series: Array<{ total: number }>, days = 7) =>
    series.slice(Math.max(0, series.length - days)).reduce((sum, entry) => sum + (entry.total || 0), 0);

  const processorFilter =
    rangeFilter?.processor && rangeFilter.processor !== "all" ? rangeFilter.processor : null;
  const invoiceFilter = processorFilter ? { payment_method: processorFilter } : {};
  const applyPaymentFilter = (criteria: Record<string, unknown>) =>
    processorFilter ? { ...criteria, payment_method: processorFilter } : criteria;

  const now = new Date();
  const generatedAt = new Date(now);
  const start = new Date(now);
  start.setDate(start.getDate() - 6);
  const rangeFromRaw = rangeFilter?.from ? new Date(rangeFilter.from) : null;
  if (rangeFromRaw) rangeFromRaw.setHours(0, 0, 0, 0);
  const rangeToRaw = rangeFilter?.to ? new Date(rangeFilter.to) : null;
  if (rangeToRaw) rangeToRaw.setHours(23, 59, 59, 999);
  const startOfToday = new Date();
  startOfToday.setHours(0, 0, 0, 0);
  const startOfYesterday = new Date(startOfToday);
  startOfYesterday.setDate(startOfYesterday.getDate() - 1);
  const startOfWeekRange = new Date(startOfToday);
  startOfWeekRange.setDate(startOfWeekRange.getDate() - 6);
  const startOfMonthRange = new Date(startOfToday.getFullYear(), startOfToday.getMonth(), 1);
  const activeRangeFrom = rangeFromRaw ? new Date(rangeFromRaw) : new Date(startOfWeekRange);
  const activeRangeTo = rangeToRaw ? new Date(rangeToRaw) : new Date(now);
  const calendarStart = rangeFromRaw ? new Date(rangeFromRaw) : new Date(now);
  if (!rangeFromRaw) {
    calendarStart.setDate(calendarStart.getDate() - 41);
  }
  const calendarEnd = rangeToRaw ? new Date(rangeToRaw) : new Date(now);
  const buildDateMatch = (from?: Date | null, to?: Date | null) => {
    const cond: Record<string, Date> = {};
    if (from) cond.$gte = from;
    if (to) cond.$lte = to;
    return Object.keys(cond).length ? cond : null;
  };
  const calendarMatchCondition = buildDateMatch(calendarStart, calendarEnd);
  const rangeMatchCondition = buildDateMatch(activeRangeFrom, activeRangeTo);
  const customRangeCondition = rangeFilter?.from || rangeFilter?.to ? rangeMatchCondition : null;

  const [
    seriesAgg,
    paidAgg,
    activeSubs,
    pendingProvisioning,
    recentInvoices,
    planMixAgg,
    calendarAgg,
    paymentBreakdownAgg,
    customerCount,
    pendingTrialRequests,
    activeTrials,
    storeCount,
    storesWithSmtp,
    stripeEnabledStores,
    ticketCount,
    panelCount,
    pendingPayments,
    failedInvoicesCount,
  ] = await Promise.all([
    Invoice.aggregate<RevenueBucket>([
      {
        $match: applyPaymentFilter({
          status: "paid",
          paid_at: { $gte: start },
        }),
      },
      {
        $group: {
          _id: {
            $dateToString: { format: "%Y-%m-%d", date: "$paid_at" },
          },
          total: { $sum: "$amount" },
        },
      },
      { $sort: { _id: 1 } },
    ]),
    Invoice.aggregate<{ _id: null | string; total: number; count: number }>([
      { $match: applyPaymentFilter({ status: "paid" }) },
      { $group: { _id: null, total: { $sum: "$amount" }, count: { $sum: 1 } } },
    ]),
    Subscription.countDocuments({ status: { $in: ["active", "pending"] } }),
    Invoice.countDocuments({ ...invoiceFilter, provisioning_status: { $ne: "completed" } }),
    Invoice.find(invoiceFilter)
      .sort({ createdAt: -1 })
      .limit(8)
      .populate({
        path: "customer",
        select: "name email store_id",
        populate: { path: "store_id", select: "store_name domain store_id" },
      })
      .lean<InvoiceWithStore[]>(),
    Invoice.aggregate<PlanMixBucket>([
      { $match: applyPaymentFilter({ status: "paid", paid_at: { $gte: start } }) },
      {
        $group: {
          _id: "$plan_name",
          revenue: { $sum: "$amount" },
          count: { $sum: 1 },
        },
      },
      { $sort: { revenue: -1 } },
      { $limit: 4 },
    ]),
    Invoice.aggregate<CalendarBucket>([
      { $match: applyPaymentFilter({ status: "paid" }) },
      {
        $addFields: {
          paidAtRef: { $ifNull: ["$paid_at", "$createdAt"] },
        },
      },
      ...(calendarMatchCondition
        ? [
            {
              $match: {
                paidAtRef: calendarMatchCondition,
              },
            },
          ]
        : []),
      {
        $group: {
          _id: {
            $dateToString: { format: "%Y-%m-%d", date: "$paidAtRef" },
          },
          total: { $sum: "$amount" },
        },
      },
      { $sort: { _id: 1 } },
    ]),
    Invoice.aggregate<{ _id: string | null; amount: number; count: number }>([
      { $match: applyPaymentFilter({ status: "paid" }) },
      {
        $addFields: {
          paidAtRef: { $ifNull: ["$paid_at", "$createdAt"] },
        },
      },
      ...(rangeMatchCondition
        ? [
            {
              $match: {
                paidAtRef: rangeMatchCondition,
              },
            },
          ]
        : []),
      {
        $group: {
          _id: { $ifNull: ["$payment_method", "other"] },
          amount: { $sum: "$amount" },
          count: { $sum: 1 },
        },
      },
      { $sort: { amount: -1 } },
    ]),
    Customer.countDocuments(),
    TrialRequest.countDocuments({ status: "pending" }),
    Trial.countDocuments({ status: "active" }),
    Store.countDocuments(),
    Store.countDocuments({ "smtp.host": { $ne: "" } }),
    Store.countDocuments({ "payment.stripe.enabled": true }),
    Ticket.countDocuments(),
    Panel.countDocuments(),
    Payment.countDocuments({ status: { $in: ["pending", "processing", "requires_action"] } }),
    Invoice.countDocuments({ ...invoiceFilter, status: "failed" }),
  ]);

  const [storeRevenueAgg, storeSubscriptionAgg, storeTrialAgg, storeDocs] = await Promise.all([
    Invoice.aggregate<StoreRevenueBucket>([
      {
        $match: applyPaymentFilter({
          status: "paid",
          $or: [{ paid_at: { $ne: null } }, { createdAt: { $ne: null } }],
        }),
      },
      {
        $lookup: {
          from: "customers",
          localField: "customer",
          foreignField: "_id",
          as: "customerDoc",
        },
      },
      { $unwind: "$customerDoc" },
      {
        $addFields: {
          paidAtRef: { $ifNull: ["$paid_at", "$createdAt"] },
          storeRef: "$customerDoc.store_id",
        },
      },
      {
        $group: {
          _id: "$storeRef",
          today: {
            $sum: {
              $cond: [{ $gte: ["$paidAtRef", startOfToday] }, "$amount", 0],
            },
          },
          yesterday: {
            $sum: {
              $cond: [
                {
                  $and: [
                    { $gte: ["$paidAtRef", startOfYesterday] },
                    { $lt: ["$paidAtRef", startOfToday] },
                  ],
                },
                "$amount",
                0,
              ],
            },
          },
          week: {
            $sum: {
              $cond: [{ $gte: ["$paidAtRef", startOfWeekRange] }, "$amount", 0],
            },
          },
          month: {
            $sum: {
              $cond: [{ $gte: ["$paidAtRef", startOfMonthRange] }, "$amount", 0],
            },
          },
          invoices: { $sum: 1 },
        },
      },
    ]),
    Subscription.aggregate<StoreSubscriptionBucket>([
      {
        $lookup: {
          from: "customers",
          localField: "customer",
          foreignField: "_id",
          as: "customerDoc",
        },
      },
      { $unwind: "$customerDoc" },
      {
        $addFields: {
          storeRef: { $ifNull: ["$store", "$customerDoc.store_id"] },
          createdRef: { $ifNull: ["$createdAt", "$created_at"] },
        },
      },
      {
        $group: {
          _id: "$storeRef",
          active: {
            $sum: { $cond: [{ $eq: ["$status", "active"] }, 1, 0] },
          },
          total: { $sum: 1 },
          today: {
            $sum: {
              $cond: [{ $gte: ["$createdRef", startOfToday] }, 1, 0],
            },
          },
          yesterday: {
            $sum: {
              $cond: [
                {
                  $and: [
                    { $gte: ["$createdRef", startOfYesterday] },
                    { $lt: ["$createdRef", startOfToday] },
                  ],
                },
                1,
                0,
              ],
            },
          },
          week: {
            $sum: {
              $cond: [{ $gte: ["$createdRef", startOfWeekRange] }, 1, 0],
            },
          },
          month: {
            $sum: {
              $cond: [{ $gte: ["$createdRef", startOfMonthRange] }, 1, 0],
            },
          },
        },
      },
    ]),
    TrialRequest.aggregate<StoreTrialBucket>([
      {
        $group: {
          _id: "$store",
          pending: {
            $sum: { $cond: [{ $eq: ["$status", "pending"] }, 1, 0] },
          },
          today: {
            $sum: { $cond: [{ $gte: ["$createdAt", startOfToday] }, 1, 0] },
          },
          yesterday: {
            $sum: {
              $cond: [
                {
                  $and: [
                    { $gte: ["$createdAt", startOfYesterday] },
                    { $lt: ["$createdAt", startOfToday] },
                  ],
                },
                1,
                0,
              ],
            },
          },
          week: {
            $sum: { $cond: [{ $gte: ["$createdAt", startOfWeekRange] }, 1, 0] },
          },
          month: {
            $sum: { $cond: [{ $gte: ["$createdAt", startOfMonthRange] }, 1, 0] },
          },
        },
      },
    ]),
    Store.find().select("store_name domain _id store_id").lean<(StoreLean & { _id: Types.ObjectId })[]>(),
  ]);

  const [subscriptionDailyAgg, trialDailyAgg] = await Promise.all([
    Subscription.aggregate<DailyCountBucket>([
      {
        $addFields: {
          createdRef: { $ifNull: ["$createdAt", "$created_at"] },
        },
      },
      {
        $match: {
          createdRef: {
            $ne: null,
            ...(calendarMatchCondition || {}),
          },
        },
      },
      {
        $group: {
          _id: { $dateToString: { format: "%Y-%m-%d", date: "$createdRef" } },
          count: { $sum: 1 },
        },
      },
    ]),
    TrialRequest.aggregate<DailyCountBucket>([
      {
        $match: {
          createdAt: {
            $ne: null,
            ...(calendarMatchCondition || {}),
          },
        },
      },
      {
        $group: {
          _id: { $dateToString: { format: "%Y-%m-%d", date: "$createdAt" } },
          count: { $sum: 1 },
        },
      },
    ]),
  ]);

  const seriesLabels: { label: string; total: number }[] = [];
  for (let i = 0; i < 7; i++) {
    const day = new Date(start);
    day.setDate(start.getDate() + i);
    const key = day.toISOString().slice(0, 10);
    const bucket = seriesAgg.find((entry) => entry._id === key);
    seriesLabels.push({
      label: day.toLocaleDateString(undefined, { weekday: "short" }),
      total: bucket ? bucket.total / 100 : 0,
    });
  }

  const paidTotals = paidAgg[0]?.total || 0;
  const paidCount = paidAgg[0]?.count || 0;
  const averageOrder = paidCount ? paidTotals / paidCount / 100 : 0;
  const weeklyRevenue = seriesLabels.reduce((sum, point) => sum + point.total, 0);
  const calendarMap = new Map<string, number>();
  calendarAgg.forEach((row: { _id: string; total: number }) => {
    calendarMap.set(row._id, (row.total || 0) / 100);
  });
  const calendarDays: { date: string; total: number }[] = [];
  for (let i = 0; i <= Math.ceil((now.getTime() - calendarStart.getTime()) / 86_400_000); i++) {
    const day = new Date(calendarStart);
    day.setDate(calendarStart.getDate() + i);
    const key = day.toISOString().slice(0, 10);
    calendarDays.push({
      date: key,
      total: calendarMap.get(key) || 0,
    });
  }
  const subscriptionDayMap = new Map<string, number>();
  subscriptionDailyAgg.forEach((row) => {
    subscriptionDayMap.set(row._id, row.count);
  });
  const trialDayMap = new Map<string, number>();
  trialDailyAgg.forEach((row) => {
    trialDayMap.set(row._id, row.count);
  });
  const subscriptionDays = calendarDays.map((day) => ({
    date: day.date,
    total: subscriptionDayMap.get(day.date) || 0,
  }));
  const trialDays = calendarDays.map((day) => ({
    date: day.date,
    total: trialDayMap.get(day.date) || 0,
  }));

  const countDisplay = (value: number) => new Intl.NumberFormat("en-US").format(value);
  const smtpCoverage = storeCount ? Math.round((storesWithSmtp / storeCount) * 100) : 0;
  const weeklyRevenueDisplay = toCurrency(Math.round(weeklyRevenue * 100)).display;
  const averageOrderDisplay = toCurrency(Math.round(averageOrder * 100)).display;
  const paymentBreakdown = paymentBreakdownAgg.map((entry) => ({
    method: entry._id || "other",
    amount: (entry.amount || 0) / 100,
    count: entry.count || 0,
  }));

  const weeklyTrialCount = sumRecentDays(trialDays);
  const weeklySubscriptionCount = sumRecentDays(subscriptionDays);
  const weeklyRevenueTotal = sumRecentDays(calendarDays);
  const conversionRate = weeklyTrialCount ? Math.round((weeklySubscriptionCount / weeklyTrialCount) * 1000) / 10 : 0;
  const provisioningCompletionRate = paidCount
    ? Math.round(((paidCount - pendingProvisioning) / paidCount) * 1000) / 10
    : 0;
  const churnRate = activeSubs ? Math.round((failedInvoicesCount / activeSubs) * 1000) / 10 : 0;
  const arpu = activeSubs ? weeklyRevenueTotal / activeSubs : weeklyRevenueTotal;
  const activeStoreCount = storeDocs.length;
  const formatPercent = (value: number) => `${value.toFixed(1)}%`;

  const lifecycle: Record<LifecycleStageKey, LifecycleStage> = {
    acquire: {
      title: "Acquire",
      description: "Trials, WordPress funnels, and store-level lead flow.",
      metrics: [
        {
          label: "Trial requests (7d)",
          value: countDisplay(weeklyTrialCount),
          helper: `${countDisplay(pendingTrialRequests)} pending approvals`,
        },
        {
          label: "Trial → paid",
          value: weeklyTrialCount ? formatPercent(conversionRate) : "0%",
          helper: `${countDisplay(weeklySubscriptionCount)} new subscriptions`,
        },
        {
          label: "Connected stores",
          value: countDisplay(storeCount),
          helper: `${storesWithSmtp}/${storeCount || 1} SMTP ready`,
        },
      ],
      actions: [
        { label: "Review trials", href: "/admin/trials" },
        { label: "Store settings", href: "/admin/stores" },
      ],
    },
    activate: {
      title: "Activate",
      description: "Stripe payments, provisioning SLAs, and Strong 8K delivery.",
      metrics: [
        {
          label: "Provisioning queue",
          value: countDisplay(pendingProvisioning),
          helper: `${formatPercent(provisioningCompletionRate)} cleared`,
        },
        {
          label: "Payments needing action",
          value: countDisplay(pendingPayments),
          helper: `${countDisplay(panelCount)} Strong 8K panels`,
        },
        {
          label: "Average order value",
          value: averageOrderDisplay,
          helper: weeklyRevenueDisplay ? `${weeklyRevenueDisplay}/week` : undefined,
        },
      ],
      actions: [
        { label: "Payments", href: "/admin/payments" },
        { label: "IPTV providers", href: "/admin/iptv" },
      ],
    },
    retain: {
      title: "Retain",
      description: "Active subscribers, churn, and customer support load.",
      metrics: [
        {
          label: "Active subscriptions",
          value: countDisplay(activeSubs),
          helper: `${countDisplay(ticketCount)} tickets open`,
        },
        {
          label: "Churn (est.)",
          value: formatPercent(churnRate),
          helper: `${countDisplay(failedInvoicesCount)} failed invoices`,
        },
        {
          label: "Customers",
          value: countDisplay(customerCount),
          helper: `${countDisplay(activeTrials)} active trials`,
        },
      ],
      actions: [
        { label: "Subscriptions", href: "/admin/subscriptions" },
        { label: "Tickets", href: "/admin/tickets" },
      ],
    },
    expand: {
      title: "Expand",
      description: "MRR, plan mixes, upsells, and cross-store revenue.",
      metrics: [
          {
            label: "Weekly revenue",
            value: weeklyRevenueDisplay,
            helper: `${countDisplay(paidCount)} paid invoices`,
          },
        {
          label: "ARPU (7d)",
          value: toCurrency(Math.round(arpu * 100)).display,
          helper: `${countDisplay(activeStoreCount)} active stores`,
        },
        {
          label: "Plan mix tracked",
          value: `${countDisplay(planMixAgg.length || 0)} plans`,
          helper: planMixAgg[0]?._id || "Top plan",
        },
      ],
      actions: [
        { label: "Revenue analytics", href: "/admin/analytics?stage=expand" },
        { label: "Invoices", href: "/admin/invoices" },
      ],
    },
  };

  const pageInsights: Record<string, { label: string; value: number; display: string; helper?: string }> = {
    users: {
      label: "Customer accounts",
      value: customerCount,
      display: countDisplay(customerCount),
      helper: "WordPress/IP-TV buyers",
    },
    trials: {
      label: "Pending trial requests",
      value: pendingTrialRequests,
      display: countDisplay(pendingTrialRequests),
      helper: `${countDisplay(activeTrials)} active trials`,
    },
    subscriptions: {
      label: "Active subscriptions",
      value: activeSubs,
      display: countDisplay(activeSubs),
      helper: `${pendingProvisioning} provisioning`,
    },
    stores: {
      label: "Connected stores",
      value: storeCount,
      display: countDisplay(storeCount),
      helper: `${storesWithSmtp} have SMTP configured`,
    },
    invoices: {
      label: "Paid invoices",
      value: paidCount,
      display: countDisplay(paidCount),
      helper: `${failedInvoicesCount} failed/chargebacks`,
    },
    payments: {
      label: "Payments needing action",
      value: pendingPayments,
      display: countDisplay(pendingPayments),
      helper: `${stripeEnabledStores} Stripe-enabled stores`,
    },
    iptv: {
      label: "Strong 8K providers",
      value: panelCount,
      display: countDisplay(panelCount),
      helper: "Provisioning linked",
    },
    email: {
      label: "Stores with SMTP",
      value: storesWithSmtp,
      display: storeCount ? `${smtpCoverage}%` : countDisplay(storesWithSmtp),
      helper: `${storesWithSmtp}/${storeCount || 1} stores`,
    },
    abuse: {
      label: "Failed invoices",
      value: failedInvoicesCount,
      display: countDisplay(failedInvoicesCount),
      helper: "Monitor compliance",
    },
    analytics: {
      label: "Weekly revenue",
      value: weeklyRevenue,
      display: weeklyRevenueDisplay,
      helper: "Last 7 days",
    },
    tickets: {
      label: "Support tickets",
      value: ticketCount,
      display: countDisplay(ticketCount),
      helper: "Conversations in queue",
    },
    settings: {
      label: "Stripe-enabled stores",
      value: stripeEnabledStores,
      display: storeCount ? `${stripeEnabledStores}/${storeCount}` : countDisplay(stripeEnabledStores),
      helper: "Automation-ready",
    },
  };

  const storeDocsMap = new Map<string, StoreLean & { _id?: Types.ObjectId }>();
  storeDocs.forEach((doc) => {
    const docId = doc._id?.toString();
    if (docId) {
      storeDocsMap.set(docId, doc);
    }
    if (doc.store_id) {
      storeDocsMap.set(doc.store_id, doc);
    }
  });

  const summarizeStoreById = (id: string): StoreSummary => {
    const doc = storeDocsMap.get(id);
    if (doc) {
      return {
        id,
        name: doc.store_name || "WordPress Store",
        domain: doc.domain || "",
      };
    }
    return fallbackStoreSummary({ id });
  };

  const resolveStoreSummaryForDocs = (
    source: StoreLean | Types.ObjectId | string | null | undefined,
  ): StoreSummary | null => {
    const loose = resolveLooseStoreSummary(source);
    if (!loose) return null;
    if (storeDocsMap.has(loose.id)) {
      const doc = storeDocsMap.get(loose.id)!;
      return {
        id: loose.id,
        name: doc.store_name || loose.name,
        domain: doc.domain || loose.domain,
      };
    }
    return loose;
  };

  const storeDirectory = new Map<
    string,
    {
      id: string;
      name: string;
      domain: string;
      revenue: Record<"today" | "yesterday" | "week" | "month", number>;
      subscriptions: Record<"today" | "yesterday" | "week" | "month", number> & { active: number };
      trials: Record<"today" | "yesterday" | "week" | "month", number> & { pending: number };
    }
  >();

  const ensureStoreEntry = (id: string) => {
    if (!storeDirectory.has(id)) {
      const summary = summarizeStoreById(id);
      storeDirectory.set(id, {
        id,
        name: summary.name,
        domain: summary.domain,
        revenue: { today: 0, yesterday: 0, week: 0, month: 0 },
        subscriptions: { active: 0, today: 0, yesterday: 0, week: 0, month: 0 },
        trials: { pending: 0, today: 0, yesterday: 0, week: 0, month: 0 },
      });
    }
    return storeDirectory.get(id)!;
  };

  storeDocs.forEach((doc) => {
    const docId = doc._id?.toString() || doc.store_id || "";
    if (docId) {
      ensureStoreEntry(docId);
    }
  });

  storeRevenueAgg.forEach((row) => {
    if (!row?._id) return;
    const storeId = row._id.toString();
    const entry = ensureStoreEntry(storeId);
    entry.revenue.today = (row.today ?? 0) / 100;
    entry.revenue.yesterday = (row.yesterday ?? 0) / 100;
    entry.revenue.week = (row.week ?? 0) / 100;
    entry.revenue.month = (row.month ?? 0) / 100;
  });

  storeSubscriptionAgg.forEach((row) => {
    if (!row?._id) return;
    const entry = ensureStoreEntry(row._id.toString());
    entry.subscriptions.active = row.active ?? 0;
    entry.subscriptions.today = row.today ?? 0;
    entry.subscriptions.yesterday = row.yesterday ?? 0;
    entry.subscriptions.week = row.week ?? 0;
    entry.subscriptions.month = row.month ?? 0;
  });

  storeTrialAgg.forEach((row) => {
    if (!row?._id) return;
    const entry = ensureStoreEntry(row._id.toString());
    entry.trials.pending = row.pending ?? 0;
    entry.trials.today = row.today ?? 0;
    entry.trials.yesterday = row.yesterday ?? 0;
    entry.trials.week = row.week ?? 0;
    entry.trials.month = row.month ?? 0;
  });

  const storePerformance = Array.from(storeDirectory.values())
    .filter((entry) => storeDocsMap.has(entry.id))
    .sort((a, b) => b.revenue.month - a.revenue.month);

  let storeRangePerformance: StoreRangePerformance[] = [];
  if (customRangeCondition) {
    const [rangeRevenueAgg, rangeSubscriptionAgg, rangeTrialAgg] = await Promise.all([
      Invoice.aggregate<{ _id: Types.ObjectId | string | null; revenue: number }>([
        { $match: applyPaymentFilter({ status: "paid" }) },
        {
          $lookup: {
            from: "customers",
            localField: "customer",
            foreignField: "_id",
            as: "customerDoc",
          },
        },
        { $unwind: "$customerDoc" },
        {
          $addFields: {
            paidAtRef: { $ifNull: ["$paid_at", "$createdAt"] },
            storeRef: "$customerDoc.store_id",
          },
        },
        {
          $match: {
            storeRef: { $ne: null },
            paidAtRef: customRangeCondition,
          },
        },
        {
          $group: {
            _id: "$storeRef",
            revenue: { $sum: "$amount" },
          },
        },
      ]),
      Subscription.aggregate<{ _id: Types.ObjectId | string | null; count: number }>([
        {
          $lookup: {
            from: "customers",
            localField: "customer",
            foreignField: "_id",
            as: "customerDoc",
          },
        },
        { $unwind: "$customerDoc" },
        {
          $addFields: {
            createdRef: { $ifNull: ["$createdAt", "$created_at"] },
            storeRef: { $ifNull: ["$store", "$customerDoc.store_id"] },
          },
        },
        {
          $match: {
            storeRef: { $ne: null },
            createdRef: customRangeCondition,
          },
        },
        {
          $group: {
            _id: "$storeRef",
            count: { $sum: 1 },
          },
        },
      ]),
      TrialRequest.aggregate<{ _id: Types.ObjectId | string | null; count: number }>([
        {
          $match: {
            store: { $ne: null },
            createdAt: customRangeCondition,
          },
        },
        {
          $group: {
            _id: "$store",
            count: { $sum: 1 },
          },
        },
      ]),
    ]);

    const revenueMap = new Map<string, number>();
    rangeRevenueAgg.forEach((row) => {
      if (!row?._id) return;
      revenueMap.set(row._id.toString(), (row.revenue || 0) / 100);
    });
    const subscriptionMap = new Map<string, number>();
    rangeSubscriptionAgg.forEach((row) => {
      if (!row?._id) return;
      subscriptionMap.set(row._id.toString(), row.count || 0);
    });
    const trialMap = new Map<string, number>();
    rangeTrialAgg.forEach((row) => {
      if (!row?._id) return;
      trialMap.set(row._id.toString(), row.count || 0);
    });

    const storeIds = new Set<string>([
      ...revenueMap.keys(),
      ...subscriptionMap.keys(),
      ...trialMap.keys(),
    ]);

    storeRangePerformance = Array.from(storeIds)
      .filter((id) => storeDocsMap.has(id))
      .map((id) => {
        const summary = summarizeStoreById(id);
        const context = storeDirectory.get(id);
        return {
          id,
          name: summary.name,
          domain: summary.domain,
          revenue: revenueMap.get(id) || 0,
          newSubscriptions: subscriptionMap.get(id) || 0,
          activeSubscriptions: context?.subscriptions.active || 0,
          trialRequests: trialMap.get(id) || 0,
          pendingTrials: context?.trials.pending || 0,
        };
      })
      .sort((a, b) => b.revenue - a.revenue);
  }

  return {
    totals: {
      revenue: paidTotals / 100,
      revenueDisplay: toCurrency(paidTotals).display,
      paidInvoices: paidCount,
      activeSubscriptions: activeSubs,
      pendingProvisioning,
      averageOrder,
    },
    weeklyRevenue,
    series: seriesLabels,
    planMix: planMixAgg.map((entry) => ({
      name: entry._id || "IP-TV Plan",
      count: entry.count,
      revenue: (entry.revenue || 0) / 100,
    })),
    orders: recentInvoices.map((invoice) => {
      const customerRef = invoice.customer || null;
      const storeDoc = customerRef?.store_id;
      const store = resolveStoreSummaryForDocs(storeDoc);
      return {
        id: invoice._id.toString(),
        shortId: shortId(invoice._id.toString()),
        customer: customerRef?.name || invoice.customer_name || "Customer",
        email: customerRef?.email || invoice.customer_email || "",
        plan: invoice.plan_name || "IP-TV Plan",
        bouquet: invoice.bouquet_name,
        status: invoice.status,
        provisioning: invoice.provisioning_status,
        amount: (invoice.amount || 0) / 100,
        currency: invoice.currency || "USD",
        createdAt: invoice.createdAt,
        store,
      };
    }),
    pageInsights,
    calendarDays,
    subscriptionDays,
    trialDays,
    storePerformance,
    storeRangePerformance,
    paymentBreakdown,
    processor: processorFilter || "all",
    statusCounts: {
      activeSubscriptions: activeSubs,
      pendingProvisioning,
      pendingTrials: pendingTrialRequests,
      activeTrials,
    },
    lifecycle,
  };
}

export async function getAdminInvoicesTable(limit = 25) {
  await connectDB();

  const [totalInvoices, paidInvoices, pendingInvoices, failedInvoices, revenueAgg, rows] = await Promise.all([
    Invoice.countDocuments(),
    Invoice.countDocuments({ status: "paid" }),
    Invoice.countDocuments({ status: "pending" }),
    Invoice.countDocuments({ status: "failed" }),
    Invoice.aggregate([
      { $match: { status: "paid" } },
      { $group: { _id: null, total: { $sum: "$amount" } } },
    ]),
    Invoice.find()
      .sort({ createdAt: -1 })
      .limit(limit)
      .populate({
        path: "customer",
        select: "name email store_id",
        populate: { path: "store_id", select: "store_name domain store_id" },
      })
      .lean<InvoiceWithStore[]>(),
  ]);

  const paidRevenue = revenueAgg[0]?.total || 0;

  return {
    stats: {
      totalInvoices,
      paidInvoices,
      pendingInvoices,
      failedInvoices,
      revenue: paidRevenue / 100,
    },
    invoices: rows.map((invoice) => {
      const customerRef = invoice.customer || null;
      const storeDoc = customerRef?.store_id;
      const store = resolvePopulatedStoreSummary(storeDoc);
      return {
        id: invoice._id.toString(),
        shortId: shortId(invoice._id.toString()),
        customer: customerRef?.name || invoice.customer_name,
        email: customerRef?.email || invoice.customer_email,
        plan: invoice.plan_name,
        bouquet: invoice.bouquet_name,
        amount: (invoice.amount || 0) / 100,
        currency: invoice.currency || "USD",
        status: invoice.status,
        provisioning: invoice.provisioning_status,
        paidAt: invoice.paid_at,
        createdAt: invoice.createdAt,
        store,
      };
    }),
  };
}

export async function getAdminSubscriptionsTable(limit = 25) {
  await connectDB();

  const now = new Date();
  const soon = new Date(now);
  soon.setDate(soon.getDate() + 7);

  const [activeCount, expiredCount, expiringSoonCount, rows] = await Promise.all([
    Subscription.countDocuments({ status: "active" }),
    Subscription.countDocuments({ status: "expired" }),
    Subscription.countDocuments({ status: "active", expires_at: { $lte: soon } }),
    Subscription.find()
      .sort({ createdAt: -1 })
      .limit(limit)
      .populate({
        path: "customer",
        select: "name email store_id ip_address",
        populate: { path: "store_id", select: "store_name domain store_id" },
      })
      .populate({
        path: "invoice",
        select: "plan_name amount currency status",
        options: { strictPopulate: false },
      })
      .lean<SubscriptionLean[]>(),
  ]);

  return {
    stats: {
      activeCount,
      expiredCount,
      expiringSoon: expiringSoonCount,
    },
    subscriptions: rows.map((sub) => {
      const customerRef = sub.customer || null;
      const storeDoc = customerRef?.store_id || sub.store;
      const store = resolveLooseStoreSummary(storeDoc as StoreLean | Types.ObjectId | null | undefined);

      return {
        id: sub._id.toString(),
        customer: {
          name: customerRef?.name || "Customer",
          email: customerRef?.email || "",
        },
        plan: sub.plan_name || sub.invoice?.plan_name || "IP-TV Plan",
        package: sub.package_name,
        status: sub.status,
        deviceNumber: sub.device_number,
        expiresAt: sub.expires_at,
        createdAt: sub.createdAt,
        amount: sub.invoice?.amount ? sub.invoice.amount / 100 : null,
        currency: sub.invoice?.currency || "USD",
        invoiceId: sub.invoice?._id ? sub.invoice._id.toString() : null,
        store,
      };
    }),
  };
}

export async function getAdminCustomersTable(limit = 40) {
  await connectDB();

  const weekStart = new Date();
  weekStart.setDate(weekStart.getDate() - 7);

  const [totalCustomers, activeCustomers, newThisWeek, rows] = await Promise.all([
    Customer.countDocuments(),
    Customer.countDocuments({ subscriptions: { $exists: true, $ne: [] } }),
    Customer.countDocuments({ createdAt: { $gte: weekStart } }),
    Customer.find()
      .sort({ createdAt: -1 })
      .limit(limit)
      .populate({ path: "store_id", select: "store_name domain store_id" })
      .populate({
        path: "subscriptions",
        select: "status plan_name expires_at package_name",
        options: { sort: { createdAt: -1 } },
      })
      .lean<CustomerWithSubscriptions[]>(),
  ]);

  const emails = rows
    .map((customer) => (customer.email ? customer.email.toLowerCase() : ""))
    .filter(Boolean);

  const activeTrialMap = new Map<string, { expiresAt: Date | null }>();

  if (emails.length) {
    const activeTrialDocs = await Trial.find({
      status: "active",
      contact: { $in: emails },
    })
      .select("contact expires_at")
      .lean();

    activeTrialDocs.forEach((trial) => {
      const key = trial.contact?.toLowerCase();
      if (key) {
        activeTrialMap.set(key, {
          expiresAt: trial.expires_at ?? null,
        });
      }
    });
  }

  const customers = rows.map((customer) => {
    const store = resolveLooseStoreSummary(customer.store_id as StoreLean | Types.ObjectId | null | undefined);
    const subscriptions = Array.isArray(customer.subscriptions) ? customer.subscriptions : [];
    const activeSubscription = subscriptions.find((sub) => sub.status === "active") || null;
    const emailKey = customer.email ? customer.email.toLowerCase() : "";
    const trialState = emailKey ? activeTrialMap.get(emailKey) : undefined;

    return {
      id: customer._id.toString(),
      name: customer.name,
      email: customer.email,
      ipAddress: customer.ip_address || "",
      createdAt: customer.createdAt,
      store,
      subscriptionCount: subscriptions.length,
      activeSubscription: activeSubscription
        ? {
            plan: activeSubscription.plan_name || "IP-TV Plan",
            status: activeSubscription.status,
            expiresAt: activeSubscription.expires_at,
            package: activeSubscription.package_name,
          }
        : null,
      activeTrial: Boolean(trialState),
      trialExpiresAt: trialState?.expiresAt || null,
    };
  });

  return {
    stats: {
      totalCustomers,
      activeCustomers,
      newThisWeek,
    },
    customers,
  };
}
