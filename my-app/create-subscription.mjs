import mongoose from 'mongoose';

// Connect to MongoDB
await mongoose.connect('mongodb://localhost:27017/sassai');

// Define models
const Panel = mongoose.model('Panel', new mongoose.Schema({}, { strict: false, collection: 'panels' }));
const Subscription = mongoose.model('Subscription', new mongoose.Schema({}, { strict: false, collection: 'subscriptions' }));
const Invoice = mongoose.model('Invoice', new mongoose.Schema({}, { strict: false, collection: 'invoices' }));

console.log('\n🔍 Checking Panel Configuration...\n');

// Get panel
const panel = await Panel.findOne({ enabled: true, is_default: true }).lean();

if (!panel) {
  console.log('❌ NO DEFAULT PANEL FOUND!');
  console.log('\n📝 To fix:');
  console.log('1. Go to http://localhost:3000/admin/iptv');
  console.log('2. Add Strong 8K panel');
  console.log('3. Set API URL and API Key');
  console.log('4. Click "Make Default"');
  await mongoose.disconnect();
  process.exit(1);
}

console.log('✅ Panel Configuration:');
console.log('   Name:', panel.name || 'N/A');
console.log('   API URL:', panel.api_url || '❌ NOT SET');
console.log('   API Key:', panel.api_key ? `✅ ${panel.api_key.substring(0, 10)}...` : '❌ NOT SET');
console.log('   Enabled:', panel.enabled);
console.log('   Default:', panel.is_default);
console.log('   Default Bouquet:', panel.settings?.selected_bouquet_id || '❌ NOT SET');

if (!panel.api_url || !panel.api_key) {
  console.log('\n❌ Panel missing API URL or API Key!');
  await mongoose.disconnect();
  process.exit(1);
}

// Test API
console.log('\n🧪 Testing Strong 8K API...\n');

try {
  // Test 1: Get bouquets
  const bouquetsUrl = `${panel.api_url}?action=bouquet&api_key=${panel.api_key}`;
  console.log('Fetching bouquets...');
  
  const bouquetsResponse = await fetch(bouquetsUrl);
  const bouquets = await bouquetsResponse.json();
  
  console.log(`✅ Found ${bouquets.length} bouquets:`);
  bouquets.forEach((b, i) => {
    console.log(`   ${i + 1}. ${b.name} (ID: ${b.id})`);
  });
  
  // Get bouquet to use
  const bouquetId = panel.settings?.selected_bouquet_id || bouquets[0]?.id;
  
  if (!bouquetId) {
    console.log('\n❌ No bouquet ID available');
    await mongoose.disconnect();
    process.exit(1);
  }
  
  console.log(`\n🎯 Using bouquet: ${bouquetId}`);
  
  // Find a recent unpaid invoice to provision
  const unpaidInvoice = await Invoice.findOne({ status: { $ne: 'paid' } }).sort({ createdAt: -1 }).lean();
  
  if (!unpaidInvoice) {
    console.log('\n⚠️  No unpaid invoices found. Create a test purchase first.');
    await mongoose.disconnect();
    process.exit(0);
  }
  
  console.log(`\n📄 Found invoice: ${unpaidInvoice._id}`);
  console.log(`   Customer: ${unpaidInvoice.customer_name}`);
  console.log(`   Email: ${unpaidInvoice.customer_email}`);
  console.log(`   Amount: $${unpaidInvoice.amount / 100}`);
  console.log(`   Connections: ${unpaidInvoice.connections || 1}`);
  
  // Create M3U subscription
  console.log(`\n🚀 Creating M3U subscription...\n`);
  
  const createUrl = `${panel.api_url}?action=new&type=m3u&sub=1&pack=${bouquetId}&country=ALL&notes=Invoice ${unpaidInvoice._id}&api_key=${panel.api_key}`;
  
  const createResponse = await fetch(createUrl);
  const createData = await createResponse.json();
  const result = Array.isArray(createData) ? createData[0] : createData;
  
  console.log('API Response:', result);
  
  if (result.status !== 'true') {
    console.log(`\n❌ Failed: ${result.message}`);
    await mongoose.disconnect();
    process.exit(1);
  }
  
  console.log('\n✅ M3U Created Successfully!');
  console.log('   User ID:', result.user_id);
  console.log('   M3U URL:', result.url);
  
  // Parse Xtream credentials
  const m3uUrl = new URL(result.url);
  const username = m3uUrl.searchParams.get('username');
  const password = m3uUrl.searchParams.get('password');
  const host = `${m3uUrl.protocol}//${m3uUrl.hostname}${m3uUrl.port ? ':' + m3uUrl.port : ''}`;
  
  console.log('\n📺 Xtream Credentials:');
  console.log('   Host:', host);
  console.log('   Username:', username);
  console.log('   Password:', password);
  
  // Save to database
  console.log('\n💾 Saving to database...');
  
  const expiresAt = new Date();
  expiresAt.setMonth(expiresAt.getMonth() + 1);
  
  const subscription = await Subscription.create({
    customer: unpaidInvoice.customer,
    invoice: unpaidInvoice._id,
    panel: panel._id,
    type: 'm3u',
    status: 'active',
    m3u_url: result.url,
    xtream_host: host,
    xtream_username: username,
    xtream_password: password,
    panel_user_id: result.user_id,
    package_id: bouquetId,
    package_name: unpaidInvoice.bouquet_name || '',
    device_number: 1,
    activated_at: new Date(),
    expires_at: expiresAt,
    is_manual: true,
  });
  
  console.log('✅ Subscription saved:', subscription._id.toString());
  
  // Update invoice
  await Invoice.updateOne(
    { _id: unpaidInvoice._id },
    { 
      $set: { 
        subscription: subscription._id,
        provisioning_status: 'completed',
        provisioning_mode: 'manual'
      } 
    }
  );
  
  console.log('✅ Invoice updated');
  
  console.log('\n🎉 SUCCESS! Subscription created and saved to database!');
  console.log('\n📋 Summary:');
  console.log('   Invoice ID:', unpaidInvoice._id.toString());
  console.log('   Subscription ID:', subscription._id.toString());
  console.log('   M3U URL:', result.url);
  console.log('   Expires:', expiresAt.toISOString());
  
  console.log('\n✅ You can now view this subscription on the thank-you page!');
  console.log(`   URL: http://localhost/01webtv/order-received/?invoice_id=${unpaidInvoice._id}&redirect_status=succeeded`);
  
} catch (error) {
  console.error('\n❌ Error:', error.message);
  console.error(error);
}

await mongoose.disconnect();
console.log('\n✅ Done!\n');
process.exit(0);
