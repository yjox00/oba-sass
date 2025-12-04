/**
 * Quick Database Check Script
 * Run: node check-db.mjs <invoice_id>
 */

import { connectDB } from "./src/lib/mongodb.js";
import Invoice from "./src/models/Invoice.js";
import Subscription from "./src/models/Subscription.js";
import Panel from "./src/models/Panel.js";
import CustomerLoginToken from "./src/models/CustomerLoginToken.js";

const invoiceId = process.argv[2] || "692961090d31128de717fef8";

async function checkDatabase() {
  try {
    await connectDB();
    console.log("✅ Connected to MongoDB\n");

    // Check Invoice
    console.log("📄 INVOICE:");
    console.log("=".repeat(60));
    const invoice = await Invoice.findById(invoiceId);
    if (invoice) {
      console.log(`ID: ${invoice._id}`);
      console.log(`Customer: ${invoice.customer_email}`);
      console.log(`Status: ${invoice.status}`);
      console.log(`Amount: ${invoice.amount / 100} ${invoice.currency}`);
      console.log(`Provisioning Status: ${invoice.provisioning_status || 'NOT SET'}`);
      console.log(`Provisioning Mode: ${invoice.provisioning_mode || 'NOT SET'}`);
      console.log(`Subscription: ${invoice.subscription || 'NOT SET'}`);
    } else {
      console.log("❌ Invoice not found!");
    }

    // Check Subscription
    console.log("\n📺 SUBSCRIPTION:");
    console.log("=".repeat(60));
    const subscription = await Subscription.findOne({ invoice: invoiceId });
    if (subscription) {
      console.log(`ID: ${subscription._id}`);
      console.log(`Type: ${subscription.type}`);
      console.log(`Status: ${subscription.status}`);
      console.log(`M3U URL: ${subscription.m3u_url || 'NOT SET'}`);
      console.log(`Xtream Host: ${subscription.xtream_host || 'NOT SET'}`);
      console.log(`Xtream User: ${subscription.xtream_username || 'NOT SET'}`);
      console.log(`Xtream Pass: ${subscription.xtream_password || 'NOT SET'}`);
      console.log(`Expires: ${subscription.expires_at}`);
    } else {
      console.log("❌ No subscription found for this invoice!");
    }

    // Check Default Panel
    console.log("\n🔧 DEFAULT PANEL:");
    console.log("=".repeat(60));
    const defaultPanel = await Panel.findOne({ is_default: true, enabled: true });
    if (defaultPanel) {
      console.log(`Name: ${defaultPanel.name}`);
      console.log(`Type: ${defaultPanel.type}`);
      console.log(`API URL: ${defaultPanel.api_url}`);
      console.log(`Bouquet ID: ${defaultPanel.settings?.selected_bouquet_id || 'NOT SET'}`);
      console.log(`API Key: ***${defaultPanel.api_key?.slice(-4) || 'NOT SET'}`);
    } else {
      console.log("❌ No default panel configured!");
    }

    // Check Login Token
    console.log("\n🔑 LOGIN TOKEN:");
    console.log("=".repeat(60));
    if (invoice) {
      const token = await CustomerLoginToken.findOne({ customer: invoice.customer });
      if (token) {
        console.log(`Token: ${token.token.substring(0, 20)}...`);
        console.log(`Expires: ${token.expires_at}`);
        console.log(`Used: ${token.used ? 'YES' : 'NO'}`);
        const isExpired = new Date() > new Date(token.expires_at);
        console.log(`Status: ${isExpired ? '❌ EXPIRED' : '✅ VALID'}`);
      } else {
        console.log("❌ No login token found!");
      }
    }

    console.log("\n" + "=".repeat(60));
    
  } catch (error) {
    console.error("❌ Error:", error);
  }
  
  process.exit(0);
}

checkDatabase();
