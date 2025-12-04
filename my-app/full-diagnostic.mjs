import mongoose from 'mongoose';

await mongoose.connect('mongodb://localhost:27017/sassai');

const Invoice = mongoose.model('Invoice', new mongoose.Schema({}, { strict: false, collection: 'invoices' }));
const Panel = mongoose.model('Panel', new mongoose.Schema({}, { strict: false, collection: 'panels' }));

console.log('\n🔍 Complete System Diagnostic\n');

// 1. Check latest invoice
const invoice = await Invoice.findOne().sort({ createdAt: -1 }).lean();

console.log('1️⃣ Latest Invoice:');
if (!invoice) {
  console.log('   ❌ No invoice found!');
} else {
  console.log('   ID:', invoice._id.toString());
  console.log('   Status:', invoice.status || 'NOT SET');
  console.log('   Payment Intent:', invoice.payment_intent_id ? '✅ SET' : '❌ NOT SET');
  console.log('   Provisioning Status:', invoice.provisioning_status || 'NOT SET');
  console.log('   Provisioning Mode:', invoice.provisioning_mode || 'NOT SET');
  console.log('   Provisioning Error:', invoice.provisioning_error || 'None');
}

// 2. Check panel
const panel = await Panel.findOne({ enabled: true, is_default: true }).lean();

console.log('\n2️⃣ Panel Configuration:');
if (!panel) {
  console.log('   ❌ NO PANEL CONFIGURED!');
} else {
  console.log('   ✅ Name:', panel.name);
  console.log('   API URL:', panel.api_url);
  console.log('   API Key:', panel.api_key ? `${panel.api_key.substring(0, 15)}...` : '❌ NOT SET');
  console.log('   Bouquet:', panel.settings?.selected_bouquet_id || '❌ NOT SET');
}

// 3. Test Strong 8K API if panel exists
if (panel?.api_url && panel?.api_key) {
  console.log('\n3️⃣ Testing Strong 8K API...');
  
  try {
    const testUrl = `${panel.api_url}?action=reseller&api_key=${panel.api_key}`;
    const response = await fetch(testUrl);
    const data = await response.json();
    const result = Array.isArray(data) ? data[0] : data;
    
    if (result.status === 'true') {
      console.log('   ✅ API Working!');
      console.log('   Username:', result.username);
      console.log('   Credits:', result.credits);
    } else {
      console.log('   ❌ API Error:', result.message || 'Unknown error');
    }
  } catch (error) {
    console.log('   ❌ API Connection Failed:', error.message);
  }
}

// 4. Diagnosis
console.log('\n4️⃣ Diagnosis:');

if (!invoice) {
  console.log('   ❌ No invoices in database - checkout not working');
} else if (invoice.status !== 'paid') {
  console.log('   ❌ Invoice not marked as paid - WEBHOOK NOT FIRING!');
  console.log('');
  console.log('   Possible causes:');
  console.log('   1. Stripe CLI not running');
  console.log('   2. Webhook secret mismatch in .env.local');
  console.log('   3. Port mismatch (Next.js vs Stripe CLI)');
  console.log('');
  console.log('   ✅ Fix:');
  console.log('   - Ensure Stripe CLI shows: "Ready! You are using Stripe API Version..."');
  console.log('   - Ensure .env.local has: STRIPE_WEBHOOK_SECRET=whsec_...');
  console.log('   - Restart Next.js after updating .env.local');
} else if (!panel) {
  console.log('   ❌ No panel configured - subscriptions cannot be created');
} else {
  console.log('   ⚠️ Everything looks configured but not working');
  console.log('   Check Next.js server logs for errors');
}

await mongoose.disconnect();
console.log('\n✅ Done!\n');
process.exit(0);
