import mongoose from 'mongoose';

await mongoose.connect('mongodb://localhost:27017/sassai');

const Invoice = mongoose.model('Invoice', new mongoose.Schema({}, { strict: false, collection: 'invoices' }));
const Subscription = mongoose.model('Subscription', new mongoose.Schema({}, { strict: false, collection: 'subscriptions' }));
const Panel = mongoose.model('Panel', new mongoose.Schema({}, { strict: false, collection: 'panels' }));

console.log('\n🔍 Checking Recent Activity...\n');

// Check latest invoice
const latestInvoice = await Invoice.findOne().sort({ createdAt: -1 }).lean();

if (!latestInvoice) {
  console.log('❌ No invoices found in database!');
  console.log('\nThis means the checkout flow isn\'t creating invoices.');
  console.log('Check if you completed a purchase successfully.');
  await mongoose.disconnect();
  process.exit(1);
}

console.log('📄 Latest Invoice:');
console.log('   ID:', latestInvoice._id.toString());
console.log('   Customer:', latestInvoice.customer_name);
console.log('   Email:', latestInvoice.customer_email);
console.log('   Amount:', `$${latestInvoice.amount / 100}`);
console.log('   Status:', latestInvoice.status || 'pending');
console.log('   Payment Intent:', latestInvoice.payment_intent_id || 'NOT SET');
console.log('   Provisioning Status:', latestInvoice.provisioning_status || 'NOT SET');
console.log('   Provisioning Error:', latestInvoice.provisioning_error || 'None');
console.log('   Created:', latestInvoice.createdAt);

// Check subscriptions for this invoice
const subscriptions = await Subscription.find({ invoice: latestInvoice._id }).lean();

console.log('\n📺 Subscriptions for this invoice:', subscriptions.length);

if (subscriptions.length > 0) {
  subscriptions.forEach((sub, i) => {
    console.log(`\n   Subscription ${i + 1}:`);
    console.log('      ID:', sub._id.toString());
    console.log('      Status:', sub.status);
    console.log('      M3U URL:', sub.m3u_url ? '✅ SET' : '❌ NOT SET');
    console.log('      Xtream Host:', sub.xtream_host || 'NOT SET');
    console.log('      Xtream User:', sub.xtream_username || 'NOT SET');
  });
} else {
  console.log('   ❌ No subscriptions created!');
}

// Check panel configuration
console.log('\n🔧 Panel Configuration:');
const panel = await Panel.findOne({ enabled: true, is_default: true }).lean();

if (!panel) {
  console.log('   ❌ NO DEFAULT PANEL CONFIGURED!');
  console.log('\n   This is why subscriptions aren\'t being created.');
  console.log('   Go to http://localhost:3000/admin/iptv and configure a panel.');
} else {
  console.log('   ✅ Panel found:', panel.name);
  console.log('   API URL:', panel.api_url || '❌ NOT SET');
  console.log('   API Key:', panel.api_key ? '✅ SET' : '❌ NOT SET');
  console.log('   Default Bouquet:', panel.settings?.selected_bouquet_id || '❌ NOT SET');
}

// Summary
console.log('\n📊 Summary:');
console.log('   Invoice exists:', latestInvoice ? '✅' : '❌');
console.log('   Invoice paid:', latestInvoice?.status === 'paid' ? '✅' : '❌');
console.log('   Subscriptions created:', subscriptions.length > 0 ? '✅' : '❌');
console.log('   Panel configured:', panel ? '✅' : '❌');

console.log('\n🔍 Diagnosis:');

if (!latestInvoice.payment_intent_id) {
  console.log('   ⚠️  Invoice has no payment_intent_id - payment may not have completed');
}

if (latestInvoice.status !== 'paid') {
  console.log('   ⚠️  Invoice status is not "paid" - webhook may not have fired');
  console.log('   Make sure Stripe CLI is running:');
  console.log('   stripe listen --forward-to localhost:3000/api/webhooks/stripe');
}

if (!panel) {
  console.log('   ❌ No panel configured - this is why subscriptions aren\'t created');
  console.log('   Fix: Configure panel at /admin/iptv');
}

if (latestInvoice.provisioning_error) {
  console.log('   ❌ Provisioning error:', latestInvoice.provisioning_error);
}

if (subscriptions.length === 0 && latestInvoice.status === 'paid' && panel) {
  console.log('   ⚠️  Invoice is paid and panel is configured, but no subscriptions created');
  console.log('   Check Next.js server logs for errors');
}

await mongoose.disconnect();
console.log('\n✅ Done!\n');
process.exit(0);
