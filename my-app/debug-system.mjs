#!/usr/bin/env node

/**
 * Debug Script - Check System Status
 * 
 * This script checks:
 * 1. MongoDB connection
 * 2. Panels configuration
 * 3. Recent invoices
 * 4. Recent subscriptions
 * 5. Strong 8K API connectivity
 */

import { connectDB } from "./src/lib/mongodb.js";
import Panel from "./src/models/Panel.js";
import Invoice from "./src/models/Invoice.js";
import Subscription from "./src/models/Subscription.js";
import { Strong8kPanel } from "./src/lib/panels/strong8k.js";

async function debugSystem() {
  console.log("🔍 IPTV System Debug Report\n");
  console.log("=".repeat(60));

  try {
    // 1. MongoDB Connection
    console.log("\n1️⃣  MongoDB Connection");
    console.log("-".repeat(60));
    await connectDB();
    console.log("✅ Connected to MongoDB");

    // 2. Panels
    console.log("\n2️⃣  IPTV Panels");
    console.log("-".repeat(60));
    const panels = await Panel.find();
    console.log(`Found ${panels.length} panel(s)`);
    
    panels.forEach((panel, i) => {
      console.log(`\n   Panel ${i + 1}:`);
      console.log(`   - Name: ${panel.name}`);
      console.log(`   - Type: ${panel.type}`);
      console.log(`   - API URL: ${panel.api_url}`);
      console.log(`   - Enabled: ${panel.enabled ? '✅' : '❌'}`);
      console.log(`   - Default: ${panel.is_default ? '✅' : '❌'}`);
      console.log(`   - Bouquet ID: ${panel.settings?.selected_bouquet_id || 'NOT SET'}`);
      console.log(`   - API Key: ${panel.api_key ? '***' + panel.api_key.slice(-4) : 'NOT SET'}`);
    });

    const defaultPanel = await Panel.findOne({ enabled: true, is_default: true });
    if (!defaultPanel) {
      console.log("\n   ⚠️  WARNING: No default panel configured!");
      console.log("   → Go to /admin/iptv and set a panel as default");
    } else {
      console.log(`\n   ✅ Default panel: ${defaultPanel.name}`);
      
      // Test Strong 8K API
      console.log("\n3️⃣  Strong 8K API Test");
      console.log("-".repeat(60));
      try {
        const api = new Strong8kPanel(defaultPanel.api_url, defaultPanel.api_key);
        const bouquets = await api.getBouquets();
        console.log(`✅ API Connected - Found ${bouquets.length} bouquets`);
        bouquets.slice(0, 5).forEach(b => {
          console.log(`   - ${b.name} (ID: ${b.id})`);
        });
      } catch (error) {
        console.log(`❌ API Error: ${error.message}`);
      }
    }

    // 3. Recent Invoices
    console.log("\n4️⃣  Recent Invoices (Last 5)");
    console.log("-".repeat(60));
    const invoices = await Invoice.find().sort({ createdAt: -1 }).limit(5);
    console.log(`Found ${invoices.length} invoice(s)`);
    
    invoices.forEach((inv, i) => {
      console.log(`\n   Invoice ${i + 1}:`);
      console.log(`   - ID: ${inv._id}`);
      console.log(`   - Customer: ${inv.customer_email}`);
      console.log(`   - Plan: ${inv.plan_name}`);
      console.log(`   - Amount: ${inv.amount / 100} ${inv.currency}`);
      console.log(`   - Status: ${inv.status}`);
      console.log(`   - Provisioning: ${inv.provisioning_status || 'NOT SET'}`);
      console.log(`   - Created: ${inv.createdAt}`);
    });

    // 4. Recent Subscriptions
    console.log("\n5️⃣  Recent Subscriptions (Last 5)");
    console.log("-".repeat(60));
    const subscriptions = await Subscription.find().sort({ created_at: -1 }).limit(5);
    console.log(`Found ${subscriptions.length} subscription(s)`);
    
    subscriptions.forEach((sub, i) => {
      console.log(`\n   Subscription ${i + 1}:`);
      console.log(`   - ID: ${sub._id}`);
      console.log(`   - Type: ${sub.type}`);
      console.log(`   - Status: ${sub.status}`);
      console.log(`   - M3U URL: ${sub.m3u_url ? 'SET' : 'NOT SET'}`);
      console.log(`   - Xtream: ${sub.xtream_username || 'NOT SET'}`);
      console.log(`   - Expires: ${sub.expires_at}`);
    });

    console.log("\n" + "=".repeat(60));
    console.log("✅ Debug complete!\n");

  } catch (error) {
    console.error("\n❌ Error:", error);
  }

  process.exit(0);
}

debugSystem();
