import PDFDocument from "pdfkit";
import type { IInvoice } from "@/models/Invoice";
import type { ISubscription } from "@/models/Subscription";

const shortId = (value: string) => value.slice(-6).toUpperCase();

const defaultBrand = process.env.NEXT_PUBLIC_BRAND_NAME || "SassAI Control";
const defaultAddress =
  process.env.NEXT_PUBLIC_COMPANY_ADDRESS ||
  "SassAI Control\n92 Adelaide St. E Suite 200\nToronto, Ontario";
const defaultSupport = process.env.NEXT_PUBLIC_SUPPORT_EMAIL || "support@sassai.tv";

type BrandingContext = {
  brand_name?: string;
  company_address?: string;
  support_email?: string;
};

type InvoicePdfInput = Partial<IInvoice> & {
  _id: string | { toString(): string };
  createdAt?: Date | string;
  due_date?: Date | string;
};

type SubscriptionPdfInput = Partial<ISubscription> | null | undefined;

export async function generateInvoicePdfBuffer(
  invoice: InvoicePdfInput,
  subscription?: SubscriptionPdfInput,
  branding?: BrandingContext,
) {
  return new Promise<Buffer>((resolve, reject) => {
    const doc = new PDFDocument({ margin: 56, size: "A4" });
    const chunks: Buffer[] = [];
    doc.on("data", (chunk) => chunks.push(chunk as Buffer));
    doc.on("end", () => resolve(Buffer.concat(chunks)));
    doc.on("error", reject);

    const reference = shortId(invoice._id?.toString?.() || String(invoice._id || ""));
    const currency = (invoice.currency || "USD").toUpperCase();
    const currencyFormatter = new Intl.NumberFormat("en-US", {
      style: "currency",
      currency,
    });
    const amountDisplay = currencyFormatter.format((Number(invoice.amount || 0) / 100) || 0);
    const createdAt = invoice.createdAt ? new Date(invoice.createdAt) : new Date();
    const issuedDate = createdAt.toLocaleDateString();
    const dueDate = invoice.due_date ? new Date(invoice.due_date).toLocaleDateString() : null;

    const brandName = (branding?.brand_name || defaultBrand).trim() || defaultBrand;
    const companyAddress = (branding?.company_address || defaultAddress).trim() || defaultAddress;
    const supportEmail = (branding?.support_email || defaultSupport).trim() || defaultSupport;

    const scrubPlanLabel = (value?: string | null) => {
      const text = (value || "").trim();
      if (!text) return brandName;
      return text
        .replace(/ip[-\s]?tv/gi, brandName)
        .replace(/web\s?tv/gi, brandName)
        .replace(/wordpress/gi, brandName)
        .replace(/strong\s?8k/gi, brandName)
        .replace(/store/gi, "workspace");
    };
    const planDisplayName =
      scrubPlanLabel(invoice.plan_name) ||
      scrubPlanLabel(invoice.plan_slug) ||
      scrubPlanLabel(invoice.plan_id) ||
      brandName;
    const planReference = scrubPlanLabel(invoice.plan_slug || invoice.plan_id || "");

    const headerHeight = 150;
    doc
      .save()
      .rect(0, 0, doc.page.width, headerHeight)
      .fill("#070214");
    doc
      .fillColor("#ffffff")
      .font("Helvetica-Bold")
      .fontSize(24)
      .text(brandName, doc.page.margins.left, 38, {
        width: doc.page.width - doc.page.margins.left * 2,
      });
    doc
      .font("Helvetica")
      .fontSize(12)
      .fillColor("#cbd5f5")
      .text(`Invoice ${reference}`, doc.page.margins.left, 78, {
        width: doc.page.width - doc.page.margins.left * 2,
        align: "right",
      });
    doc
      .fontSize(10)
      .text(`Issued ${issuedDate}`, doc.page.margins.left, 96, {
        width: doc.page.width - doc.page.margins.left * 2,
        align: "right",
      });
    if (dueDate) {
      doc
        .text(`Due ${dueDate}`, doc.page.margins.left, 110, {
          width: doc.page.width - doc.page.margins.left * 2,
          align: "right",
        });
    }
    doc.restore();
    doc.moveDown();
    doc.y = headerHeight + 15;

    const amountBoxX = doc.page.margins.left;
    const amountBoxWidth = doc.page.width - doc.page.margins.left * 2;
    const amountBoxHeight = 70;
    doc
      .save()
      .rect(amountBoxX, doc.y, amountBoxWidth, amountBoxHeight)
      .fill("#f8fafc");
    doc
      .font("Helvetica")
      .fontSize(11)
      .fillColor("#475569")
      .text("Amount due", amountBoxX + 18, doc.y + 16);
    doc
      .font("Helvetica-Bold")
      .fontSize(26)
      .fillColor("#111827")
      .text(amountDisplay, amountBoxX + 18, doc.y + 32);
    doc
      .font("Helvetica")
      .fontSize(10)
      .fillColor("#475569")
      .text(`Reference ${reference}`, amountBoxX + amountBoxWidth - 200, doc.y + 20, {
        width: 180,
        align: "right",
      });
    doc.restore();
    doc.moveDown();
    doc.y += amountBoxHeight - 10;

    const addSection = (title: string, rows: Array<[string, string | null | undefined]>) => {
      doc
        .font("Helvetica-Bold")
        .fontSize(11)
        .fillColor("#0f172a")
        .text(title);
      doc.moveDown(0.3);
      doc.font("Helvetica").fontSize(10).fillColor("#1f2937");
      rows
        .filter(([, value]) => Boolean(value))
        .forEach(([label, value]) => {
          doc.text(`${label}: ${value}`);
        });
      doc.moveDown(0.8);
    };

    addSection("Billed to", [
      ["Name", invoice.customer_name || "Customer"],
      ["Email", invoice.customer_email || "Not provided"],
    ]);

    addSection("From", [
      ["Company", brandName],
      ["Address", companyAddress],
      ["Support", supportEmail],
    ]);

    addSection("Subscription summary", [
      ["Plan", planDisplayName],
      ["Plan reference", planReference || "Not set"],
      ["Seats", String(invoice.connections || 1)],
      ["Status", invoice.status || "pending"],
      ["Provisioning", invoice.provisioning_status || "pending"],
    ]);

    addSection("Payment", [
      ["Method", invoice.payment_method || "Stripe"],
      ["Paid at", invoice.paid_at ? new Date(invoice.paid_at).toLocaleString() : "Not settled"],
      ["Payment intent", invoice.payment_intent_id || "Not available"],
    ]);

    if (subscription) {
      addSection("Current subscription window", [
        ["Device", String(subscription.device_number || 1)],
        ["Status", subscription.status || "active"],
        ["Renews", subscription.expires_at ? new Date(subscription.expires_at).toLocaleDateString() : "Not scheduled"],
      ]);
    }

    doc
      .font("Helvetica-Bold")
      .fontSize(12)
      .fillColor("#0f172a")
      .text("Line items");
    doc.moveDown(0.3);

    doc.font("Helvetica").fontSize(10).fillColor("#1f2937");
    doc.text(`${planDisplayName} - ${amountDisplay}`);
    doc.moveDown(1.2);

    doc
      .font("Helvetica")
      .fontSize(10)
      .fillColor("#475569")
      .text(
        `${brandName} generates invoices from the SaaS billing portal. You can download this copy anytime from your workspace or contact ${supportEmail} for assistance.`,
        {
          align: "left",
        },
      );

    doc.end();
  });
}

export { shortId };
