import { connectDB } from "./src/lib/mongodb";
import Invoice from "./src/models/Invoice";
import Subscription from "./src/models/Subscription";
import Panel from "./src/models/Panel";
import { Strong8kPanel } from "./src/lib/panels/strong8k";

/**
 * Manual Provisioning Script
 * Usage: node manual-provision.mjs <invoice_id>
 * 
 * This script manually provisions an IPTV subscription for testing
 * when the Stripe webhook isn't configured locally.
 */

const invoiceId = process.argv[2];

if (!invoiceId) {
  console.error("❌ Please provide an invoice ID");
  console.log("Usage: node manual-provision.mjs <invoice_id>");
  console.log("\nTo find invoice ID:");
  console.log("1. Check MongoDB 'invoices' collection");
  console.log("2. Or check the URL: ?invoice_id=XXX");
  process.exit(1);
}

async function provisionSubscription() {
  try {
    await connectDB();
    console.log("✅ Connected to MongoDB");

    // Get invoice
    const invoice = await Invoice.findById(invoiceId);
    if (!invoice) {
      console.error(`❌ Invoice not found: ${invoiceId}`);
      process.exit(1);
    }
    console.log(`✅ Found invoice for: ${invoice.customer_email}`);

    // Check if already provisioned
    const existing = await Subscription.findOne({ invoice: invoiceId });
    if (existing) {
      console.log("⚠️  Subscription already exists!");
      console.log(`   M3U URL: ${existing.m3u_url}`);
      console.log(`   Xtream: ${existing.xtream_username}:${existing.xtream_password}`);
      process.exit(0);
    }

    // Get default panel
    const panel = await Panel.findOne({ enabled: true, is_default: true });
    if (!panel) {
      console.error("❌ No default panel configured");
      console.log("   Go to /admin/iptv and set a panel as default");
      process.exit(1);
    }
    console.log(`✅ Using panel: ${panel.name}`);

    if (!panel.settings?.selected_bouquet_id) {
      console.error("❌ Panel has no bouquet ID configured");
      process.exit(1);
    }

    // Determine duration
    const planSlug = invoice.plan_slug || invoice.plan_id;
    const isYearly = planSlug.includes('yearly') || planSlug.includes('annual');
    const durationMonths = isYearly ? 12 : 1;
    console.log(`✅ Duration: ${durationMonths} months`);

    // Call Strong 8K API
    console.log("🔄 Calling Strong 8K API...");
    const panelService = new Strong8kPanel(panel.api_url, panel.api_key);
    
    const result = await panelService.createM3U({
      sub: durationMonths,
      pack: panel.settings.selected_bouquet_id,
      country: panel.settings.default_country || '',
      notes: `Invoice ${invoiceId} - ${invoice.customer_name}`,
    });

    if (result.status !== 'true') {
      console.error(`❌ Strong 8K API error: ${result.message}`);
      process.exit(1);
    }
    console.log("✅ Strong 8K subscription created!");

    // Parse credentials
    const xtreamCreds = Strong8kPanel.parseM3UUrl(result.url);
    
    // Calculate expiration
    const expiresAt = new Date();
    expiresAt.setMonth(expiresAt.getMonth() + durationMonths);

    // Create subscription
    const subscription = await Subscription.create({
      customer: invoice.customer,
      invoice: invoiceId,
      panel: panel._id,
      type: 'm3u',
      status: 'active',
      m3u_url: result.url,
      xtream_host: xtreamCreds?.host || '',
      xtream_username: xtreamCreds?.username || '',
      xtream_password: xtreamCreds?.password || '',
      panel_user_id: result.user_id,
      package_id: panel.settings.selected_bouquet_id,
      package_name: panel.settings.selected_bouquet_name || '',
      activated_at: new Date(),
      expires_at: expiresAt,
      is_manual: true, // Mark as manually provisioned
    });

    // Update invoice
    invoice.subscription = subscription._id;
    invoice.provisioning_status = 'completed';
    invoice.provisioning_mode = 'manual';
    await invoice.save();

    console.log("\n🎉 SUCCESS! Subscription provisioned:");
    console.log(`   Subscription ID: ${subscription._id}`);
    console.log(`   M3U URL: ${subscription.m3u_url}`);
    console.log(`   Xtream Host: ${subscription.xtream_host}`);
    console.log(`   Xtream User: ${subscription.xtream_username}`);
    console.log(`   Xtream Pass: ${subscription.xtream_password}`);
    console.log(`   Expires: ${expiresAt.toLocaleDateString()}`);
    console.log("\n✅ Now refresh the WordPress thank you page to see credentials!");

    process.exit(0);
  } catch (error) {
    console.error("❌ Error:", error);
    process.exit(1);
  }
}

provisionSubscription();
